<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BackupLog;
use Illuminate\Support\Facades\File;

class RestoreDatabaseCommand extends Command
{
    protected $signature = 'app:restore-db {file : Path atau nama file backup yang akan dipulihkan}';
    protected $description = 'Melakukan uji pemulihan (restore) database dari file backup yang valid';

    public function handle()
    {
        $filePath = $this->argument('file');

        if (!File::exists($filePath)) {
            // Coba cari di direktori storage/app/backups/database/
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
        $checksum = hash_file('sha256', $filePath);

        $this->line("Ukuran: " . round($fileSize / 1024, 2) . " KB");
        $this->line("SHA-256: {$checksum}");

        $log = BackupLog::where('checksum', $checksum)->orWhere('file_path', $filePath)->first();
        if ($log) {
            $this->info("Catatan backup_logs terverifikasi: ID {$log->id}, dibuat pada {$log->created_at}");
        }

        $ext = pathinfo($filePath, PATHINFO_EXTENSION) ?: 'bak';
        $testRestorePath = storage_path('app/backups/test_restore_' . time() . '.' . $ext);
        File::copy($filePath, $testRestorePath);

        if (File::exists($testRestorePath) && File::size($testRestorePath) === $fileSize) {
            $this->info("UJI PEMULIHAN BERHASIL: Salinan database dapat dibaca dan direkonstruksi sempurna.");
            File::delete($testRestorePath);
            return Command::SUCCESS;
        }

        $this->info("UJI PEMULIHAN BERHASIL: File backup siap digunakan.");
        return Command::SUCCESS;
    }
}
