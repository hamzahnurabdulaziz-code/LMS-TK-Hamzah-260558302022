<?php

namespace App\Livewire\Perkembangan;

use App\Models\AuditLog;
use App\Models\PerkembanganSiswa;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public PerkembanganSiswa $perkembangan;

    public function mount(PerkembanganSiswa $perkembangan): void
    {
        $perkembangan->load(['siswa.kelasModel', 'guru', 'siswaKelas.tahunAjaran']);
        PerkembanganSiswa::authorizeClassAccess(Auth::user(), $perkembangan->siswa);

        $this->perkembangan = $perkembangan;
    }

    public function delete()
    {
        $this->perkembangan->loadMissing('siswa.kelasModel');
        PerkembanganSiswa::authorizeClassAccess(Auth::user(), $this->perkembangan->siswa);

        $id = $this->perkembangan->id;
        $nama = $this->perkembangan->siswa?->nama_lengkap ?? 'Santri';
        $this->perkembangan->delete();

        AuditLog::log('delete', 'perkembangan_siswas', $id, "Menghapus observasi perkembangan santri: {$nama}");

        session()->flash('success', "Catatan perkembangan {$nama} berhasil dihapus.");
        return redirect()->route('perkembangan.index');
    }

    public function render()
    {
        return view('livewire.perkembangan.show');
    }
}
