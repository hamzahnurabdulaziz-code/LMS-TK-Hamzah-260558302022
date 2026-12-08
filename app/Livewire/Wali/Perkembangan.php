<?php

namespace App\Livewire\Wali;

use App\Models\Wali;
use App\Models\PerkembanganSiswa;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Perkembangan extends Component
{
    use WithPagination;

    public ?string $selectedAnakId = null;

    protected $queryString = [
        'selectedAnakId' => ['except' => '', 'as' => 'id'],
    ];

    public function mount(?string $selectedAnakId = null): void
    {
        $this->selectedAnakId = $selectedAnakId ?? request('id');
        $this->checkAuthorization();
    }

    protected function checkAuthorization(): void
    {
        $user = Auth::user();
        if ($this->selectedAnakId && $user?->isWaliMurid()) {
            $wali = $user->wali;
            $owns = $wali ? $wali->siswas()->where('siswas.id', (int) $this->selectedAnakId)->exists() : false;
            if (!$owns) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat catatan perkembangan santri ini.');
            }
        }
    }

    public function render()
    {
        $this->checkAuthorization();
        $user = Auth::user();
        $wali = $user?->wali;
        $anakList = $wali
            ? $wali->siswas()->with('kelasModel')->get()
            : ($user?->isAdmin() ? \App\Models\Siswa::where('status', 'aktif')->with('kelasModel')->orderBy('nama_lengkap')->limit(30)->get() : collect());

        if ($this->selectedAnakId) {
            $selectedAnak = $anakList->firstWhere('id', (int) $this->selectedAnakId);
        } else {
            $selectedAnak = $anakList->first();
        }

        $perkembangans = collect();
        if ($selectedAnak) {
            $perkembangans = PerkembanganSiswa::where('siswa_id', $selectedAnak->id)
                ->where('status_bagikan', 'sudah_dibagikan')
                ->with('guru')
                ->latest('tanggal')
                ->paginate(10);
        }

        return view('livewire.wali.perkembangan', [
            'wali' => $wali,
            'anakList' => $anakList,
            'selectedAnak' => $selectedAnak,
            'perkembangans' => $perkembangans,
        ]);
    }
}
