<?php

use App\Livewire\Actions\AuthAction;
use App\Livewire\Actions\HealthCheckAction;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (TKIT Al-Kautsar Hub)
|--------------------------------------------------------------------------
| Semua rute menggunakan class-action (tanpa Closure) agar `php artisan route:cache`
| berjalan optimal 100% di produksi.
*/

// Root Redirect (Mengarahkan ke Dashboard jika terautentikasi, atau Login jika Tamu)
Route::get('/', [AuthAction::class, 'home'])->name('home');

// Quick demo switch for testing on Mobile / PC (Diblokir mutlak di production & database produksi)
Route::get('/demo-login/{role}', [AuthAction::class, 'demoLogin'])->name('demo.login');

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
