<?php

// Vercel Serverless Function Handler for Laravel 13 (PHP 8.4 via vercel-php@0.8.0)
// Di lingkungan serverless Vercel, filesystem bersifat read-only kecuali /tmp.
// Seluruh storage Laravel (cache, sesi, view terkompilasi, log, upload sementara
// Livewire, dan disk lokal) diarahkan ke /tmp/storage agar dapat ditulis.
// Catatan: /tmp bersifat sementara per instance; file permanen (foto, lampiran,
// backup) wajib memakai disk eksternal (mis. S3) melalui FILESYSTEM_DISK.

$storageRoot = '/tmp/storage';

$tmpDirs = [
    $storageRoot . '/app/public',
    $storageRoot . '/app/private',
    $storageRoot . '/app/livewire-tmp',
    $storageRoot . '/framework/cache/data',
    $storageRoot . '/framework/sessions',
    $storageRoot . '/framework/views',
    $storageRoot . '/logs',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

$serverlessEnv = [
    'LARAVEL_STORAGE_PATH' => $storageRoot,
    'VIEW_COMPILED_PATH' => $storageRoot . '/framework/views',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
];

foreach ($serverlessEnv as $key => $value) {
    putenv($key . '=' . $value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require __DIR__ . '/../public/index.php';
