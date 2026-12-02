<?php

namespace App\Services;

use App\Models\PenilaianSiswa;
use App\Models\Kegiatan;
use App\Models\Siswa;

class AssessmentService
{
    /**
     * Menghitung rekapitulasi penilaian perkembangan siswa.
     *
     * @param int $siswaId
     * @param int|null $kegiatanId
     * @return array<string, mixed>
     */
    public function rekapNilaiSiswa(int $siswaId, ?int $kegiatanId = null): array
    {
        $query = PenilaianSiswa::where('siswa_id', $siswaId);
        if ($kegiatanId) {
            $query->where('kegiatan_id', $kegiatanId);
        }

        $penilaians = $query->with('kegiatan')->get();

        return [
            'total_penilaian' => $penilaians->count(),
            'skor_bsb' => $penilaians->where('skala_capaian', 'BSB')->count(),
            'skor_bsh' => $penilaians->where('skala_capaian', 'BSH')->count(),
            'skor_mb' => $penilaians->where('skala_capaian', 'MB')->count(),
            'skor_bb' => $penilaians->where('skala_capaian', 'BB')->count(),
            'daftar_penilaian' => $penilaians,
        ];
    }
}
