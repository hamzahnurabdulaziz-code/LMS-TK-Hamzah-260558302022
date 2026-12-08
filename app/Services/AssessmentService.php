<?php

namespace App\Services;

use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Models\RaporSiswa;

class AssessmentService
{
    /**
     * Menghitung rekapitulasi penilaian capaian final santri secara deterministik
     * (nilai final terbaru per kegiatan aktif, terisolasi per kelas/tahun ajaran/semester bila disertakan).
     *
     * @param int $siswaId
     * @param int|null $kegiatanId
     * @param int|null $kelasId
     * @param int|null $tahunAjaranId
     * @param string|null $semester
     * @return array<string, mixed>
     */
    public function rekapNilaiSiswa(
        int $siswaId,
        ?int $kegiatanId = null,
        ?int $kelasId = null,
        ?int $tahunAjaranId = null,
        ?string $semester = null
    ): array {
        $kegiatanQuery = Kegiatan::where('status', 'aktif');
        if ($kegiatanId !== null) {
            $kegiatanQuery->where('id', $kegiatanId);
        }
        if ($kelasId !== null) {
            $kegiatanQuery->where('kelas_id', $kelasId);
        }
        if ($tahunAjaranId !== null) {
            $kegiatanQuery->where('tahun_ajaran_id', $tahunAjaranId);
        }
        if ($semester !== null && trim($semester) !== '') {
            $kegiatanQuery->whereIn('semester', RaporSiswa::semesterVariants($semester));
        }

        $allowedKegiatanIds = $kegiatanQuery->pluck('id');
        if ($allowedKegiatanIds->isEmpty()) {
            return [
                'total_penilaian' => 0,
                'skor_bsb' => 0,
                'skor_bsh' => 0,
                'skor_mb' => 0,
                'skor_bb' => 0,
                'daftar_penilaian' => collect(),
            ];
        }

        $latestFinals = PenilaianSiswa::with('kegiatan')
            ->where('siswa_id', $siswaId)
            ->whereIn('kegiatan_id', $allowedKegiatanIds)
            ->where('status', 'final')
            ->orderByDesc('tanggal_penilaian')
            ->orderByDesc('id')
            ->get()
            ->groupBy('kegiatan_id')
            ->map(static fn ($rows) => $rows->first())
            ->values();

        return [
            'total_penilaian' => $latestFinals->count(),
            'skor_bsb' => $latestFinals->where('skala_capaian', 'BSB')->count(),
            'skor_bsh' => $latestFinals->where('skala_capaian', 'BSH')->count(),
            'skor_mb' => $latestFinals->where('skala_capaian', 'MB')->count(),
            'skor_bb' => $latestFinals->where('skala_capaian', 'BB')->count(),
            'daftar_penilaian' => $latestFinals,
        ];
    }
}
