<?php

namespace App\Livewire\Siswa;

use App\Models\AuditLog;
use App\Models\Siswa;
use App\Models\SiswaInvite;
use App\Models\Wali;
use App\Services\ParentVerificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public int $siswaId;

    // Admin Wali Link / Invite controls
    public string $selectedWaliId = '';
    public string $hubungan = 'Orang Tua';
    public string $inviteEmail = '';
    public string $inviteHubungan = 'Orang Tua';

    #[Locked]
    public ?string $generatedInviteCode = null;

    public function mount(Siswa $siswa): void
    {
        Gate::authorize('view', $siswa);
        $this->siswaId = $siswa->id;
    }

    public function generateInvite(): void
    {
        $siswa = Siswa::with('kelasModel')->findOrFail($this->siswaId);
        $this->authorizeInviteManagement($siswa);

        $this->validate([
            'inviteEmail' => ['nullable', 'email', 'max:255'],
            'inviteHubungan' => ['required', 'in:Ayah,Ibu,Wali,Orang Tua'],
        ]);

        $result = SiswaInvite::generateForSiswa(
            $siswa,
            Auth::user(),
            trim($this->inviteEmail) !== '' ? strtolower(trim($this->inviteEmail)) : null,
            $this->inviteHubungan
        );

        $this->generatedInviteCode = $result['code'];
        AuditLog::log(
            'generate_siswa_invite',
            'siswa_invites',
            $result['invite']->id,
            "Menerbitkan kode undangan opsional untuk santri {$siswa->nama_lengkap}",
            Auth::id()
        );

        session()->flash('success', 'Kode undangan opsional sekali pakai berhasil dibuat.');
    }

    public function revokeInvite(int $inviteId): void
    {
        $siswa = Siswa::with('kelasModel')->findOrFail($this->siswaId);
        $this->authorizeInviteManagement($siswa);

        $invite = SiswaInvite::where('siswa_id', $this->siswaId)->findOrFail($inviteId);
        if ($invite->used_at === null && $invite->revoked_at === null) {
            $invite->update(['revoked_at' => now()]);
            AuditLog::log('revoke_siswa_invite', 'siswa_invites', $invite->id, "Mencabut kode undangan siswa ID {$this->siswaId}", Auth::id());
            session()->flash('success', 'Kode undangan berhasil dicabut.');
        }
    }

    public function linkExistingWali(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'selectedWaliId' => ['required', 'integer', 'exists:walis,id'],
            'hubungan' => ['required', 'in:Ayah,Ibu,Wali,Orang Tua'],
        ], [
            'selectedWaliId.required' => 'Pilih akun wali murid yang akan ditautkan.',
        ]);

        $siswa = Siswa::findOrFail($this->siswaId);
        $wali = Wali::with('user')->findOrFail((int) $this->selectedWaliId);

        app(ParentVerificationService::class)->linkAndVerifyByAdmin(
            $wali,
            $siswa,
            $this->hubungan,
            Auth::user(),
            'Ditautkan dari halaman detail santri'
        );

        $this->selectedWaliId = '';
        session()->flash('success', "Wali {$wali->nama} berhasil ditautkan & diverifikasi ke {$siswa->nama_lengkap}.");
    }

    public function revokeWaliLink(int $waliId): void
    {
        $this->authorizeAdmin();
        $wali = Wali::with('user')->findOrFail($waliId);

        app(ParentVerificationService::class)->revokeLinkByAdmin(
            $wali,
            $this->siswaId,
            Auth::user(),
            'Dicabut melalui halaman detail santri'
        );

        session()->flash('success', "Tautan wali {$wali->nama} telah dicabut.");
    }

    private function authorizeInviteManagement(Siswa $siswa): void
    {
        Gate::authorize('update', $siswa);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::check() && Auth::user()->isAdmin(), 403, 'Hanya Administrator yang berwenang mengelola tautan wali murid.');
    }

    public function render()
    {
        $siswa = Siswa::with(['kelasModel.waliKelas', 'allWaliLinks.user', 'invites.creator', 'invites.usedBy'])
            ->findOrFail($this->siswaId);

        $allWalis = Auth::user()?->isAdmin()
            ? Wali::with('user:id,email')->orderBy('nama')->get(['id', 'user_id', 'nama', 'no_hp'])
            : collect();

        return view('livewire.siswa.show', [
            'siswa' => $siswa,
            'allWalis' => $allWalis,
            'canManageInvites' => Auth::check() && Gate::allows('update', $siswa),
        ]);
    }
}
