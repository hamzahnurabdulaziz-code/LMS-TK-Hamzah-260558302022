<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use App\Services\GuruInvitationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public int $guruId;

    public function mount(Guru $guru): void
    {
        Gate::authorize('view', $guru);
        $this->guruId = $guru->id;
    }

    public function resendInvitation(): void
    {
        $guru = Guru::with('user')->findOrFail($this->guruId);
        Gate::authorize('invite', $guru);

        try {
            $res = app(GuruInvitationService::class)->resendInvitation($guru, Auth::user());
            session()->flash($res['sent'] ? 'success' : 'error', $res['message']);
        } catch (\InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $guru = Guru::with([
            'user',
            'kelasAmpuan.tahunAjaran',
            'riwayatMengajars.tahunAjaran',
            'riwayatMengajars.kelas',
            'latestInvitation',
            'perkembangans.siswa',
        ])
            ->withCount(['penilaians', 'perkembangans', 'kegiatans', 'absensis'])
            ->findOrFail($this->guruId);

        $user = Auth::user();

        return view('livewire.guru.show', [
            'guru' => $guru,
            'canEdit' => $user ? Gate::forUser($user)->allows('update', $guru) : false,
            'canInvite' => $user ? Gate::forUser($user)->allows('invite', $guru) : false,
            'canManage' => $user ? $user->canManageTeachers() : false,
        ]);
    }
}
