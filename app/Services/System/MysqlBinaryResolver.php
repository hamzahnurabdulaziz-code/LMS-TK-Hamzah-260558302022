<?php

namespace App\Services\System;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class MysqlBinaryResolver
{
    /**
     * Periksa apakah fungsi proc_open tersedia dan tidak diblokir oleh disable_functions PHP (shared hosting).
     */
    public static function isProcOpenAvailable(): bool
    {
        if (!function_exists('proc_open')) {
            return false;
        }

        $disabled = array_filter(
            array_map('trim', explode(',', strtolower((string) ini_get('disable_functions'))))
        );

        return !in_array('proc_open', $disabled, true);
    }

    /**
     * Resolusi binary mysql / mysqldump tanpa hardcoded path komputer developer.
     */
    public static function resolve(string $name): string
    {
        $configured = trim((string) config("database.binaries.{$name}", ''));
        if ($configured !== '' && File::exists($configured)) {
            return $configured;
        }

        $binDir = trim((string) config('database.mysql_bin_dir', ''));
        $extName = PHP_OS_FAMILY === 'Windows' ? $name . '.exe' : $name;

        if ($binDir !== '') {
            $candidate = rtrim($binDir, '\\/') . DIRECTORY_SEPARATOR . $extName;
            if (File::exists($candidate)) {
                return $candidate;
            }
        }

        if (self::isProcOpenAvailable()) {
            try {
                $locator = PHP_OS_FAMILY === 'Windows' ? ['where', $extName] : ['which', $extName];
                $result = Process::timeout(5)->run($locator);
                if ($result->successful()) {
                    $firstLine = trim(explode("\n", str_replace("\r", '', $result->output()))[0] ?? '');
                    if ($firstLine !== '' && File::exists($firstLine)) {
                        return $firstLine;
                    }
                }
            } catch (\Throwable) {
                // Fallback ke direktori sistem standar
            }
        }

        $standardDirs = PHP_OS_FAMILY === 'Windows'
            ? [
                'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin',
                'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin',
                'C:\\Program Files\\MariaDB 11.4\\bin',
                'C:\\Program Files\\MariaDB 10.11\\bin',
                'C:\\xampp\\mysql\\bin',
            ]
            : [
                '/usr/bin',
                '/usr/local/bin',
                '/usr/local/mysql/bin',
            ];

        foreach ($standardDirs as $dir) {
            $candidate = rtrim($dir, '\\/') . DIRECTORY_SEPARATOR . $extName;
            if (File::exists($candidate)) {
                return $candidate;
            }
        }

        return $name;
    }

    /**
     * Ambil konfigurasi koneksi MySQL / MariaDB aktif secara kompatibel.
     *
     * @return array<string, mixed>
     */
    public static function activeMysqlConnectionConfig(): array
    {
        $default = (string) config('database.default', 'mysql');
        if (in_array($default, ['mysql', 'mariadb'], true)) {
            $cfg = config("database.connections.{$default}");
            if (is_array($cfg)) {
                return $cfg;
            }
        }

        $mariadb = config('database.connections.mariadb');
        $mysql = config('database.connections.mysql');

        return is_array($mysql) ? $mysql : (is_array($mariadb) ? $mariadb : []);
    }
}
