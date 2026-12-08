<?php

namespace App\Livewire\Auth;

use App\Services\ParentVerificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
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
    public string $child_name = '';
    public string $child_identifier = '';
    public string $child_birth_date = '';

    public function mount(): void
    {
        $kode = trim((string) request()->query('kode', ''));
        if ($kode !== '' && $this->kode_undangan === '') {
            $this->kode_undangan = $kode;
        }
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => 'required|string|confirmed|min:8',
            'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'alamat' => 'nullable|string|max:500',
            'hubungan' => 'required|in:Ayah,Ibu,Wali,Orang Tua',
            'kode_undangan' => 'nullable|string|max:64',
            'child_name' => 'required_without:kode_undangan|nullable|string|max:150',
            'child_identifier' => 'nullable|string|max:50',
            'child_birth_date' => 'nullable|date|before_or_equal:today',
        ];
    }

    protected array $messages = [
        'no_hp.regex' => 'Format nomor HP/WhatsApp hanya boleh berisi angka dan tanda telepon yang valid (8-25 karakter).',
        'child_name.required_without' => 'Nama lengkap anak wajib diisi apabila Anda tidak menggunakan kode undangan.',
        'child_birth_date.before_or_equal' => 'Tanggal lahir anak tidak boleh di masa depan.',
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

        $validated = $this->validate();

        $user = app(ParentVerificationService::class)->registerWaliFromSubmission($validated);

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
