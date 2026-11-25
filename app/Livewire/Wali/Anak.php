<?php

namespace App\Livewire\Wali;

use App\Models\Wali;
use App\Models\Siswa;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Anak extends Component
{
    public ?Wali $wali = null;
    public $anakList;
    public ?Siswa $selectedAnak = null;

    public function mount(?Wali $wali = null, $anakList = null, ?Siswa $selectedAnak = null): void
    {
        $user = Auth::user();
        $this->wali = $wali ?? $user?->wali;
        $this->anakList = $anakList ?? ($this->wali ? $this->wali->siswas()->with(['kelasModel', 'perkembangans.guru', 'absensis'])->get() : collect());

        $reqId = request('id');
        if ($reqId !== null && $reqId !== '') {
            $found = $this->anakList->firstWhere('id', (int) $reqId);
            if (!$found && $user?->isWaliMurid()) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat data santri ini.');
            }
            $this->selectedAnak = $found;
        } else {
            $this->selectedAnak = $selectedAnak ?? ($this->anakList->first());
        }
    }

    public function render()
    {
        return view('livewire.wali.anak');
    }
}
