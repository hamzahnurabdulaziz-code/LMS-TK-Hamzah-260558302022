<?php

namespace App\Livewire\Actions;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Models\Guru;
use App\Models\Wali;
use App\Models\Siswa;
use App\Models\Notifikasi;
use App\Models\AuditLog;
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
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function showRegister(): View
    {
        $siswas = Siswa::with('kelasModel')->orderBy('nama_lengkap')->get();
        return view('auth.register', compact('siswas'));
    }

    public function register(Request $request): RedirectResponse
    {
        $role = $request->input('role', 'wali_murid');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['nullable', 'in:wali_murid,guru'],
        ];

        if ($role === 'wali_murid') {
            $rules['no_hp'] = ['nullable', 'string', 'max:25'];
            $rules['alamat'] = ['nullable', 'string'];
            $rules['hubungan'] = ['nullable', 'string', 'max:50'];
            $rules['siswa_id'] = ['nullable'];
        } elseif ($role === 'guru') {
            $rules['nip'] = ['nullable', 'string', 'max:50', 'unique:gurus,nip'];
            $rules['jenis_kelamin'] = ['nullable', 'in:L,P'];
            $rules['jabatan'] = ['nullable', 'string', 'max:100'];
            $rules['no_hp'] = ['nullable', 'string', 'max:25'];
            $rules['alamat'] = ['nullable', 'string'];
        }

        $request->validate($rules);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $role,
            'email_verified_at' => now(),
        ]);

        if ($role === 'wali_murid') {
            $wali = Wali::create([
                'user_id' => $user->id,
                'nama' => $request->name,
                'no_hp' => $request->no_hp ?? '-',
                'alamat' => $request->alamat,
            ]);

            $siswaId = $request->input('siswa_id');
            if ($siswaId && $siswaId !== 'new') {
                $siswa = Siswa::find($siswaId);
                if ($siswa) {
                    $wali->siswas()->attach($siswa->id, [
                        'hubungan' => $request->hubungan ?? 'Orang Tua'
                    ]);

                    if (empty($siswa->no_hp_orang_tua)) {
                        $siswa->update([
                            'nama_orang_tua' => $request->name,
                            'no_hp_orang_tua' => $request->no_hp,
                        ]);
                    }
                }
            } elseif ($request->filled('nama_santri_baru')) {
                $nisGenerated = 'TKIT-' . date('y') . str_pad(Siswa::count() + 1, 2, '0', STR_PAD_LEFT);
                $siswa = Siswa::create([
                    'nis' => $nisGenerated,
                    'nama_lengkap' => $request->nama_santri_baru,
                    'jenis_kelamin' => $request->input('jk_santri_baru', 'L'),
                    'tanggal_lahir' => $request->input('tgl_lahir_santri_baru', now()->subYears(4)->toDateString()),
                    'alamat' => $request->alamat,
                    'nama_orang_tua' => $request->name,
                    'no_hp_orang_tua' => $request->no_hp,
                    'status' => 'aktif',
                    'tahun_ajaran' => '2026/2027',
                ]);

                $wali->siswas()->attach($siswa->id, [
                    'hubungan' => $request->hubungan ?? 'Orang Tua'
                ]);
            }

            Notifikasi::create([
                'user_id' => $user->id,
                'wali_murid_id' => $wali->id,
                'judul' => 'Ahlan Wa Sahlan di Portal TKIT Al-Kautsar',
                'isi' => 'Selamat datang Bapak/Ibu ' . $user->name . '. Akun Anda telah berhasil terhubung dengan sistem informasi sekolah. Anda dapat memantau observasi perkembangan dan presensi ananda secara langsung.',
                'dibaca_pada' => null,
            ]);
        } elseif ($role === 'guru') {
            Guru::create([
                'user_id' => $user->id,
                'nip' => !empty($request->nip) ? trim($request->nip) : null,
                'nama_lengkap' => $request->name,
                'jenis_kelamin' => $request->jenis_kelamin ?: 'P',
                'jabatan' => $request->jabatan ?: 'Guru Kelas',
                'email' => $request->email,
                'no_telepon' => $request->no_hp,
                'no_hp' => $request->no_hp,
                'alamat' => $request->alamat,
                'status' => 'aktif',
                'is_active' => true,
            ]);
        }

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', [], false))->with('success', 'Akun berhasil didaftarkan dan Anda telah berhasil masuk ke sistem!');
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

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false) . '?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
            AuditLog::log('email_verified', 'users', $request->user()->id, "Verifikasi alamat email berhasil untuk akun {$request->user()->name}");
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
