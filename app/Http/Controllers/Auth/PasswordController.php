<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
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

        return back()->with('status', 'password-updated');
    }
}
