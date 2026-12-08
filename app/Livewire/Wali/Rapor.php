<?php

namespace App\Livewire\Wali;

use App\Models\Wali;
use App\Models\Siswa;
use App\Models\RaporSiswa;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Rapor extends Component
{
    public ?Wali $wali = null;
    public $anakList;
    public ?Siswa $selectedAnak = null;
    public $rapors;

    public function mount(
        ?Wali $wali = null,
        $anakList = null,
        ?Siswa $selectedAnak = null,
        $rapors = null
    ): void {
        $user = Auth::user();
        $this->wali = $wali ?? $user?->wali;
        $this->anakList = $anakList ?? ($this->wali
            ? $this->wali->siswas()->with('kelasModel.waliKelas')->get()
            : ($user?->isAdmin() ? Siswa::where('status', 'aktif')->with('kelasModel.waliKelas')->orderBy('nama_lengkap')->limit(30)->get() : collect()));

        $reqId = request('id');
        if ($reqId !== null && $reqId !== '') {
            $found = $this->anakList->firstWhere('id', (int) $reqId);
            if (!$found && $user?->isWaliMurid()) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat rapor santri ini.');
            }
            $this->selectedAnak = $found;
        } else {
            $this->selectedAnak = $selectedAnak ?? ($this->anakList->first());
        }

        $this->rapors = $rapors ?? ($this->selectedAnak
            ? RaporSiswa::where('siswa_id', $this->selectedAnak->id)
                ->published()
                ->with(['kelas', 'tahunAjaran'])
                ->latest()
                ->get()
            : collect());
    }

    public function render()
    {
        return view('livewire.wali.rapor');
    }
}
