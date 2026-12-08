<?php

namespace App\Console\Commands;

use App\Models\BackupLog;
use App\Services\System\MysqlBinaryResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PDO;

class RestoreDatabaseCommand extends Command
{
    protected $signature = 'app:restore-db
        {file : Path atau nama file backup yang akan dipulihkan}
        {--verify-mysql : Jalankan uji impor nyata ke schema sementara MySQL lalu bersihkan}
        {--target-database= : Nama schema MySQL target untuk pemulihan penuh (harus bukan database produksi tanpa --force)}
        {--force : Izinkan pemulihan langsung ke target database}';

    protected $description = 'Memverifikasi checksum dan melakukan pemulihan nyata database MySQL dari file backup';

    public function handle(): int
    {
        $filePath = (string) $this->argument('file');

        if (!File::exists($filePath)) {
            $candidate = storage_path('app/backups/database/' . $filePath);
            if (File::exists($candidate)) {
                $filePath = $candidate;
            } else {
                $this->error("File backup tidak ditemukan: {$filePath}");
                return Command::FAILURE;
            }
        }

        $this->info("Memverifikasi integritas file backup: {$filePath}");
        $fileSize = File::size($filePath);
        if ($fileSize <= 0) {
            $this->error('File backup kosong (0 byte).');
            return Command::FAILURE;
        }

        $checksum = hash_file('sha256', $filePath);
        $this->line('Ukuran: ' . round($fileSize / 1024, 2) . ' KB');
        $this->line("SHA-256: {$checksum}");

        // Verifikasi ketat checksum terhadap backup_logs (cegah file korup dianggap valid)
        $resolvedPath = realpath($filePath) ?: $filePath;
        $logByPath = BackupLog::where('file_path', $filePath)
            ->orWhere('file_path', $resolvedPath)
            ->latest('id')
            ->first();
        if ($logByPath && !empty($logByPath->checksum)) {
            if (!hash_equals((string) $logByPath->checksum, (string) $checksum)) {
                $this->error('VERIFIKASI CHECKSUM GAGAL: File backup telah berubah atau rusak dibanding catatan backup_logs.');
                return Command::FAILURE;
            }
            $this->info("Catatan backup_logs terverifikasi (hash cocok): ID {$logByPath->id}, dibuat pada {$logByPath->created_at}");
        } else {
            $logByHash = BackupLog::where('checksum', $checksum)->latest('id')->first();
            if ($logByHash) {
                $this->info("Catatan backup_logs terverifikasi: ID {$logByHash->id}, dibuat pada {$logByHash->created_at}");
            } else {
                $baseName = basename($resolvedPath);
                $matchingNameLog = BackupLog::where('file_path', 'like', '%' . $baseName)->whereNotNull('checksum')->latest('id')->first();
                if ($matchingNameLog && !hash_equals((string) $matchingNameLog->checksum, (string) $checksum)) {
                    $this->error('VERIFIKASI CHECKSUM GAGAL: File backup tidak cocok dengan riwayat checksum pada backup_logs.');
                    return Command::FAILURE;
                }
            }
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION) ?: '');
        if ($ext !== 'sql') {
            $this->error('Pemulihan MySQL hanya mendukung file backup berformat .sql yang valid.');
            return Command::FAILURE;
        }

        $targetDb = $this->option('target-database');
        if (!empty($targetDb)) {
            if (!$this->option('force')) {
                $this->error('Pemulihan langsung ke --target-database wajib menyertakan flag --force.');
                return Command::FAILURE;
            }
            return $this->restoreToMysqlSchema($filePath, (string) $targetDb, false);
        }

        // Default & --verify-mysql: selalu uji pemulihan nyata pada schema sementara terisolasi
        $tempSchema = 'sistem_informasi_tkit_restore_verify_' . date('His') . '_' . random_int(100, 999);
        return $this->restoreToMysqlSchema($filePath, $tempSchema, true);
    }

    private function restoreToMysqlSchema(string $sqlPath, string $schemaName, bool $dropAfterVerify): int
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $schemaName)) {
            $this->error('Nama schema database target tidak valid.');
            return Command::FAILURE;
        }

        $conn = MysqlBinaryResolver::activeMysqlConnectionConfig();
        $host = (string) ($conn['host'] ?? '127.0.0.1');
        $port = (string) ($conn['port'] ?? '3306');
        $user = (string) ($conn['username'] ?? 'root');
        $pass = (string) ($conn['password'] ?? '');

        $pdo = null;

        try {
            $pdo = new PDO(
                "mysql:host={$host};port={$port};charset=utf8mb4",
                $user,
                $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$schemaName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $usedCli = false;
            if (MysqlBinaryResolver::isProcOpenAvailable()) {
                $mysqlBin = MysqlBinaryResolver::resolve('mysql');
                $env = $pass !== '' ? ['MYSQL_PWD' => $pass] : [];

                try {
                    $result = Process::timeout(180)
                        ->env($env)
                        ->input(File::get($sqlPath))
                        ->run([
                            $mysqlBin,
                            '-h', $host,
                            '-P', $port,
                            '-u', $user,
                            $schemaName,
                        ]);

                    if ($result->successful()) {
                        $usedCli = true;
                    } else {
                        $err = trim($result->errorOutput() ?: $result->output());
                        $errLower = strtolower($err);
                        if (
                            $result->exitCode() !== 127
                            && !str_contains($errLower, 'not recognized')
                            && !str_contains($errLower, 'not found')
                        ) {
                            $this->error("Gagal memulihkan dump SQL ke MySQL (exit code {$result->exitCode()}): {$err}");
                            if ($dropAfterVerify) {
                                $pdo->exec("DROP DATABASE IF EXISTS `{$schemaName}`");
                            }
                            return Command::FAILURE;
                        }
                    }
                } catch (\Throwable $procErr) {
                    if (!str_contains(strtolower($procErr->getMessage()), 'proc_open')) {
                        throw $procErr;
                    }
                }
            }

            if (!$usedCli) {
                $this->importSqlViaPdo($pdo, $schemaName, $sqlPath);
            }

            $stmtCount = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?'
            );
            $stmtCount->execute([$schemaName]);
            $tableCount = (int) $stmtCount->fetchColumn();

            $usersCount = 0;
            $gurusCount = 0;
            if ($tableCount > 0) {
                $stmtHasTable = $pdo->prepare(
                    'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
                );
                $stmtHasTable->execute([$schemaName, 'users']);
                $hasUsers = (int) $stmtHasTable->fetchColumn();

                $stmtHasTable->execute([$schemaName, 'gurus']);
                $hasGurus = (int) $stmtHasTable->fetchColumn();

                if ($hasUsers > 0) {
                    $usersCount = (int) $pdo->query("SELECT COUNT(*) FROM `{$schemaName}`.`users`")->fetchColumn();
                }
                if ($hasGurus > 0) {
                    $gurusCount = (int) $pdo->query("SELECT COUNT(*) FROM `{$schemaName}`.`gurus`")->fetchColumn();
                }
            }

            if ($dropAfterVerify) {
                $pdo->exec("DROP DATABASE IF EXISTS `{$schemaName}`");
            }

            if ($tableCount === 0) {
                $this->error('Pemulihan MySQL menghasilkan 0 tabel — file SQL tidak berisi schema valid.');
                return Command::FAILURE;
            }

            if ($dropAfterVerify) {
                $this->info("UJI PEMULIHAN MYSQL BERHASIL: {$tableCount} tabel dipulihkan (users={$usersCount}, gurus={$gurusCount}) lalu schema sementara dibersihkan.");
            } else {
                $this->info("PEMULIHAN MYSQL BERHASIL ke schema `{$schemaName}`: {$tableCount} tabel dipulihkan (users={$usersCount}, gurus={$gurusCount}).");
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            if ($dropAfterVerify && $pdo !== null) {
                try {
                    $pdo->exec("DROP DATABASE IF EXISTS `{$schemaName}`");
                } catch (\Throwable) {
                    // ignore cleanup error
                }
            }
            $this->error('Kesalahan pemulihan MySQL: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function importSqlViaPdo(PDO $pdo, string $schemaName, string $sqlPath): void
    {
        $pdo->exec("USE `{$schemaName}`");
        $sqlContent = File::get($sqlPath);
        $pdo->exec($sqlContent);
    }
}
