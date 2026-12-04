<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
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

        $throttleKey = 'confirm-password|' . Auth::id() . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'password' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        $isValid = Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ]);

        if (!$isValid) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        session(['auth.password_confirmed_at' => time()]);

        return redirect()->intended();
    }

    public function render()
    {
        return view('livewire.auth.confirm-password');
    }
}
