<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceService
{
    /**
     * Menghitung rekapitulasi kehadiran harian per kelas atau global.
     *
     * @param string|null $tanggal
     * @param int|null $kelasId
     * @return array<string, int>
     */
    public function getRekapHarian(?string $tanggal = null, ?int $kelasId = null): array
    {
        $date = $tanggal ?: Carbon::today()->toDateString();
        $query = Absensi::where('tanggal', $date);

        if ($kelasId) {
            $query->whereHas('siswa', function ($q) use ($kelasId) {
                $q->where('kelas_id', $kelasId);
            });
        }

        return [
            'total_hadir' => (clone $query)->where('status_hadir', 'hadir')->count(),
            'total_sakit' => (clone $query)->where('status_hadir', 'sakit')->count(),
            'total_izin' => (clone $query)->where('status_hadir', 'izin')->count(),
            'total_alpa' => (clone $query)->whereIn('status_hadir', ['alpa', 'alpha'])->count(),
        ];
    }

    /**
     * Menghitung total kehadiran siswa untuk keperluan rapor semester.
     *
     * @param int $siswaId
     * @param int|null $tahunAjaranId
     * @return array<string, int>
     */
    public function hitungPresensiSemester(int $siswaId, ?int $tahunAjaranId = null): array
    {
        $query = Absensi::where('siswa_id', $siswaId);

        if ($tahunAjaranId) {
            $ta = TahunAjaran::find($tahunAjaranId);
            if ($ta && $ta->tanggal_mulai && $ta->tanggal_selesai) {
                $query->whereBetween('tanggal', [$ta->tanggal_mulai, $ta->tanggal_selesai]);
            }
        }

        return [
            'hadir' => (clone $query)->where('status_hadir', 'hadir')->count(),
            'sakit' => (clone $query)->where('status_hadir', 'sakit')->count(),
            'izin' => (clone $query)->where('status_hadir', 'izin')->count(),
            'alpa' => (clone $query)->whereIn('status_hadir', ['alpa', 'alpha'])->count(),
        ];
    }

    /**
     * Menyimpan absensi batch dengan transaksi database atomik.
     *
     * @param array<int, array<string, mixed>> $items
     * @param string $tanggal
     * @return int
     */
    public function simpanBatch(array $items, string $tanggal): int
    {
        return DB::transaction(function () use ($items, $tanggal) {
            $saved = 0;
            foreach ($items as $item) {
                if (empty($item['siswa_id']) || empty($item['status_hadir'])) {
                    continue;
                }

                Absensi::updateOrCreate(
                    [
                        'siswa_id' => $item['siswa_id'],
                        'tanggal' => $tanggal,
                    ],
                    [
                        'status_hadir' => strtolower($item['status_hadir']),
                        'keterangan' => $item['keterangan'] ?? null,
                    ]
                );
                $saved++;
            }
            return $saved;
        });
    }
}
