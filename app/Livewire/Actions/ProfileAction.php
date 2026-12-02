<?php

namespace App\Livewire\Actions;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\EmailChangeRequestedNotification;
use App\Notifications\VerifyPendingEmailNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileAction
{
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        // Perubahan email wajib melalui alur updateEmail() (current_password + signed URL)
        $user->fill($request->safe()->only(['name']));

        if ($request->hasFile('foto_profil')) {
            $filename = Str::random(32) . '.jpg';
            $newPath = $request->file('foto_profil')->storeAs('foto-profil/users/' . $user->id, $filename, 'public');

            $oldPath = $user->foto_profil;
            if ($oldPath && !Str::startsWith($oldPath, ['http://', 'https://']) && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $user->foto_profil = $newPath;

            if ($user->guru) {
                $user->guru->update(['foto' => $newPath]);
            }
        }

        $user->save();

        AuditLog::log('update', 'users', $user->id, "Pembaruan profil/foto profil akun {$user->name}");

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($request->user()->id),
            ],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini yang Anda masukkan tidak sesuai.',
            'current_password.required' => 'Kata sandi saat ini wajib diisi untuk verifikasi keamanan.',
            'email.required' => 'Alamat email baru wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut telah terdaftar pada akun lain.',
        ]);

        $user = $request->user();
        $newEmail = strtolower(trim($request->email));

        if ($user->email === $newEmail) {
            return Redirect::route('profile.edit')->withErrors(['email' => 'Alamat email baru harus berbeda dari alamat email akun Anda saat ini.']);
        }

        $user->pending_email = $newEmail;
        $user->save();

        $verificationUrl = URL::temporarySignedRoute(
            'profile.email.verify',
            now()->addMinutes(60),
            ['user' => $user->id, 'email' => $newEmail]
        );

        try {
            Notification::route('mail', $newEmail)->notify(
                new VerifyPendingEmailNotification($verificationUrl, $newEmail)
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal kirim email verifikasi alamat baru: ' . $e->getMessage());
            $user->pending_email = null;
            $user->save();

            return Redirect::route('profile.edit')->withErrors([
                'email' => 'Gagal mengirim email verifikasi ke alamat baru. Mohon periksa konfigurasi email atau coba beberapa saat lagi.',
            ]);
        }

        try {
            $user->notify(
                new EmailChangeRequestedNotification($newEmail, now()->translatedFormat('d F Y, H:i') . ' WIB')
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim email peringatan ke email lama: ' . $e->getMessage());
        }

        AuditLog::log('email_change_requested', 'users', $user->id, "Pengajuan perubahan email dari {$user->email} ke {$newEmail}");

        return Redirect::route('profile.edit')->with('status', 'pending-email-sent');
    }

    public function resendEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->pending_email) {
            return Redirect::route('profile.edit')->with('status', 'no-pending-email');
        }

        $verificationUrl = URL::temporarySignedRoute(
            'profile.email.verify',
            now()->addMinutes(60),
            ['user' => $user->id, 'email' => $user->pending_email]
        );

        try {
            Notification::route('mail', $user->pending_email)->notify(
                new VerifyPendingEmailNotification($verificationUrl, $user->pending_email)
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal kirim ulang email verifikasi alamat baru: ' . $e->getMessage());
        }

        return Redirect::route('profile.edit')->with('status', 'pending-email-resent');
    }

    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->pending_email = null;
        $user->save();

        AuditLog::log('email_change_cancelled', 'users', $user->id, "Pembatalan pengajuan perubahan alamat email");

        return Redirect::route('profile.edit')->with('status', 'pending-email-cancelled');
    }

    public function verifyEmailChange(Request $request, User $user): RedirectResponse
    {
        $emailFromUrl = $request->query('email');

        if (!$user->pending_email || $user->pending_email !== $emailFromUrl) {
            return redirect()->route('login')->with('error', 'Tautan verifikasi perubahan email tidak valid atau sudah kedaluwarsa.');
        }

        $oldEmail = $user->email;
        $newEmail = strtolower(trim($user->pending_email));

        if (User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
            $user->pending_email = null;
            $user->save();

            return redirect()->route('login')->with('error', 'Alamat email tersebut sudah digunakan oleh akun lain.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $newEmail) {
            $user->email = $newEmail;
            $user->pending_email = null;
            $user->forceFill(['email_verified_at' => now()])->save();

            if ($user->guru) {
                $user->guru->update(['email' => $newEmail]);
            }
        });

        AuditLog::log('email_changed', 'users', $user->id, "Alamat email berhasil diverifikasi dan diubah dari {$oldEmail} ke {$newEmail}");

        if (Auth::check()) {
            return Redirect::route('profile.edit')->with('status', 'email-changed-successfully');
        }

        return redirect()->route('login')->with('status', 'Alamat email baru Anda telah berhasil diverifikasi. Silakan masuk menggunakan email baru Anda.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => 'Administrator utama terakhir tidak boleh dihapus demi menjaga kendali sistem sekolah.',
            ], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
