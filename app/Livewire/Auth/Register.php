<?php

namespace App\Livewire\Auth;

use App\Models\AuditLog;
use App\Models\Notifikasi;
use App\Models\SiswaInvite;
use App\Models\User;
use App\Models\Wali;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $no_hp = '';
    public string $alamat = '';
    public string $hubungan = 'Ayah';
    public string $kode_undangan = '';

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => 'required|string|confirmed|min:8',
            'no_hp' => 'required|string|max:25',
            'alamat' => 'required|string|max:500',
            'hubungan' => 'required|in:Ayah,Ibu,Wali',
            'kode_undangan' => 'required|string|max:64',
        ];
    }

    protected array $messages = [
        'kode_undangan.required' => 'Kode undangan resmi dari sekolah wajib diisi.',
    ];

    public function register()
    {
        $throttleKey = 'register:' . request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan pendaftaran. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }
        RateLimiter::hit($throttleKey, 60);

        $this->validate();

        $plainCode = strtoupper(trim($this->kode_undangan));
        $tokenHash = hash('sha256', $plainCode);
        $normalizedEmail = strtolower(trim($this->email));

        $user = DB::transaction(function () use ($tokenHash, $normalizedEmail) {
            $invite = SiswaInvite::where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if (!$invite || !$invite->isUsable($normalizedEmail)) {
                throw ValidationException::withMessages([
                    'kode_undangan' => 'Kode undangan tidak valid, sudah digunakan, kedaluwarsa, atau tidak sesuai dengan alamat email Anda.',
                ]);
            }

            $user = new User([
                'name' => $this->name,
                'email' => $normalizedEmail,
                'password' => Hash::make($this->password),
                'account_status' => 'active',
            ]);
            $user->forceFill([
                'role' => 'wali_murid',
                'email_verified_at' => null,
            ])->save();

            $wali = Wali::create([
                'user_id' => $user->id,
                'nama' => $this->name,
                'no_hp' => $this->no_hp,
                'alamat' => $this->alamat,
            ]);

            $wali->siswas()->syncWithoutDetaching([
                $invite->siswa_id => ['hubungan' => $this->hubungan],
            ]);

            $invite->update([
                'used_at' => now(),
                'used_by_user_id' => $user->id,
            ]);

            Notifikasi::create([
                'user_id' => $user->id,
                'wali_murid_id' => $wali->id,
                'judul' => 'Ahlan Wa Sahlan di Portal TKIT Al-Kautsar',
                'isi' => 'Selamat datang Bapak/Ibu ' . $user->name . '. Akun Anda telah terhubung secara aman melalui kode undangan sekolah.',
                'dibaca_pada' => null,
            ]);

            AuditLog::log(
                'register_wali',
                'users',
                $user->id,
                "Registrasi Wali Murid {$user->email} melalui kode undangan untuk siswa ID {$invite->siswa_id}",
                $user->id
            );

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return redirect()->route('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
