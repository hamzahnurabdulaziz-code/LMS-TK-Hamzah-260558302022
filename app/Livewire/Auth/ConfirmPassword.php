<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ConfirmPassword extends Component
{
    public string $password = '';

    public function confirmPassword()
    {
        $this->validate([
            'password' => 'required|string',
        ]);

        $isValid = Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ]);

        if (!$isValid) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        return redirect()->intended();
    }

    public function render()
    {
        return view('livewire.auth.confirm-password');
    }
}
