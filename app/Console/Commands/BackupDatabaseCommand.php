<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BackupLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'app:backup-db {--type=database : Tipe backup: database atau full}';
    protected $description = 'Melakukan pencadangan database MySQL / SQLite sistem informasi dan mencatat ke backup_logs';

    public function handle()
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
                File::makeDirectory($backupDir, 0755, true);
            }

            $connection = config('database.default');
            $timestamp = now()->format('Y_m_d_His');
            $filename = "backup_tkit_{$connection}_{$timestamp}";

            if ($connection === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');
                if ($dbPath === ':memory:' || empty($dbPath) || !File::exists($dbPath)) {
                    $targetFile = "{$backupDir}/{$filename}.sql";
                    $this->generatePhpSqlDump($targetFile);
                } else {
                    $targetFile = "{$backupDir}/{$filename}.sqlite";
                    File::copy($dbPath, $targetFile);
                }
            } else {
                // Untuk MySQL / MariaDB produksi
                $host = config('database.connections.mysql.host', '127.0.0.1');
                $port = config('database.connections.mysql.port', '3306');
                $db = config('database.connections.mysql.database', 'sistem_informasi_tkit');
                $user = config('database.connections.mysql.username', 'root');
                $pass = config('database.connections.mysql.password', '');

                $targetFile = "{$backupDir}/{$filename}.sql";
                $localMysqlDump = 'D:\\mysql8\\PFiles64\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe';
                $mysqldumpBin = File::exists($localMysqlDump) ? '"' . $localMysqlDump . '"' : 'mysqldump';

                $dumpCmd = sprintf(
                    '%s -h%s -P%s -u%s %s --single-transaction --quick --no-tablespaces --result-file=%s %s',
                    $mysqldumpBin,
                    escapeshellarg((string) $host),
                    escapeshellarg((string) $port),
                    escapeshellarg((string) $user),
                    !empty($pass) ? '-p' . escapeshellarg((string) $pass) : '',
                    escapeshellarg($targetFile),
                    escapeshellarg((string) $db)
                );
                $shellCmd = PHP_OS_FAMILY === 'Windows'
                    ? 'cmd /c "' . $dumpCmd . '" 2>NUL'
                    : $dumpCmd . ' 2>/dev/null';
                @exec($shellCmd, $output, $returnVar);

                // Fallback jika mysqldump CLI belum terinstal: buat SQL dump tabel manual
                if (!File::exists($targetFile) || File::size($targetFile) === 0) {
                    $this->generatePhpSqlDump($targetFile);
                }
            }

            if (!File::exists($targetFile) || File::size($targetFile) === 0) {
                throw new \Exception("File backup gagal dibuat atau ukuran 0 byte.");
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

            $this->info("Backup database BERHASIL!");
            $this->line("Lokasi: {$targetFile}");
            $this->line("Ukuran: " . round($fileSize / 1024, 2) . " KB");
            $this->line("SHA-256: {$checksum}");

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            $this->error("Gagal melakukan backup database: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function generatePhpSqlDump(string $targetFile): void
    {
        $schemaBuilder = DB::connection()->getSchemaBuilder();
        $tables = $schemaBuilder->getTableListing();
        $handle = fopen($targetFile, 'w');
        fwrite($handle, "-- Backup Database TKIT Al-Kautsar\n-- Tanggal: " . now()->toDateTimeString() . "\n\n");

        foreach ($tables as $table) {
            $tableName = is_object($table) ? ($table->name ?? reset($table)) : (is_array($table) ? reset($table) : $table);
            if (str_starts_with((string)$tableName, 'sqlite_')) {
                continue;
            }
            fwrite($handle, "-- Tabel: {$tableName}\n");
            $rows = DB::table($tableName)->get();
            foreach ($rows as $row) {
                $rowArray = (array)$row;
                if (empty($rowArray)) {
                    continue;
                }
                $cols = implode('`, `', array_keys($rowArray));
                $vals = implode(', ', array_map(function ($val) {
                    return is_null($val) ? 'NULL' : "'" . addslashes((string)$val) . "'";
                }, array_values($rowArray)));
                fwrite($handle, "INSERT INTO `{$tableName}` (`{$cols}`) VALUES ({$vals});\n");
            }
            fwrite($handle, "\n");
        }
        fclose($handle);
    }
}
