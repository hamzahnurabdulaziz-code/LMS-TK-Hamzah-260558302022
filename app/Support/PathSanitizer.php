<?php

namespace App\Support;

/**
 * Utility lintas platform (Windows, Linux, UNC) untuk mengekstrak nama berkas aman
 * serta menyensor absolute path dan direktori internal dari output UI/JSON.
 */
class PathSanitizer
{
    /**
     * Ekstrak hanya nama berkas (basename) secara konsisten di Linux maupun Windows.
     * Menolak path root, drive letter kosong, share UNC tanpa file, dan traversal.
     */
    public static function safeBasename(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($path)) ?? '';
        if ($clean === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', $clean);
        $isUnc = str_starts_with($normalized, '//');
        $normalized = rtrim($normalized, '/');

        if ($normalized === '' || preg_match('/^[A-Za-z]:$/', $normalized) === 1) {
            return null;
        }

        // Bare UNC root/share seperti //server atau //server/share tanpa nama berkas
        if ($isUnc && preg_match('#^//[^/]+(?:/[^/]+)?$#', $normalized) === 1) {
            return null;
        }

        $pos = strrpos($normalized, '/');
        $candidate = $pos === false ? $normalized : substr($normalized, $pos + 1);
        $candidate = trim($candidate);

        if (
            $candidate === ''
            || $candidate === '.'
            || $candidate === '..'
            || preg_match('/^[A-Za-z]:$/', $candidate) === 1
        ) {
            return null;
        }

        return $candidate;
    }

    /**
     * Sensor path filesystem absolut (Windows, Linux, UNC, storage/app) dalam teks log
     * tanpa mengubah teks normal seperti tahun ajaran "2026/2027" atau rute aplikasi.
     */
    public static function redactSensitivePaths(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        $patterns = [
            // UNC path: \\fileserver\share\dir\file.sql atau //server/share/dir/file.sql
            '/(?<![A-Za-z0-9:])(?:\\\\\\\\|\/\/)[A-Za-z0-9._-]+(?:[\\\\\/][^\s"\'<>]+)+/u',
            // Windows drive path: C:\secret\backups\file.sql atau D:/www/storage/...
            '/(?<![A-Za-z0-9])[A-Za-z]:[\\\\\/][^\s"\'<>]*/u',
            // Linux/Unix system & app directories: /var/www/..., /home/..., /storage/..., /tmp/...
            '/(?<![A-Za-z0-9:._-])\/(?:var|home|srv|opt|etc|tmp|root|usr|mnt|media|private|backups?|secrets?|storage)(?:\/[^\s"\'<>]*)+/u',
            // Relative internal storage/backups prefix: storage/app/..., backups/...
            '/(?<![A-Za-z0-9:._-])(?:storage\/app|backups?)\/[^\s"\'<>]+/u',
        ];

        return preg_replace($patterns, '[internal-path]', $text) ?? $text;
    }
}
