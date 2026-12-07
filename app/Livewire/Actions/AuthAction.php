<?php

namespace App\Livewire\Actions;

use App\Services\Auth\CredentialAuthenticator;
use App\Models\User;
use App\Models\Guru;
use App\Models\Wali;
use App\Models\Siswa;
use App\Models\Notifikasi;
use App\Models\AuditLog;
use App\Services\ParentVerificationService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthAction
{
    public function home(): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('login');
    }

    public function demoLogin(string $role): RedirectResponse
    {
        $activeDb = (string) config('database.connections.' . config('database.default') . '.database');
        if (!app()->environment(['local', 'testing']) || $activeDb === 'sistem_informasi_tkit_production') {
            abort(404);
        }

        $email = match ($role) {
            'admin' => 'admin@tkit-alkautsar.sch.id',
            'guru' => 'fatimah@tkit-alkautsar.sch.id',
            'wali' => 'wali@tkit-alkautsar.sch.id',
            default => null,
        };

        $user = $email ? User::where('email', $email)->first() : null;
        if ($user) {
            Auth::login($user);
            request()->session()->regenerate();
            return redirect()->route('dashboard')->with('success', 'Berhasil masuk sebagai demo: ' . $user->name);
        }

        return redirect()->route('login');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, CredentialAuthenticator $authenticator): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $authenticator->attempt(
            $request,
            (string) $validated['email'],
            (string) $validated['password'],
            $request->boolean('remember')
        );

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function logout(Request $request, CredentialAuthenticator $authenticator): RedirectResponse
    {
        $authenticator->logout($request);

        return redirect('/');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, ParentVerificationService $verificationService): RedirectResponse
    {
        if ($request->filled('role') && strtolower((string) $request->input('role')) !== 'wali_murid') {
            throw ValidationException::withMessages([
                'role' => 'Pendaftaran publik hanya tersedia untuk akun Wali Murid. Akun Guru dibuat oleh Administrator melalui undangan resmi.',
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'hubungan' => ['nullable', 'in:Ayah,Ibu,Wali,Orang Tua'],
            'kode_undangan' => ['nullable', 'string', 'max:64'],
            'child_name' => ['required_without:kode_undangan', 'nullable', 'string', 'max:150'],
            'child_identifier' => ['nullable', 'string', 'max:50'],
            'child_birth_date' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'child_name.required_without' => 'Nama lengkap anak wajib diisi apabila tidak menggunakan kode undangan sekolah.',
            'child_birth_date.before_or_equal' => 'Tanggal lahir anak tidak boleh berada di masa depan.',
        ]);

        $user = $verificationService->registerWaliFromSubmission($validated);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', [], false))->with(
            'success',
            'Akun Wali Murid berhasil didaftarkan! Silakan cek kotak masuk email Anda untuk verifikasi.'
        );
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Password reset email error: ' . $e->getMessage());
        }

        return back()->with('status', 'Jika alamat email Anda terdaftar di sistem kami, tautan pengaturan ulang kata sandi telah dikirimkan ke kotak masuk email Anda.');
    }

    public function showResetPassword(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                try {
                    $user->notify(new \App\Notifications\PasswordChangedNotification(
                        now()->translatedFormat('d F Y, H:i') . ' WIB'
                    ));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi reset password: ' . $e->getMessage());
                }

                AuditLog::log('password_reset', 'users', $user->id, "Pengaturan ulang kata sandi berhasil untuk akun {$user->name}");
            }
        );

        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                            ->withErrors(['email' => __($status)]);
    }

    public function showConfirmPassword(): View
    {
        return view('auth.confirm-password');
    }

    public function confirmPassword(Request $request): RedirectResponse
    {
        $isValid = Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ]);

        if (!$isValid) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Rules\Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        try {
            Auth::logoutOtherDevices($validated['password']);
        } catch (\Throwable) {
            // Session driver / guard fallback
        }
        $request->session()->regenerate();

        try {
            $user->notify(new \App\Notifications\PasswordChangedNotification(
                now()->translatedFormat('d F Y, H:i') . ' WIB'
            ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim email notifikasi pembaruan password: ' . $e->getMessage());
        }

        AuditLog::log('password_updated', 'users', $user->id, "Pembaruan kata sandi berhasil untuk akun {$user->name}");

        return back()->with('status', 'password-updated');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Rules\Password::defaults()->min(8), 'confirmed'],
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
            Auth::logoutOtherDevices($validated['password']);
        } catch (\Throwable) {
            // Session driver / guard fallback
        }
        $request->session()->regenerate();

        try {
            $user->notify(new \App\Notifications\PasswordChangedNotification(
                now()->translatedFormat('d F Y, H:i') . ' WIB'
            ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim email notifikasi pembaruan password: ' . $e->getMessage());
        }

        AuditLog::log('password_updated', 'users', $user->id, "Pembaruan kata sandi berhasil untuk akun {$user->name}");

        return back()
            ->with('status', 'password-updated')
            ->with('success', 'Alhamdulillah! Kata sandi akun Anda berhasil diperbarui. Silakan gunakan kata sandi baru ini.');
    }

    public function showVerificationPrompt(Request $request): RedirectResponse|View
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : view('auth.verify-email');
    }

    public function verifyEmail(EmailVerificationRequest $request, ParentVerificationService $verificationService): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            $verificationService->autoActivateTrustedLinksForUser($request->user());

            return redirect()->intended(route('dashboard', absolute: false) . '?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
            AuditLog::log('email_verified', 'users', $request->user()->id, "Verifikasi alamat email berhasil untuk akun {$request->user()->name}");
            $verificationService->autoActivateTrustedLinksForUser($request->user());
        }

        return redirect()->intended(route('dashboard', absolute: false) . '?verified=1');
    }

    public function sendVerificationNotification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
