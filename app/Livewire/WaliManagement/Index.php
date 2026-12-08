<?php

namespace App\Livewire\WaliManagement;

use App\Models\AuditLog;
use App\Models\Siswa;
use App\Models\SiswaInvite;
use App\Models\Wali;
use App\Services\ParentVerificationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'semua';

    // Modal / Panel penautan anak manual oleh Admin
    public bool $showLinkModal = false;

    #[Locked]
    public ?int $selectedWaliId = null;
    public string $linkSiswaId = '';
    public string $linkHubungan = 'Orang Tua';
    public string $linkCatatan = '';

    // Generator Kode Undangan Opsional
    public string $inviteSiswaId = '';
    public string $inviteEmail = '';
    public string $inviteHubungan = 'Orang Tua';

    #[Locked]
    public ?string $generatedInviteCode = null;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openLinkModal(int $waliId): void
    {
        $this->authorizeAdmin();
        $wali = Wali::findOrFail($waliId);
        $this->selectedWaliId = $wali->id;
        $this->linkSiswaId = '';
        $this->linkHubungan = (string) ($wali->catatan_pengajuan['hubungan'] ?? 'Orang Tua');
        $this->linkCatatan = '';
        $this->showLinkModal = true;
    }

    public function closeLinkModal(): void
    {
        $this->showLinkModal = false;
        $this->selectedWaliId = null;
        $this->resetValidation(['linkSiswaId', 'linkHubungan', 'linkCatatan']);
    }

    public function linkAndVerify(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'linkSiswaId' => ['required', 'integer', 'exists:siswas,id'],
            'linkHubungan' => ['required', 'in:Ayah,Ibu,Wali,Orang Tua'],
            'linkCatatan' => ['nullable', 'string', 'max:255'],
        ], [
            'linkSiswaId.required' => 'Pilih data santri terlebih dahulu.',
        ]);

        $wali = Wali::with('user')->findOrFail($this->selectedWaliId);
        $siswa = Siswa::findOrFail((int) $this->linkSiswaId);

        app(ParentVerificationService::class)->linkAndVerifyByAdmin(
            $wali,
            $siswa,
            $this->linkHubungan,
            Auth::user(),
            trim($this->linkCatatan) !== '' ? trim($this->linkCatatan) : null
        );

        $this->closeLinkModal();
        session()->flash('success', "Relasi Wali {$wali->nama} dengan santri {$siswa->nama_lengkap} berhasil diverifikasi.");
    }

    public function approveLink(int $waliId, int $siswaId): void
    {
        $this->authorizeAdmin();
        $wali = Wali::with('user')->findOrFail($waliId);
        $siswa = Siswa::findOrFail($siswaId);
        $pivot = $wali->allSiswaLinks()->where('siswas.id', $siswaId)->first()?->pivot;

        app(ParentVerificationService::class)->linkAndVerifyByAdmin(
            $wali,
            $siswa,
            (string) ($pivot?->hubungan ?? 'Orang Tua'),
            Auth::user(),
            'Disetujui melalui Manajemen Wali Murid'
        );

        session()->flash('success', "Tautan {$wali->nama} -> {$siswa->nama_lengkap} berhasil disetujui.");
    }

    public function rejectLink(int $waliId, int $siswaId): void
    {
        $this->authorizeAdmin();
        $wali = Wali::with('user')->findOrFail($waliId);

        app(ParentVerificationService::class)->rejectLinkByAdmin(
            $wali,
            $siswaId,
            Auth::user(),
            'Data pengajuan belum sesuai catatan sekolah'
        );

        session()->flash('success', "Pengajuan tautan untuk wali {$wali->nama} ditolak.");
    }

    public function revokeLink(int $waliId, int $siswaId): void
    {
        $this->authorizeAdmin();
        $wali = Wali::with('user')->findOrFail($waliId);

        app(ParentVerificationService::class)->revokeLinkByAdmin(
            $wali,
            $siswaId,
            Auth::user(),
            'Tautan dicabut oleh Administrator'
        );

        session()->flash('success', "Akses tautan santri untuk wali {$wali->nama} telah dicabut.");
    }

    public function toggleAccountStatus(int $waliId): void
    {
        $this->authorizeAdmin();
        $wali = Wali::with('user')->findOrFail($waliId);
        if (!$wali->user) {
            return;
        }

        $nextStatus = $wali->user->account_status === 'active' ? 'suspended' : 'active';
        $wali->user->update(['account_status' => $nextStatus]);

        AuditLog::log(
            'admin_toggle_wali_account',
            'users',
            $wali->user->id,
            "Administrator mengubah status akun wali {$wali->user->email} menjadi {$nextStatus}",
            Auth::id()
        );

        session()->flash(
            'success',
            $nextStatus === 'active'
                ? "Akun {$wali->user->name} diaktifkan kembali."
                : "Akun {$wali->user->name} dinonaktifkan (suspended)."
        );
    }

    public function generateInvite(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'inviteSiswaId' => ['required', 'integer', 'exists:siswas,id'],
            'inviteEmail' => ['nullable', 'email', 'max:255'],
            'inviteHubungan' => ['required', 'in:Ayah,Ibu,Wali,Orang Tua'],
        ], [
            'inviteSiswaId.required' => 'Pilih santri untuk menerbitkan kode undangan opsional.',
        ]);

        $siswa = Siswa::findOrFail((int) $this->inviteSiswaId);
        $generated = SiswaInvite::generateForSiswa(
            $siswa,
            Auth::user(),
            trim($this->inviteEmail) !== '' ? strtolower(trim($this->inviteEmail)) : null,
            $this->inviteHubungan
        );

        $this->generatedInviteCode = $generated['code'];
        AuditLog::log(
            'generate_siswa_invite',
            'siswa_invites',
            $generated['invite']->id,
            "Administrator menerbitkan kode undangan opsional untuk santri {$siswa->nama_lengkap}",
            Auth::id()
        );

        session()->flash('success', "Kode undangan opsional untuk {$siswa->nama_lengkap} berhasil diterbitkan.");
    }

    public function revokeInvite(int $inviteId): void
    {
        $this->authorizeAdmin();

        $invite = SiswaInvite::findOrFail($inviteId);
        if ($invite->used_at === null && $invite->revoked_at === null) {
            $invite->update(['revoked_at' => now()]);
            AuditLog::log(
                'revoke_siswa_invite',
                'siswa_invites',
                $invite->id,
                "Administrator mencabut kode undangan siswa ID {$invite->siswa_id}",
                Auth::id()
            );
            session()->flash('success', 'Kode undangan berhasil dicabut.');
        }
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::check() && Auth::user()->isAdmin(), 403, 'Akses Terbatas untuk Administrator.');
    }

    public function render()
    {
        $this->authorizeAdmin();

        $query = Wali::with(['user', 'allSiswaLinks.kelasModel']);

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('no_hp', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('allSiswaLinks', function ($sq) use ($search) {
                        $sq->where('nama_lengkap', 'like', '%' . $search . '%')
                            ->orWhere('nis', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($this->statusFilter === 'menunggu_verifikasi') {
            $query->where(function ($q) {
                $q->where('verification_status', 'menunggu_verifikasi')
                    ->orWhere('catatan_pengajuan', 'like', '%"has_pending_claim":true%')
                    ->orWhereHas('allSiswaLinks', fn ($sq) => $sq->where('siswa_wali_murid.status', 'menunggu_verifikasi'));
            });
        } elseif ($this->statusFilter === 'terverifikasi') {
            $query->where('verification_status', 'terverifikasi')
                ->whereHas('allSiswaLinks', fn ($sq) => $sq->where('siswa_wali_murid.status', 'terverifikasi'));
        } elseif ($this->statusFilter === 'ditolak_dicabut') {
            $query->where(function ($q) {
                $q->where('verification_status', 'ditolak')
                    ->orWhereHas('allSiswaLinks', fn ($sq) => $sq->whereIn('siswa_wali_murid.status', ['ditolak', 'dicabut']));
            });
        } elseif ($this->statusFilter === 'suspended') {
            $query->whereHas('user', fn ($uq) => $uq->where('account_status', '!=', 'active'));
        }

        $walis = $query->latest('id')->paginate(12);

        $pendingCount = Wali::where('verification_status', 'menunggu_verifikasi')
            ->orWhere('catatan_pengajuan', 'like', '%"has_pending_claim":true%')
            ->orWhereHas('allSiswaLinks', fn ($sq) => $sq->where('siswa_wali_murid.status', 'menunggu_verifikasi'))
            ->count();

        $siswaList = Siswa::where('status', 'aktif')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nis', 'nama_lengkap', 'kelas_id', 'kelas', 'email_wali']);

        $recentInvites = SiswaInvite::with(['siswa:id,nama_lengkap,nis,kelas', 'creator:id,name', 'usedBy:id,name,email'])
            ->latest('id')
            ->take(20)
            ->get();

        return view('livewire.wali-management.index', [
            'walis' => $walis,
            'pendingCount' => $pendingCount,
            'siswaList' => $siswaList,
            'recentInvites' => $recentInvites,
        ]);
    }
}
