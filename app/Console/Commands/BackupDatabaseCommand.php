<?php

namespace App\Console\Commands;

use App\Models\BackupLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'app:backup-db {--type=database : Tipe backup: database atau full}';
    protected $description = 'Melakukan pencadangan database MySQL sistem informasi secara aman dan mencatat ke backup_logs';

    public function handle(): int
    {
        $startedAt = now();
        $this->info("Memulai proses backup database TKIT Al-Kautsar pada {$startedAt->toDateTimeString()}...");

        $log = BackupLog::create([
            'jenis' => $this->option('type') ?? 'database',
            'status' => 'pending',
            'started_at' => $startedAt,
        ]);

        try {
            $backupDir = storage_path('app/backups/database');
            if (!File::exists($backupDir)) {
                File::makeDirectory($backupDir, 0750, true);
            }

            $connection = (string) config('database.default', 'mysql');
            $timestamp = now()->format('Y_m_d_His');
            $filename = "backup_tkit_{$connection}_{$timestamp}";
            $targetFile = "{$backupDir}/{$filename}.sql";

            if ($connection === 'sqlite') {
                $dbPath = (string) config('database.connections.sqlite.database');
                if ($dbPath === ':memory:' || $dbPath === '' || !File::exists($dbPath)) {
                    $this->generatePhpSqlDump($targetFile);
                } else {
                    $targetFile = "{$backupDir}/{$filename}.sqlite";
                    File::copy($dbPath, $targetFile);
                }
            } else {
                $connConfig = config("database.connections.{$connection}", config('database.connections.mysql'));
                $host = (string) ($connConfig['host'] ?? '127.0.0.1');
                $port = (string) ($connConfig['port'] ?? '3306');
                $db = (string) ($connConfig['database'] ?? 'sistem_informasi_tkit');
                $user = (string) ($connConfig['username'] ?? 'root');
                $pass = (string) ($connConfig['password'] ?? '');

                $mysqldumpBin = $this->resolveMysqlBinary('mysqldump');

                $command = [
                    $mysqldumpBin,
                    '-h', $host,
                    '-P', $port,
                    '-u', $user,
                    '--single-transaction',
                    '--quick',
                    '--no-tablespaces',
                    '--result-file=' . $targetFile,
                    $db,
                ];

                $env = $pass !== '' ? ['MYSQL_PWD' => $pass] : [];
                $result = Process::timeout(120)->env($env)->run($command);

                if (!$result->successful() || !File::exists($targetFile) || File::size($targetFile) === 0) {
                    // Fallback hanya jika mysqldump tidak tersedia di PATH/sistem
                    if ($result->exitCode() === 127 || str_contains(strtolower($result->errorOutput()), 'not recognized')) {
                        $this->generatePhpSqlDump($targetFile);
                    } else {
                        throw new \RuntimeException(
                            'mysqldump gagal dengan exit code ' . $result->exitCode()
                            . ': ' . trim($result->errorOutput() ?: $result->output())
                        );
                    }
                }
            }

            if (!File::exists($targetFile) || File::size($targetFile) === 0) {
                throw new \RuntimeException('File backup gagal dibuat atau berukuran 0 byte.');
            }

            $fileSize = File::size($targetFile);
            $checksum = hash_file('sha256', $targetFile);
            $completedAt = now();

            $log->update([
                'status' => 'success',
                'completed_at' => $completedAt,
                'file_path' => $targetFile,
                'file_size' => $fileSize,
                'checksum' => $checksum,
            ]);

            $this->info('Backup database BERHASIL!');
            $this->line("Lokasi: {$targetFile}");
            $this->line('Ukuran: ' . round($fileSize / 1024, 2) . ' KB');
            $this->line("SHA-256: {$checksum}");

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            $this->error('Gagal melakukan backup database: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function resolveMysqlBinary(string $name): string
    {
        $configured = (string) config("database.binaries.{$name}", '');
        if ($configured !== '' && File::exists($configured)) {
            return $configured;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $ext = $name . '.exe';
            $where = Process::run(['where', $ext]);
            if ($where->successful()) {
                $firstLine = trim(explode("\n", str_replace("\r", '', $where->output()))[0] ?? '');
                if ($firstLine !== '' && File::exists($firstLine)) {
                    return $firstLine;
                }
            }

            $searchRoots = array_filter([
                config('database.mysql_bin_dir'),
                'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin',
                'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin',
                'C:\\xampp\\mysql\\bin',
                'D:\\mysql8\\PFiles64\\MySQL\\MySQL Server 8.4\\bin',
            ]);
            foreach ($searchRoots as $dir) {
                $candidate = rtrim((string) $dir, '\\/') . DIRECTORY_SEPARATOR . $ext;
                if (File::exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return $name;
    }

    private function generatePhpSqlDump(string $targetFile): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $handle = fopen($targetFile, 'w');
        fwrite($handle, "-- Backup Database TKIT Al-Kautsar\n-- Tanggal: " . now()->toDateTimeString() . "\n\n");
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = array_map(
                static fn ($row) => array_values((array) $row)[0],
                $connection->select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')
            );
        } else {
            $tables = $connection->getSchemaBuilder()->getTableListing();
        }

        foreach ($tables as $table) {
            $rawTableName = is_object($table) ? ($table->name ?? reset($table)) : (is_array($table) ? reset($table) : $table);
            $tableName = str_contains((string) $rawTableName, '.')
                ? \Illuminate\Support\Str::afterLast((string) $rawTableName, '.')
                : (string) $rawTableName;
            if ($tableName === '' || str_starts_with($tableName, 'sqlite_')) {
                continue;
            }
            fwrite($handle, "-- Tabel: {$tableName}\n");

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $createRow = $connection->selectOne("SHOW CREATE TABLE `{$tableName}`");
                $createArray = $createRow ? (array) $createRow : [];
                $createSql = $createArray['Create Table'] ?? null;
                if ($createSql) {
                    fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n{$createSql};\n\n");
                }
            }

            $pdo = $connection->getPdo();
            foreach (DB::table($tableName)->cursor() as $row) {
                $rowArray = (array) $row;
                if (empty($rowArray)) {
                    continue;
                }
                $cols = implode('`, `', array_keys($rowArray));
                $vals = implode(', ', array_map(function ($val) use ($pdo) {
                    return is_null($val) ? 'NULL' : $pdo->quote((string) $val);
                }, array_values($rowArray)));
                fwrite($handle, "INSERT INTO `{$tableName}` (`{$cols}`) VALUES ({$vals});\n");
            }
            fwrite($handle, "\n");
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        fclose($handle);
    }
}
