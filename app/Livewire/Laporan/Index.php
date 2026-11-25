<?php

namespace App\Livewire\Laporan;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\PerkembanganSiswa;
use App\Models\Absensi;
use App\Models\Kelas;
use Livewire\Component;

class Index extends Component
{
    public string $selectedKelasId = '';

    public function render()
    {
        $totalGuru = Guru::count();
        $totalSiswa = Siswa::count();
        $totalPerkembangan = PerkembanganSiswa::count();
        $totalAbsensi = Absensi::count();
        $kelasList = Kelas::orderBy('nama_kelas')->get();

        return view('livewire.laporan.index', [
            'totalGuru' => $totalGuru,
            'totalSiswa' => $totalSiswa,
            'totalPerkembangan' => $totalPerkembangan,
            'totalAbsensi' => $totalAbsensi,
            'kelasList' => $kelasList,
        ]);
    }
}
