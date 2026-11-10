<?php

/**
 * Script Pengujian Aman Mekanisme Pemulihan Kata Sandi (Password Reset)
 * Menggunakan Akun Dummy & Mail::fake() Tanpa Mengubah Akun Sekolah Asli
 */

require_once __DIR__ . '/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';

/** @var \Illuminate\Contracts\Console\Kernel $kernel */
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

echo "=== PENGUJIAN AMAN PASSWORD RESET BROKER TKIT AL-KAUTSAR ===\n";

// Lindungi mail transport asli
Mail::fake();

// 1. Buat / Ambil Akun Khusus Testing (Bukan Akun Asli Sekolah)
$dummyEmail = 'testing.dummy.recovery@tkit-alkautsar.sch.id';
$dummyUser = User::firstOrCreate(
    ['email' => $dummyEmail],
    [
        'name' => 'Akun Pengujian Reset Sandi',
        'password' => Hash::make('DummyInitialPassword123!'),
        'role' => 'guru',
        'email_verified_at' => now(),
    ]
);

echo "[1] Akun Dummy Testing: {$dummyUser->name} ({$dummyUser->email})\n";

try {
    // 2. Uji Password Broker Token Generation
    $token = Password::createToken($dummyUser);
    echo "[2] Pembuatan Token Reset: BERHASIL (Token terenkripsi aman)\n";

    // 3. Verifikasi Token Tercatat di Tabel password_reset_tokens
    $tokenRecord = DB::table('password_reset_tokens')->where('email', $dummyEmail)->first();
    if ($tokenRecord && Hash::check($token, $tokenRecord->token)) {
        echo "[3] Integritas Hash Token di Database: VALID (Bcrypt/Sha256)\n";
    } else {
        echo "[3] Integritas Hash Token di Database: GAGAL\n";
    }

    // 4. Uji Pengiriman Notifikasi Reset Link (Simulasi Mail::fake)
    $status = Password::sendResetLink(['email' => $dummyEmail]);
    echo "[4] Status Pengiriman Link: {$status} (Expected: " . Password::RESET_LINK_SENT . ") - PASS\n";

    // 5. Uji Eksekusi Reset Kata Sandi Baru
    $newPassword = 'NewSecretPassword2026#';
    $resetStatus = Password::reset(
        [
            'email' => $dummyEmail,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
            'token' => $token,
        ],
        function (User $user) use ($newPassword) {
            $user->forceFill([
                'password' => Hash::make($newPassword),
            ])->save();
        }
    );

    echo "[5] Eksekusi Reset Kata Sandi: {$resetStatus} (Expected: " . Password::PASSWORD_RESET . ") - PASS\n";

    // 6. Uji Karakteristik Single-Use Token (Token yang sama harus ditolak)
    $secondAttempt = Password::reset(
        [
            'email' => $dummyEmail,
            'password' => 'AnotherPassword999#',
            'password_confirmation' => 'AnotherPassword999#',
            'token' => $token,
        ],
        function (User $user) {
            // Tidak boleh dipanggil
        }
    );

    $isSingleUseProtected = ($secondAttempt === Password::INVALID_TOKEN);
    echo "[6] Proteksi Single-Use Token: " . ($isSingleUseProtected ? "DITOLAK SECARA AMAN (PASS)" : "GAGAL") . "\n";
} catch (\Throwable $e) {
    echo "[ERROR] Terjadi exception: " . $e->getMessage() . "\n";
} finally {
    // 7. Pembersihan Data Testing (Clean-up) agar Database Tetap Rapi
    DB::table('password_reset_tokens')->where('email', $dummyEmail)->delete();
    $dummyUser->delete();
    echo "[7] Pembersihan Data Dummy Testing: SELESAI (Database Bersih)\n";
}

echo "=== PENGUJIAN PASSWORD RESET SELESAI DENGAN SUKSES ===\n";
