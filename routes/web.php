<?php

use App\Livewire\Actions\HealthCheckAction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (TKIT Al-Kautsar Hub)
|--------------------------------------------------------------------------
|
| Titik masuk utama routing aplikasi Sistem Informasi TKIT Al-Kautsar.
| Mengelola rute publik dasar, rute pemantauan sistem, dan memuat
| pembagian rute modular berbasis Livewire:
|
| - routes/auth.php  : Autentikasi, Lupa/Reset Password, dan Verifikasi Email
| - routes/user.php  : Dashboard Bersama, Profil Pengguna, dan Notifikasi
| - routes/admin.php : Master Data Guru, Kelas/Rombel, dan Tahun Ajaran
| - routes/guru.php  : Manajemen Siswa, Pelajaran, Penilaian, Rapor, AI Asisten
| - routes/wali.php  : Portal Khusus Wali Murid (Absensi Anak, Rapor, Notifikasi)
|
*/

// Root Redirect (Mengarahkan ke Dashboard jika terautentikasi, atau Login jika Tamu)
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Quick demo switch for testing on Mobile / PC (Hanya aktif pada environment local dan testing)
Route::get('/demo-login/{role}', function ($role) {
    if (!app()->environment('local', 'testing')) {
        abort(404);
    }
    if ($role === 'admin') {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->first();
    } elseif ($role === 'guru') {
        $user = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
    } elseif ($role === 'wali') {
        $user = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
    }

    if (!empty($user)) {
        Auth::login($user);
        return redirect()->route('dashboard')->with('success', 'Berhasil masuk sebagai demo: ' . $user->name);
    }
    return redirect()->route('login');
})->name('demo.login');

// Internal System Readiness Check (Layanan Pemantauan Internal Terproteksi)
Route::get('/internal/health', [HealthCheckAction::class, 'index'])
    ->middleware(['throttle:60,1'])
    ->name('internal.health');

// Modular Route Registrations
require __DIR__ . '/auth.php';
require __DIR__ . '/user.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/guru.php';
require __DIR__ . '/wali.php';
