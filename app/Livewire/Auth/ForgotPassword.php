<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class ForgotPassword extends Component
{
    public string $email = '';
    public string $status = '';

    protected $rules = [
        'email' => 'required|email',
    ];

    public function sendResetLink()
    {
        $this->validate();

        $throttleKey = 'forgot-password:' . strtolower(trim($this->email)) . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Terlalu banyak permintaan reset sandi. Coba lagi dalam {$seconds} detik.");
            return;
        }
        RateLimiter::hit($throttleKey, 60);

        Password::sendResetLink($this->only('email'));

        // Selalu tampilkan pesan generik agar alamat email terdaftar tidak dapat ditebak (cegah enumerasi)
        $this->status = 'Jika alamat email tersebut terdaftar di sistem kami, tautan pengaturan ulang kata sandi telah dikirimkan.';
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}
