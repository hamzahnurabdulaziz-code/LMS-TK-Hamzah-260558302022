<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\PenilaianSiswa;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReportService
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Membuat atau mengambil draf rapor dengan kalkulasi kehadiran otomatis yang konsisten.
     */
    public function generateDraft(int $siswaId, int $kelasId, int $tahunAjaranId, string $semester, ?User $actor = null): RaporSiswa
    {
        $normalizedSemester = RaporSiswa::normalizeSemester($semester);
        $variants = RaporSiswa::semesterVariants($normalizedSemester);

        return DB::transaction(function () use ($siswaId, $kelasId, $tahunAjaranId, $normalizedSemester, $variants, $actor) {
            $existing = RaporSiswa::where('siswa_id', $siswaId)
                ->where('kelas_id', $kelasId)
                ->where('tahun_ajaran_id', $tahunAjaranId)
                ->whereIn('semester', $variants)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (!$existing->isPublished()) {
                    $existing->recalculatePresensi();
                }
                return $existing;
            }

            $rapor = RaporSiswa::create([
                'siswa_id' => $siswaId,
                'kelas_id' => $kelasId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'semester' => $normalizedSemester,
                'status' => RaporSiswa::STATUS_DRAFT,
                'versi' => 1,
                'total_hadir' => 0,
                'total_sakit' => 0,
                'total_izin' => 0,
                'total_alpa' => 0,
                'updated_by' => $actor?->id,
            ]);
            $rapor->recalculatePresensi();

            return $rapor;
        });
    }

    /**
     * Generate draft rapor massal untuk seluruh santri aktif di satu kelas tanpa duplikasi.
     *
     * @return array{created: int, existing: int, incomplete_students: array<int, string>}
     */
    public function batchGenerateDraftsForKelas(int $kelasId, int $tahunAjaranId, string $semester, User $actor): array
    {
        $kelas = Kelas::findOrFail($kelasId);
        if (!$actor->isAdmin()) {
            if (!$actor->guru || (int) $kelas->wali_kelas_id !== (int) $actor->guru->id) {
                abort(403, 'Anda hanya berwenang membuat rapor massal pada kelas yang Anda ampu.');
            }
        }

        $normalizedSemester = RaporSiswa::normalizeSemester($semester);
        $variants = RaporSiswa::semesterVariants($normalizedSemester);

        $siswas = Siswa::where('status', 'aktif')
            ->where(function ($q) use ($kelasId, $tahunAjaranId) {
                $q->where('kelas_id', $kelasId)
                    ->orWhereHas('siswaKelas', function ($sk) use ($kelasId, $tahunAjaranId) {
                        $sk->where('kelas_id', $kelasId)
                            ->where('tahun_ajaran_id', $tahunAjaranId)
                            ->whereIn('status', ['aktif', 'selesai', 'lulus']);
                    });
            })
            ->orderBy('nama_lengkap')
            ->get();

        $activeKegiatanIds = Kegiatan::where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('semester', $variants)
            ->where('status', 'aktif')
            ->pluck('id');

        $created = 0;
        $existingCount = 0;
        $incomplete = [];

        DB::transaction(function () use (
            $siswas,
            $kelasId,
            $tahunAjaranId,
            $normalizedSemester,
            $variants,
            $activeKegiatanIds,
            $actor,
            &$created,
            &$existingCount,
            &$incomplete
        ) {
            foreach ($siswas as $siswa) {
                if ($activeKegiatanIds->isNotEmpty()) {
                    $assessedCount = PenilaianSiswa::where('siswa_id', $siswa->id)
                        ->whereIn('kegiatan_id', $activeKegiatanIds)
                        ->where('status', 'final')
                        ->distinct('kegiatan_id')
                        ->count('kegiatan_id');

                    if ($assessedCount < $activeKegiatanIds->count()) {
                        $incomplete[] = $siswa->nama_lengkap;
                    }
                }

                $existing = RaporSiswa::where('siswa_id', $siswa->id)
                    ->where('kelas_id', $kelasId)
                    ->where('tahun_ajaran_id', $tahunAjaranId)
                    ->whereIn('semester', $variants)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if (!$existing->isPublished()) {
                        $existing->recalculatePresensi();
                    }
                    $existingCount++;
                    continue;
                }

                $rapor = RaporSiswa::create([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $kelasId,
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'semester' => $normalizedSemester,
                    'status' => RaporSiswa::STATUS_DRAFT,
                    'versi' => 1,
                    'updated_by' => $actor->id,
                ]);
                $rapor->recalculatePresensi();
                $created++;
            }

            AuditLog::log(
                'batch_generate_rapor',
                'rapor_siswas',
                $kelasId,
                "Generate draft rapor massal kelas ID {$kelasId} Sem {$normalizedSemester} (baru: {$created}, sudah ada: {$existingCount})",
                $actor->id
            );
        });

        return [
            'created' => $created,
            'existing' => $existingCount,
            'incomplete_students' => $incomplete,
        ];
    }

    /**
     * Publikasi massal seluruh draft rapor yang memenuhi kelengkapan nilai pada satu kelas.
     *
     * @return array{published: int, skipped_incomplete: array<int, string>}
     */
    public function batchPublishForKelas(int $kelasId, int $tahunAjaranId, string $semester, User $actor): array
    {
        $kelas = Kelas::findOrFail($kelasId);
        if (!$actor->isAdmin()) {
            if (!$actor->guru || (int) $kelas->wali_kelas_id !== (int) $actor->guru->id) {
                abort(403, 'Anda hanya berwenang menerbitkan rapor massal pada kelas yang Anda ampu.');
            }
        }

        $normalizedSemester = RaporSiswa::normalizeSemester($semester);
        $variants = RaporSiswa::semesterVariants($normalizedSemester);

        $activeKegiatanIds = Kegiatan::where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('semester', $variants)
            ->where('status', 'aktif')
            ->pluck('id');

        $publishedCount = 0;
        $skipped = [];

        DB::transaction(function () use (
            $kelasId,
            $tahunAjaranId,
            $variants,
            $activeKegiatanIds,
            $actor,
            &$publishedCount,
            &$skipped
        ) {
            $drafts = RaporSiswa::with(['siswa', 'tahunAjaran', 'kelas'])
                ->where('kelas_id', $kelasId)
                ->where('tahun_ajaran_id', $tahunAjaranId)
                ->whereIn('semester', $variants)
                ->where('status', RaporSiswa::STATUS_DRAFT)
                ->lockForUpdate()
                ->get();

            foreach ($drafts as $rapor) {
                if (!Gate::forUser($actor)->allows('publish', $rapor)) {
                    continue;
                }

                if ($activeKegiatanIds->isNotEmpty()) {
                    $assessedCount = PenilaianSiswa::where('siswa_id', $rapor->siswa_id)
                        ->whereIn('kegiatan_id', $activeKegiatanIds)
                        ->where('status', 'final')
                        ->distinct('kegiatan_id')
                        ->count('kegiatan_id');

                    if ($assessedCount < $activeKegiatanIds->count()) {
                        $skipped[] = $rapor->siswa?->nama_lengkap ?? ('Santri #' . $rapor->siswa_id);
                        continue;
                    }
                }

                $rapor->recalculatePresensi();
                $hadPublishedHistory = $rapor->tanggal_terbit !== null;
                $nextVersi = $hadPublishedHistory ? ((int) $rapor->versi + 1) : max(1, (int) $rapor->versi);
                $snapshot = $rapor->buildDataSnapshot($actor);

                $rapor->update([
                    'status' => RaporSiswa::STATUS_PUBLISHED,
                    'tanggal_terbit' => now(),
                    'versi' => $nextVersi,
                    'published_by' => $actor->id,
                    'updated_by' => $actor->id,
                    'data_snapshot' => $snapshot,
                ]);
                $rapor->tambahRiwayatRevisi("Publikasi massal rapor resmi versi {$nextVersi}", $actor);
                $publishedCount++;
            }

            if ($publishedCount > 0) {
                AuditLog::log(
                    'batch_publish_rapor',
                    'rapor_siswas',
                    $kelasId,
                    "Publikasi massal {$publishedCount} rapor kelas ID {$kelasId}",
                    $actor->id
                );
            }
        });

        return [
            'published' => $publishedCount,
            'skipped_incomplete' => $skipped,
        ];
    }

    /**
     * Memperbarui isi rapor dengan proteksi transaksi dan sinkronisasi presensi/revisi.
     *
     * @param RaporSiswa $rapor
     * @param array<string, mixed> $data
     * @param mixed $user
     * @return RaporSiswa
     */
    public function updateRapor(RaporSiswa $rapor, array $data, $user): RaporSiswa
    {
        return DB::transaction(function () use ($rapor, $data, $user) {
            $locked = RaporSiswa::lockForUpdate()->with(['tahunAjaran', 'siswa'])->findOrFail($rapor->id);
            $wasPublished = $locked->isPublished();

            $allowedFields = array_intersect_key($data, array_flip([
                'catatan_wali_kelas',
                'narasi_capaian',
                'rekomendasi',
            ]));
            $locked->fill($allowedFields);
            $locked->updated_by = $user?->id;

            if ($wasPublished) {
                $locked->status = RaporSiswa::STATUS_DRAFT;
                $locked->tambahRiwayatRevisi(
                    (string) ($data['catatan_revisi'] ?? 'Membuka revisi draf rapor'),
                    $user instanceof User ? $user : null
                );
            } else {
                $locked->save();
            }

            AuditLog::log(
                'update_rapor',
                'rapor_siswas',
                $locked->id,
                'Memperbarui rapor santri ID: ' . $locked->siswa_id,
                $user?->id
            );

            return $locked;
        });
    }

    /**
     * Mengoreksi presensi rapor resmi dengan sinkronisasi tabel absensis, kenaikan versi, dan snapshot.
     *
     * @param RaporSiswa $rapor
     * @param array<string, mixed> $presensi
     * @param string $alasan
     * @param mixed $user
     * @return RaporSiswa
     */
    public function koreksiPresensi(RaporSiswa $rapor, array $presensi, string $alasan, $user): RaporSiswa
    {
        return DB::transaction(function () use ($rapor, $presensi, $alasan, $user) {
            $locked = RaporSiswa::lockForUpdate()->with(['tahunAjaran', 'kelas', 'siswa'])->findOrFail($rapor->id);
            $actor = $user instanceof User ? $user : null;

            if (!empty($presensi['tanggal']) && !empty($presensi['status_hadir'])) {
                $tanggal = Carbon::parse((string) $presensi['tanggal'])->toDateString();
                $range = $locked->getSemesterDateRange();
                if ($range !== null && ($tanggal < $range['start_date'] || $tanggal > $range['end_date'])) {
                    throw new DomainException(
                        "Tanggal koreksi berada di luar rentang Semester {$range['semester']} ({$range['start_date']} s.d. {$range['end_date']})."
                    );
                }

                $status = $this->attendanceService->normalizeStatus((string) $presensi['status_hadir']);
                $sk = SiswaKelas::where('siswa_id', $locked->siswa_id)
                    ->where('kelas_id', $locked->kelas_id)
                    ->where('tahun_ajaran_id', $locked->tahun_ajaran_id)
                    ->orderByDesc('id')
                    ->first();

                Absensi::updateOrCreate(
                    ['siswa_id' => $locked->siswa_id, 'tanggal' => $tanggal],
                    [
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $actor?->guru?->id ?? $locked->kelas?->wali_kelas_id,
                        'status_hadir' => $status,
                        'keterangan' => "[Koreksi Rapor]: {$alasan}",
                        'approval_status' => 'approved',
                    ]
                );

                $locked->recalculatePresensi();
            } else {
                $locked->total_hadir = (int) ($presensi['total_hadir'] ?? ($presensi['hadir'] ?? $locked->total_hadir));
                $locked->total_sakit = (int) ($presensi['total_sakit'] ?? ($presensi['sakit'] ?? $locked->total_sakit));
                $locked->total_izin = (int) ($presensi['total_izin'] ?? ($presensi['izin'] ?? $locked->total_izin));
                $locked->total_alpa = (int) ($presensi['total_alpa'] ?? ($presensi['alpa'] ?? $locked->total_alpa));
                $locked->save();
            }

            if ($locked->isPublished()) {
                $locked->versi = ((int) $locked->versi) + 1;
                $locked->data_snapshot = $locked->buildDataSnapshot($actor);
            }
            $locked->tambahRiwayatRevisi("Koreksi presensi: {$alasan}", $actor);

            AuditLog::log(
                'koreksi_presensi_rapor',
                'rapor_siswas',
                $locked->id,
                'Koreksi presensi rapor santri ID: ' . $locked->siswa_id . ' alasan: ' . $alasan,
                $actor?->id
            );

            return $locked;
        });
    }
}
