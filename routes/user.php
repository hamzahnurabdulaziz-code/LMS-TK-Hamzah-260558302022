<?php

use App\Livewire\Dashboard;
use App\Livewire\Notifikasi;
use App\Livewire\Profile;
use App\Livewire\Pengumuman;
use App\Livewire\Actions\ProfileAction;
use App\Livewire\Actions\WaliMuridAction;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User Routes (TKIT Al-Kautsar)
|--------------------------------------------------------------------------
|
| Rute bersama untuk semua civitas sekolah yang telah terautentikasi
| berbasis Full-Page Livewire Components:
| - Dashboard adaptif berdasarkan peran pengguna
| - Profil pengguna & pembaruan alamat surel
| - Penandaan status notifikasi sistem
| - Papan pengumuman publik internal sekolah
|
*/

Route::middleware(['auth'])->group(function () {
    // DASHBOARD (Full-Page Livewire Component adaptif)
    Route::get('/dashboard', Dashboard\Index::class)->name('dashboard');

    // PROFILE MANAGEMENT (Full-Page Livewire Component)
    Route::get('/profile', Profile\Edit::class)->name('profile.edit');
    Route::patch('/profile', [ProfileAction::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileAction::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/email/change', [ProfileAction::class, 'updateEmail'])
        ->middleware('throttle:5,1')
        ->name('profile.email.change');
    Route::post('/profile/email/cancel', [ProfileAction::class, 'cancelEmailChange'])->name('profile.email.cancel');
    Route::post('/profile/email/resend', [ProfileAction::class, 'resendEmailChange'])
        ->middleware('throttle:5,1')
        ->name('profile.email.resend');

    // NOTIFIKASI ACTIONS & INBOX TERPADU
    Route::get('/notifikasi', Notifikasi\Index::class)->name('notifikasi.index');
    Route::post('/notifikasi/{id}/read', [WaliMuridAction::class, 'markAsRead'])->whereNumber('id')->name('notifikasi.read');
    Route::post('/notifikasi/read-all', [WaliMuridAction::class, 'markAllRead'])->name('notifikasi.readAll');
    Route::delete('/notifikasi/{id}', [WaliMuridAction::class, 'destroyNotifikasi'])->whereNumber('id')->name('notifikasi.destroy');
    Route::delete('/notifikasi', [WaliMuridAction::class, 'clearAllNotifikasi'])->name('notifikasi.clearAll');

    // PENGUMUMAN PUBLIK INTERNAL (Full-Page Livewire Component)
    Route::get('/pengumuman', Pengumuman\Index::class)->name('pengumuman.index');
    Route::get('/pengumuman/{pengumuman}', Pengumuman\Show::class)
        ->whereNumber('pengumuman')
        ->name('pengumuman.show');
});
