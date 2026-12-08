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
        $user = \Illuminate\Support\Facades\Auth::user();
        $allowedKelasIds = Kelas::authorizedIdsFor($user);

        $siswaQuery = Siswa::query();
        $perkembanganQuery = PerkembanganSiswa::query();
        $absensiQuery = Absensi::query();
        $kelasQuery = Kelas::orderBy('nama_kelas');

        if ($allowedKelasIds !== null) {
            $safeIds = empty($allowedKelasIds) ? [-1] : $allowedKelasIds;
            $siswaQuery->whereIn('kelas_id', $safeIds);
            $perkembanganQuery->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $safeIds));
            $absensiQuery->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $safeIds));
            $kelasQuery->whereIn('id', $safeIds);
        }

        return view('livewire.laporan.index', [
            'totalGuru' => Guru::count(),
            'totalSiswa' => $siswaQuery->count(),
            'totalPerkembangan' => $perkembanganQuery->count(),
            'totalAbsensi' => $absensiQuery->count(),
            'kelasList' => $kelasQuery->get(),
            'canExportGuru' => $user ? $user->can('export', Guru::class) : false,
        ]);
    }
}
