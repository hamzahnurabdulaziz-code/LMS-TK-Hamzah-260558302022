<?php

/**
 * Script Pengujian Hak Akses Gate & Policy TKIT Al-Kautsar
 * Menggunakan bootstrap resmi Laravel 11/12/13
 */

require_once __DIR__ . '/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';

/** @var \Illuminate\Contracts\Console\Kernel $kernel */
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Kegiatan;
use Illuminate\Support\Facades\Gate;

echo "=== PENGUJIAN OTORISASI GATE & POLICY TKIT AL-KAUTSAR ===\n";

// 1. Uji Akun Guru (Harus Diizinkan Menambah Kegiatan)
$guru = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
if ($guru) {
    $canCreateGuru = Gate::forUser($guru)->allows('create', Kegiatan::class);
    $resultStr = $canCreateGuru ? "DIIZINKAN (PASS)" : "DITOLAK (FAIL)";
    echo "[GURU] {$guru->name} (Role: {$guru->role}): {$resultStr}\n";
} else {
    echo "[GURU] Akun guru testing tidak ditemukan di database.\n";
}

// 2. Uji Akun Admin (Aturan Madrasah: DITOLAK membuat kegiatan kurikulum)
$admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->first();
if ($admin) {
    $canCreateAdmin = Gate::forUser($admin)->allows('create', Kegiatan::class);
    $resultStr = !$canCreateAdmin
        ? "DITOLAK SECARA BENAR SESUAI POLICY (PASS)"
        : "DIIZINKAN (FAIL)";
    echo "[ADMIN] {$admin->name} (Role: {$admin->role}): {$resultStr}\n";
} else {
    echo "[ADMIN] Akun admin testing tidak ditemukan di database.\n";
}

// 3. Uji Akun Wali Murid (DITOLAK membuat kegiatan)
$wali = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
if ($wali) {
    $canCreateWali = Gate::forUser($wali)->allows('create', Kegiatan::class);
    $resultStr = !$canCreateWali
        ? "DITOLAK SECARA BENAR SESUAI POLICY (PASS)"
        : "DIIZINKAN (FAIL)";
    echo "[WALI] {$wali->name} (Role: {$wali->role}): {$resultStr}\n";
}

echo "=== PENGUJIAN SELESAI DENGAN SUKSES ===\n";
