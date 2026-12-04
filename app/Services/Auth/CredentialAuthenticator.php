<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Autentikasi kredensial custom LMS TKIT Al-Kautsar.
 *
 * Layanan terpusat yang dipakai bersama oleh rute HTTP (AuthAction) dan komponen
 * Livewire (Auth\Login):
 * - Guard session `web` bawaan Laravel (Auth::attempt) dengan hash Bcrypt
 *   (kompatibel penuh dengan hash password pengguna lama, termasuk rehash otomatis).
 * - Pembatasan percobaan login per email + IP (RateLimiter).
 * - Penolakan akun nonaktif / menunggu aktivasi undangan.
 * - Regenerasi session ID setelah login (mencegah session fixation).
 */
class CredentialAuthenticator
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    /**
     * @throws ValidationException
     */
    public function attempt(Request $request, string $email, string $password, bool $remember = false): User
    {
        $throttleKey = $this->throttleKey($email, (string) $request->ip());

        $this->ensureIsNotRateLimited($request, $throttleKey);

        $guard = Auth::guard('web');

        if (! $guard->attempt(['email' => trim($email), 'password' => $password], $remember)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        /** @var User $user */
        $user = $guard->user();

        if (! $user->isAccountActive()) {
            $guard->logout();
            RateLimiter::clear($throttleKey);

            throw ValidationException::withMessages([
                'email' => $this->inactiveAccountMessage($user),
            ]);
        }

        RateLimiter::clear($throttleKey);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return $user;
    }

    /**
     * Keluar dari sesi secara aman: hapus autentikasi, invalidasi session, dan ganti token CSRF.
     */
    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    public function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower(trim($email)) . '|' . $ip);
    }

    /**
     * @throws ValidationException
     */
    protected function ensureIsNotRateLimited(Request $request, string $throttleKey): void
    {
        if (! RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($throttleKey);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function inactiveAccountMessage(User $user): string
    {
        return ($user->account_status ?? 'active') === 'pending_invitation'
            ? 'Akun Anda menunggu aktivasi. Silakan cek email undangan untuk mengatur kata sandi terlebih dahulu.'
            : 'Akun Anda saat ini berstatus nonaktif atau diarsipkan. Silakan hubungi Administrator sekolah.';
    }
}
