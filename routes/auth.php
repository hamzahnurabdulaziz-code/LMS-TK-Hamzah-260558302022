<?php

use App\Livewire\Actions\AuthAction;
use App\Livewire\Actions\ProfileAction;
use App\Livewire\Profile\ChangePassword;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes (TKIT Al-Kautsar)
|--------------------------------------------------------------------------
|
| Rute autentikasi akun berbasis Livewire: Login, Registrasi, Lupa/Reset Password,
| Verifikasi Email, Konfirmasi Password, Pembaruan Password Mandiri,
| dan Signed URL Verifikasi Perubahan Email.
|
*/

Route::middleware('guest')->group(function () {
    Route::get('register', [AuthAction::class, 'showRegister'])
        ->name('register');

    Route::post('register', [AuthAction::class, 'register'])
        ->middleware('throttle:5,1');

    Route::get('login', [AuthAction::class, 'showLogin'])
        ->name('login');

    Route::post('login', [AuthAction::class, 'login']);

    Route::get('forgot-password', [AuthAction::class, 'showForgotPassword'])
        ->name('password.request');

    Route::post('forgot-password', [AuthAction::class, 'sendResetLinkEmail'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('reset-password/{token}', [AuthAction::class, 'showResetPassword'])
        ->name('password.reset');

    Route::post('reset-password', [AuthAction::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', [AuthAction::class, 'showVerificationPrompt'])
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', [AuthAction::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [AuthAction::class, 'sendVerificationNotification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [AuthAction::class, 'showConfirmPassword'])
        ->name('password.confirm');

    Route::post('confirm-password', [AuthAction::class, 'confirmPassword'])
        ->middleware('throttle:5,1');

    Route::put('password', [AuthAction::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    // Change Password (Dedicated UI dengan Eye Toggle & Validasi Keamanan)
    Route::get('change-password', ChangePassword::class)->name('password.change');
    Route::put('change-password', [AuthAction::class, 'changePassword'])
        ->middleware('throttle:5,1')
        ->name('password.change.update');

    Route::post('logout', [AuthAction::class, 'logout'])
        ->name('logout');
});

// Undangan Aktivasi Akun Guru (Token Sekali Pakai dengan Masa Kedaluwarsa)
Route::get('/undangan-guru/{token}', \App\Livewire\Auth\AcceptGuruInvitation::class)
    ->middleware(['throttle:15,1'])
    ->name('guru.invitation.accept');

// Verifikasi perubahan alamat email (Signed URL - dapat diakses langsung dari tautan inbox email)
Route::get('/profile/email/verify/{user}', [ProfileAction::class, 'verifyEmailChange'])
    ->middleware(['signed'])
    ->name('profile.email.verify');
