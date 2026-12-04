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

        $stats = (clone $query)->selectRaw("
            COUNT(*) as total_penilaian,
            SUM(CASE WHEN skala_capaian = 'BSB' THEN 1 ELSE 0 END) as skor_bsb,
            SUM(CASE WHEN skala_capaian = 'BSH' THEN 1 ELSE 0 END) as skor_bsh,
            SUM(CASE WHEN skala_capaian = 'MB' THEN 1 ELSE 0 END) as skor_mb,
            SUM(CASE WHEN skala_capaian = 'BB' THEN 1 ELSE 0 END) as skor_bb
        ")->first();

        $penilaians = $query->with('kegiatan')->orderByDesc('tanggal_penilaian')->limit(200)->get();

        return [
            'total_penilaian' => (int) ($stats->total_penilaian ?? 0),
            'skor_bsb' => (int) ($stats->skor_bsb ?? 0),
            'skor_bsh' => (int) ($stats->skor_bsh ?? 0),
            'skor_mb' => (int) ($stats->skor_mb ?? 0),
            'skor_bb' => (int) ($stats->skor_bb ?? 0),
            'daftar_penilaian' => $penilaians,
        ];
    }
}
