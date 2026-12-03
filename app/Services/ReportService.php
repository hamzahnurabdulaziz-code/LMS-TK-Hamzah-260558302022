<?php

namespace App\Services;

use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class ReportService
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Membuat atau mengambil draf rapor dengan kalkulasi kehadiran otomatis.
     */
    public function generateDraft(int $siswaId, int $kelasId, int $tahunAjaranId, string $semester): RaporSiswa
    {
        $normalizedSemester = RaporSiswa::normalizeSemester($semester);
        $presensi = $this->attendanceService->hitungPresensiSemester($siswaId, $tahunAjaranId, $normalizedSemester);

        $rapor = RaporSiswa::firstOrNew([
            'siswa_id' => $siswaId,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunAjaranId,
            'semester' => $normalizedSemester,
        ]);

        if (!$rapor->exists) {
            $rapor->total_hadir = $presensi['hadir'];
            $rapor->total_sakit = $presensi['sakit'];
            $rapor->total_izin = $presensi['izin'];
            $rapor->total_alpa = $presensi['alpa'];
            $rapor->status = RaporSiswa::STATUS_DRAFT;
            $rapor->save();
        }

        return $rapor;
    }

    /**
     * Memperbarui isi rapor dengan proteksi transaksi.
     *
     * @param RaporSiswa $rapor
     * @param array<string, mixed> $data
     * @param mixed $user
     * @return RaporSiswa
     */
    public function updateRapor(RaporSiswa $rapor, array $data, $user): RaporSiswa
    {
        return DB::transaction(function () use ($rapor, $data, $user) {
            $rapor->fill($data);
            $rapor->save();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'update_rapor',
                'description' => 'Memperbarui rapor santri ID: ' . $rapor->siswa_id,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $rapor;
        });
    }

    /**
     * Mengoreksi presensi rapor resmi dengan jejak revisi.
     *
     * @param RaporSiswa $rapor
     * @param array<string, int> $presensi
     * @param string $alasan
     * @param mixed $user
     * @return RaporSiswa
     */
    public function koreksiPresensi(RaporSiswa $rapor, array $presensi, string $alasan, $user): RaporSiswa
    {
        return DB::transaction(function () use ($rapor, $presensi, $alasan, $user) {
            $lama = [
                'total_hadir' => $rapor->total_hadir,
                'total_sakit' => $rapor->total_sakit,
                'total_izin' => $rapor->total_izin,
                'total_alpa' => $rapor->total_alpa,
            ];

            $rapor->total_hadir = $presensi['total_hadir'] ?? ($presensi['hadir'] ?? $rapor->total_hadir);
            $rapor->total_sakit = $presensi['total_sakit'] ?? ($presensi['sakit'] ?? $rapor->total_sakit);
            $rapor->total_izin = $presensi['total_izin'] ?? ($presensi['izin'] ?? $rapor->total_izin);
            $rapor->total_alpa = $presensi['total_alpa'] ?? ($presensi['alpa'] ?? $rapor->total_alpa);
            $rapor->catatan_revisi = $alasan;

            // Catat ke riwayat revisi
            $riwayat = $rapor->riwayat_revisi ?? [];
            $riwayat[] = [
                'timestamp' => now()->toIso8601String(),
                'user_id' => $user->id,
                'user_name' => $user->name,
                'tipe' => 'koreksi_presensi',
                'alasan' => $alasan,
                'data_lama' => $lama,
                'data_baru' => $presensi,
            ];
            $rapor->riwayat_revisi = $riwayat;
            $rapor->save();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'koreksi_presensi_rapor',
                'description' => 'Koreksi presensi rapor santri ID: ' . $rapor->siswa_id . ' alasan: ' . $alasan,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $rapor;
        });
    }
}
