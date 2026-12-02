<?php

namespace App\Livewire\Auth;

use App\Services\GuruInvitationService;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.guest')]
class AcceptGuruInvitation extends Component
{
    #[Locked]
    public string $token = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $statusState = 'valid'; // valid | invalid | expired | used | revoked | accepted
    public string $errorMessage = '';
    public string $guruName = '';
    public string $email = '';

    public function mount(string $token, GuruInvitationService $invitationService): void
    {
        $this->token = $token;
        $invitation = $invitationService->findByToken($token);

        if (!$invitation) {
            $this->statusState = 'invalid';
            $this->errorMessage = 'Tautan undangan akun tidak valid atau tidak ditemukan.';
            return;
        }

        $this->guruName = $invitation->guru?->nama_lengkap ?? ($invitation->user?->name ?? 'Tenaga Pendidik');
        $this->email = $invitation->email;

        if ($invitation->isAccepted()) {
            $this->statusState = 'used';
            $this->errorMessage = 'Tautan undangan ini sudah pernah digunakan. Silakan langsung masuk menggunakan email dan kata sandi Anda.';
            return;
        }

        if ($invitation->isRevoked()) {
            $this->statusState = 'revoked';
            $this->errorMessage = 'Tautan undangan ini sudah dibatalkan atau diganti dengan undangan yang lebih baru.';
            return;
        }

        if ($invitation->isExpired()) {
            $this->statusState = 'expired';
            $this->errorMessage = 'Tautan undangan sudah kedaluwarsa. Silakan minta Administrator mengirim ulang undangan.';
            return;
        }

        $this->statusState = 'valid';
    }

    public function activateAccount(GuruInvitationService $invitationService)
    {
        $this->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        try {
            $invitationService->acceptInvitation($this->token, $this->password);
            $this->statusState = 'accepted';
            $this->password = '';
            $this->password_confirmation = '';
            session()->flash('status', 'Akun guru berhasil diaktifkan! Silakan masuk dengan alamat email dan kata sandi baru Anda.');
            return redirect()->route('login');
        } catch (\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
            $this->statusState = 'invalid';
            return null;
        }
    }

    public function render()
    {
        return view('livewire.auth.accept-guru-invitation');
    }
}
