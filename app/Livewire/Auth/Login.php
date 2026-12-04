<?php

namespace App\Livewire\Auth;

use App\Services\Auth\CredentialAuthenticator;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    protected $rules = [
        'email' => 'required|string|email',
        'password' => 'required|string',
    ];

    public function login(CredentialAuthenticator $authenticator)
    {
        $this->validate();

        $authenticator->attempt(
            request(),
            $this->email,
            $this->password,
            $this->remember
        );

        return redirect()->intended(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
