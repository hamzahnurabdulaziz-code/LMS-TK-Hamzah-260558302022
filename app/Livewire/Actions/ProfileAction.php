<?php

namespace App\Livewire\Actions;

use App\Http\Requests\Profile\UpdateProfileRequest;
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
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        // Perubahan email wajib melalui alur updateEmail() (current_password + signed URL)
        $user->fill($request->safe()->only(['name']));

        $newFotoPath = null;
        $oldFotoToDelete = null;
        if ($request->hasFile('foto_profil')) {
            $uploaded = $request->file('foto_profil');
            $ext = strtolower($uploaded->getClientOriginalExtension() ?: 'jpg');
            $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
            $filename = Str::random(32) . '.' . $safeExt;
            $newFotoPath = $uploaded->storeAs('foto-profil/users/' . $user->id, $filename, 'public');

            if ($user->foto_profil && !Str::startsWith($user->foto_profil, ['http://', 'https://'])) {
                $oldFotoToDelete = $user->foto_profil;
            }
            $user->foto_profil = $newFotoPath;
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($user, $newFotoPath, $oldFotoToDelete) {
                $user->save();

                if ($user->guru) {
                    $guruUpdate = ['nama_lengkap' => $user->name];
                    if ($newFotoPath !== null) {
                        $guruUpdate['foto'] = $newFotoPath;
                    }
                    $user->guru->update($guruUpdate);
                }

                if ($user->wali) {
                    $user->wali->update(['nama' => $user->name]);
                }

                if ($oldFotoToDelete !== null) {
                    \Illuminate\Support\Facades\DB::afterCommit(static function () use ($oldFotoToDelete) {
                        if (Storage::disk('public')->exists($oldFotoToDelete)) {
                            Storage::disk('public')->delete($oldFotoToDelete);
                        }
                    });
                }
            });
        } catch (\Throwable $e) {
            if ($newFotoPath !== null && Storage::disk('public')->exists($newFotoPath)) {
                Storage::disk('public')->delete($newFotoPath);
            }
            throw $e;
        }

        AuditLog::log('update', 'users', $user->id, "Pembaruan profil/foto profil akun {$user->name}");

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldEmail = $user->email;
        $rules = [
            'current_password' => ['required', 'current_password'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
        ];
        if ($user->guru) {
            $rules['email'][] = Rule::unique(\App\Models\Guru::class, 'email')->ignore($user->guru->id);
        }

        $request->validate($rules, [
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

        $conflictUser = User::where('email', $newEmail)->where('id', '!=', $user->id)->exists();
        $conflictGuru = $user->guru
            ? \App\Models\Guru::where('email', $newEmail)->where('id', '!=', $user->guru->id)->exists()
            : false;

        if ($conflictUser || $conflictGuru) {
            $user->pending_email = null;
            $user->save();

            return redirect()->route('login')->with('error', 'Alamat email tersebut sudah digunakan oleh akun lain.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $newEmail) {
            $lockedUser = User::lockForUpdate()->findOrFail($user->id);
            $lockedUser->email = $newEmail;
            $lockedUser->pending_email = null;
            $lockedUser->forceFill(['email_verified_at' => now()])->save();

            if ($lockedUser->guru) {
                $lockedUser->guru->update(['email' => $newEmail]);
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

        if ($user->guru && $user->guru->isActive()) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => 'Akun guru berstatus Aktif tidak dapat dihapus mandiri. Hubungi Administrator untuk menonaktifkan tugas terlebih dahulu.',
            ], 'userDeletion');
        }

        $fotoToDelete = ($user->foto_profil && !Str::startsWith($user->foto_profil, ['http://', 'https://']))
            ? $user->foto_profil
            : null;

        Auth::logout();

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $fotoToDelete) {
            $user->delete();
            if ($fotoToDelete !== null) {
                \Illuminate\Support\Facades\DB::afterCommit(static function () use ($fotoToDelete) {
                    if (Storage::disk('public')->exists($fotoToDelete)) {
                        Storage::disk('public')->delete($fotoToDelete);
                    }
                });
            }
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
