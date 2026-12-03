<?php

namespace App\Livewire\Perkembangan;

use App\Livewire\PerkembanganRealtime;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Siswa;

class Index extends PerkembanganRealtime
{
    public function render()
    {
        $kelasList = Kelas::select(['id', 'nama_kelas'])->orderBy('nama_kelas')->get();
        $siswasFilter = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])->orderBy('nama_lengkap')->get();

        $query = PerkembanganSiswa::with(['siswa.kelasModel', 'guru']);

        if (!empty($this->siswa_id)) {
            $query->where('siswa_id', $this->siswa_id);
        }

        if (!empty($this->aspek)) {
            $query->where('aspek_perkembangan', $this->aspek);
        }

        if (!empty($this->kelas_id)) {
            $query->whereHas('siswa', function ($q) {
                $q->where('kelas_id', $this->kelas_id);
            });
        }

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->whereHas('siswa', function ($qs) {
                    $qs->where('nama_lengkap', 'like', '%' . $this->search . '%')
                       ->orWhere('nis', 'like', '%' . $this->search . '%');
                })->orWhere('catatan', 'like', '%' . $this->search . '%');
            });
        }

        $perkembangans = $query->latest('tanggal')->paginate(10);

        $aspekList = PerkembanganSiswa::ASPEK_LIST;

        return view('livewire.perkembangan.index', [
            'perkembangans' => $perkembangans,
            'kelasList' => $kelasList,
            'siswas' => $siswasFilter,
            'aspekList' => $aspekList,
        ]);
    }
}
