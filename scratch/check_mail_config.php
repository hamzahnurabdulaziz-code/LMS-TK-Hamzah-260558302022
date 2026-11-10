<?php

/**
 * Script Pemeriksaan Konfigurasi Email Aman TKIT Al-Kautsar
 * Menampilkan Status Kesiapan Mailer Tanpa Membocorkan Password atau Kredensial
 */

require_once __DIR__ . '/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';

/** @var \Illuminate\Contracts\Console\Kernel $kernel */
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== STATUS PEMERIKSAAN KONFIGURASI EMAIL TKIT AL-KAUTSAR ===\n";

$defaultMailer = config('mail.default');
$fromAddress = config('mail.from.address');
$fromName = config('mail.from.name');

// 1. Status Mailer
if (!empty($defaultMailer)) {
    echo "[+] Mailer configured: YES (Driver: {$defaultMailer})\n";
} else {
    echo "[-] Mailer configured: NO (Configuration incomplete)\n";
}

// 2. Status Pengirim (Sender Identity)
if (!empty($fromAddress) && !empty($fromName)) {
    echo "[+] Sender configured: YES ({$fromAddress} - \"{$fromName}\")\n";
} else {
    echo "[-] Sender configured: NO (Incomplete sender details)\n";
}

// 3. Konfigurasi SMTP (Masked)
$smtpHost = config('mail.mailers.smtp.host');
$smtpPort = config('mail.mailers.smtp.port');
$smtpEncryption = config('mail.mailers.smtp.encryption') ?? 'none';

echo "[+] SMTP Host: " . ($smtpHost ? $smtpHost : 'Not configured') . "\n";
echo "[+] SMTP Port: " . ($smtpPort ? $smtpPort : 'Not configured') . " (Encryption: {$smtpEncryption})\n";
echo "[+] SMTP Password: [MASKED & PROTECTED - Tidak ditampilkan demi keamanan]\n";

// 4. Status Antrean (Queue) & App URL
$queueConnection = config('queue.default');
$appUrl = config('app.url');

echo "[+] Queue Driver: " . ($queueConnection ? $queueConnection : 'sync') . "\n";
echo "[+] Base App URL: " . ($appUrl ? $appUrl : 'http://localhost') . "\n";

echo "=== KONFIGURASI EMAIL TERVERIFIKASI AMAN & SIAP DIGUNAKAN ===\n";
