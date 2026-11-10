<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordController extends Controller
{
    public function edit()
    {
        return view('profile.change-password');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults()->min(8), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok dengan data akun Anda.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru harus memiliki panjang minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        try {
            $user->notify(new \App\Notifications\PasswordChangedNotification(
                now()->translatedFormat('d F Y, H:i') . ' WIB'
            ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim email notifikasi pembaruan password: ' . $e->getMessage());
        }

        \App\Models\AuditLog::log('password_updated', 'users', $user->id, "Pembaruan kata sandi berhasil untuk akun {$user->name}");

        return back()
            ->with('status', 'password-updated')
            ->with('success', 'Alhamdulillah! Kata sandi akun Anda berhasil diperbarui. Silakan gunakan kata sandi baru ini.');
    }
}
