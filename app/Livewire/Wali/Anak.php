<?php

namespace App\Livewire\Wali;

use App\Models\Siswa;
use App\Models\Wali;
use App\Services\ParentVerificationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Anak extends Component
{
    #[Locked]
    public ?int $selectedAnakId = null;

    // Form pengajuan tambahan anak (Multi-Child)
    public string $child_name = '';
    public string $child_identifier = '';
    public string $child_birth_date = '';
    public string $hubungan = 'Orang Tua';

    public function mount(?Wali $wali = null, $anakList = null, ?Siswa $selectedAnak = null): void
    {
        $user = Auth::user();
        $resolvedWali = $wali ?? $user?->wali;
        $list = $anakList ?? ($resolvedWali
            ? $resolvedWali->siswas()->select(['siswas.id'])->get()
            : ($user?->isAdmin() ? Siswa::where('status', 'aktif')->orderBy('nama_lengkap')->limit(30)->get(['id']) : collect()));

        $reqId = request('id');
        if ($reqId !== null && $reqId !== '') {
            $found = $list->firstWhere('id', (int) $reqId);
            if (!$found && $user?->isWaliMurid()) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat data santri ini.');
            }
            $this->selectedAnakId = $found?->id;
        } else {
            $this->selectedAnakId = $selectedAnak?->id ?? $list->first()?->id;
        }
    }

    public function selectAnak(int $id): void
    {
        $user = Auth::user();
        $wali = $user?->wali;
        if ($wali && $wali->siswas()->where('siswas.id', $id)->exists()) {
            $this->selectedAnakId = $id;
        } elseif ($user?->isAdmin() && Siswa::where('id', $id)->exists()) {
            $this->selectedAnakId = $id;
        }
    }

    public function submitChildLinkRequest(): void
    {
        $user = Auth::user();
        if (!$user || !$user->isWaliMurid() || !$user->wali) {
            abort(403, 'Hanya akun Wali Santri yang dapat mengajukan tautan anak.');
        }

        $validated = $this->validate([
            'child_name' => ['required', 'string', 'max:150'],
            'child_identifier' => ['nullable', 'string', 'max:50'],
            'child_birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'hubungan' => ['required', 'in:Ayah,Ibu,Wali,Orang Tua'],
        ], [
            'child_name.required' => 'Nama lengkap ananda wajib diisi.',
            'child_birth_date.before_or_equal' => 'Tanggal lahir anak tidak boleh berada di masa depan.',
        ]);

        $res = app(ParentVerificationService::class)->requestAdditionalChildLink($user, $validated);

        $this->child_name = '';
        $this->child_identifier = '';
        $this->child_birth_date = '';
        session()->flash('success', $res['message']);
    }

    public function render()
    {
        $user = Auth::user();
        $wali = $user?->wali;
        $anakList = $wali
            ? $wali->siswas()->with(['kelasModel.waliKelas'])->get()
            : ($user?->isAdmin() ? Siswa::where('status', 'aktif')->with(['kelasModel.waliKelas'])->orderBy('nama_lengkap')->limit(30)->get() : collect());
        $pendingLinks = $wali ? $wali->pendingSiswaLinks()->get(['siswas.id']) : collect();

        $selectedAnak = $this->selectedAnakId
            ? $anakList->firstWhere('id', $this->selectedAnakId)
            : $anakList->first();

        return view('livewire.wali.anak', [
            'wali' => $wali,
            'anakList' => $anakList,
            'pendingCount' => $pendingLinks->count(),
            'selectedAnak' => $selectedAnak,
        ]);
    }
}
