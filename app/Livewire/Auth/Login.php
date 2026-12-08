<?php

namespace App\Livewire\Auth;

use App\Services\Auth\CredentialAuthenticator;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;
    public string $selectedPortal = 'guru';

    protected $rules = [
        'email' => 'required|string|email',
        'password' => 'required|string',
    ];

    public function selectPortal(string $portal): void
    {
        if (in_array($portal, ['guru', 'wali'], true)) {
            $this->selectedPortal = $portal;

            if (\App\Livewire\Actions\AuthAction::isDemoModeEnabled()) {
                $this->email = $portal === 'wali'
                    ? 'wali@tkit-alkautsar.sch.id'
                    : 'fatimah@tkit-alkautsar.sch.id';
            }
        }
    }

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
