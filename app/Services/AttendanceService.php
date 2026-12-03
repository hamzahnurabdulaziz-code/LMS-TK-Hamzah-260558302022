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

        $row = $query->selectRaw("
            SUM(CASE WHEN status_hadir = 'hadir' THEN 1 ELSE 0 END) as total_hadir,
            SUM(CASE WHEN status_hadir = 'sakit' THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN status_hadir = 'izin' THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN status_hadir IN ('alpa', 'alpha') THEN 1 ELSE 0 END) as total_alpa
        ")->first();

        return [
            'total_hadir' => (int) ($row->total_hadir ?? 0),
            'total_sakit' => (int) ($row->total_sakit ?? 0),
            'total_izin' => (int) ($row->total_izin ?? 0),
            'total_alpa' => (int) ($row->total_alpa ?? 0),
        ];
    }

    /**
     * Menghitung total kehadiran siswa untuk keperluan rapor semester.
     *
     * @param int $siswaId
     * @param int|null $tahunAjaranId
     * @param string|null $semester
     * @return array<string, int>
     */
    public function hitungPresensiSemester(int $siswaId, ?int $tahunAjaranId = null, ?string $semester = null): array
    {
        $query = Absensi::where('siswa_id', $siswaId);

        if ($tahunAjaranId) {
            $ta = TahunAjaran::find($tahunAjaranId);
            if ($ta && $ta->tanggal_mulai && $ta->tanggal_selesai) {
                $start = $ta->tanggal_mulai->copy()->startOfDay();
                $end = $ta->tanggal_selesai->copy()->endOfDay();
                if ($semester !== null) {
                    $midPoint = $start->copy()->addDays((int) floor($start->diffInDays($end) / 2));
                    if (\App\Models\RaporSiswa::normalizeSemester($semester) === '1') {
                        $query->whereBetween('tanggal', [$start->toDateString(), $midPoint->toDateString()]);
                    } else {
                        $query->whereBetween('tanggal', [$midPoint->copy()->addDay()->toDateString(), $end->toDateString()]);
                    }
                } else {
                    $query->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()]);
                }
            }
        }

        $row = $query->selectRaw("
            SUM(CASE WHEN status_hadir = 'hadir' THEN 1 ELSE 0 END) as hadir,
            SUM(CASE WHEN status_hadir = 'sakit' THEN 1 ELSE 0 END) as sakit,
            SUM(CASE WHEN status_hadir = 'izin' THEN 1 ELSE 0 END) as izin,
            SUM(CASE WHEN status_hadir IN ('alpa', 'alpha') THEN 1 ELSE 0 END) as alpa
        ")->first();

        return [
            'hadir' => (int) ($row->hadir ?? 0),
            'sakit' => (int) ($row->sakit ?? 0),
            'izin' => (int) ($row->izin ?? 0),
            'alpa' => (int) ($row->alpa ?? 0),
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
