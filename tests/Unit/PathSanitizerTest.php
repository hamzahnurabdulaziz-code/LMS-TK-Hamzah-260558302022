<?php

namespace Tests\Unit;

use App\Models\BackupLog;
use App\Support\PathSanitizer;
use Tests\TestCase;

class PathSanitizerTest extends TestCase
{
    public function test_safe_basename_handles_windows_linux_mixed_and_unc_paths_consistently(): void
    {
        $this->assertSame(
            'backup_tkit_2026.sql',
            PathSanitizer::safeBasename('C:\\secret\\backups\\backup_tkit_2026.sql')
        );
        $this->assertSame(
            'backup_linux_2026.sql',
            PathSanitizer::safeBasename('/var/www/vhosts/tkit/storage/app/backups/backup_linux_2026.sql')
        );
        $this->assertSame(
            'backup_unc_2026.sql',
            PathSanitizer::safeBasename('\\\\nas01\\private-backups\\nightly\\backup_unc_2026.sql')
        );
        $this->assertSame(
            'mixed_2026.sql',
            PathSanitizer::safeBasename('D:\\ProjectTKIT/storage/app\\backups/mixed_2026.sql')
        );

        // Edge cases yang tidak memiliki nama berkas valid wajib mengembalikan null
        $this->assertNull(PathSanitizer::safeBasename('C:\\'));
        $this->assertNull(PathSanitizer::safeBasename('C:'));
        $this->assertNull(PathSanitizer::safeBasename('/'));
        $this->assertNull(PathSanitizer::safeBasename('\\\\nas01\\private-backups\\'));
        $this->assertNull(PathSanitizer::safeBasename('../..'));
        $this->assertNull(PathSanitizer::safeBasename(''));
        $this->assertNull(PathSanitizer::safeBasename(null));
    }

    public function test_redact_sensitive_paths_masks_filesystem_paths_without_corrupting_normal_text(): void
    {
        $input = 'Backup Tahun Ajaran 2026/2027 (Guru/Wali) gagal di C:\\secret\\backups\\dump.sql, '
            . '/var/www/lms-tkit/storage/app/backups/dump.sql, dan \\\\fileserver\\private\\dump.sql';

        $sanitized = PathSanitizer::redactSensitivePaths($input);

        $this->assertStringContainsString('Tahun Ajaran 2026/2027 (Guru/Wali)', $sanitized);
        $this->assertStringNotContainsString('C:\\secret\\backups', $sanitized);
        $this->assertStringNotContainsString('/var/www/lms-tkit', $sanitized);
        $this->assertStringNotContainsString('\\\\fileserver\\private', $sanitized);
    }

    public function test_backup_log_json_serialization_hides_raw_path_and_exposes_safe_basename(): void
    {
        $log = new BackupLog([
            'jenis' => 'database',
            'status' => 'success',
            'file_path' => 'C:\\secret\\backups\\backup_tkit_2026.sql',
            'file_size' => 2048,
            'error_message' => 'Detail internal di /var/www/tkit/storage/app/backups/err.log',
        ]);

        $json = $log->toJson();

        $this->assertSame('backup_tkit_2026.sql', $log->file_name);
        $this->assertStringNotContainsString('C:\\secret\\backups', $json);
        $this->assertStringNotContainsString('C:\\\\secret\\\\backups', $json);
        $this->assertStringNotContainsString('/var/www/tkit', $json);
        $this->assertStringContainsString('backup_tkit_2026.sql', $json);
    }
}
