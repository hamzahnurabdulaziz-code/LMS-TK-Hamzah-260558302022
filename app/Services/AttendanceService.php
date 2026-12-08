<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Notifikasi;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public const LOCKED_RAPOR_MESSAGE = 'Presensi pada tanggal tersebut sudah terkunci oleh Rapor resmi yang telah diterbitkan. Silakan gunakan fitur Koreksi Presensi Rapor.';

    /**
     * Normalisasi string tanggal presensi secara aman tanpa risiko 500 InvalidFormatException.
     */
    public function parseSafeDate(?string $tanggal = null): string
    {
        try {
            if ($tanggal === null || trim($tanggal) === '') {
                return Carbon::today(config('app.timezone', 'Asia/Jakarta'))->toDateString();
            }

            return Carbon::parse($tanggal)
                ->timezone(config('app.timezone', 'Asia/Jakarta'))
                ->toDateString();
        } catch (\Throwable) {
            return Carbon::today(config('app.timezone', 'Asia/Jakarta'))->toDateString();
        }
    }

    /**
     * Normalisasi kode status kehadiran ('alpha' -> 'alpa').
     */
    public function normalizeStatus(string $status): string
    {
        $raw = strtolower(trim($status));

        return in_array($raw, ['alpa', 'alpha'], true) ? 'alpa' : $raw;
    }

    /**
     * Menghitung rekapitulasi kehadiran harian per kelas atau global.
     *
     * @param string|null $tanggal
     * @param int|null $kelasId
     * @return array<string, int>
     */
    public function getRekapHarian(?string $tanggal = null, ?int $kelasId = null): array
    {
        $date = $this->parseSafeDate($tanggal);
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
            if ($ta) {
                if ($semester !== null && trim($semester) !== '') {
                    $range = $ta->getSemesterDateRange($semester);
                    if ($range !== null) {
                        $query->whereBetween('tanggal', [$range['start_date'], $range['end_date']]);
                    }
                } elseif ($ta->tanggal_mulai && $ta->tanggal_selesai) {
                    $query->whereBetween('tanggal', [
                        $ta->tanggal_mulai->toDateString(),
                        $ta->tanggal_selesai->toDateString(),
                    ]);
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
     * Mencatat atau memperbarui status kehadiran satu siswa secara atomik dengan proteksi kunci rapor.
     */
    public function recordSingleStatus(
        int $siswaId,
        string $tanggal,
        string $status,
        ?int $guruId = null,
        ?string $keterangan = null,
        bool $preserveExistingKeterangan = true
    ): Absensi {
        $tanggalStr = $this->parseSafeDate($tanggal);
        $finalStatus = $this->normalizeStatus($status);
        $cleanKet = $keterangan !== null && trim($keterangan) !== ''
            ? mb_substr(trim($keterangan), 0, 255)
            : null;

        return DB::transaction(function () use (
            $siswaId,
            $tanggalStr,
            $finalStatus,
            $guruId,
            $cleanKet,
            $preserveExistingKeterangan
        ) {
            $existing = Absensi::where('siswa_id', $siswaId)
                ->where('tanggal', $tanggalStr)
                ->lockForUpdate()
                ->first();

            if (RaporSiswa::isDateLockedByPublishedRapor($siswaId, $tanggalStr)) {
                throw new DomainException(self::LOCKED_RAPOR_MESSAGE);
            }

            $sk = SiswaKelas::where('siswa_id', $siswaId)
                ->where('status', 'aktif')
                ->latest()
                ->first();

            if ($existing) {
                $payload = [
                    'status_hadir' => $finalStatus,
                    'guru_id' => $guruId ?? $existing->guru_id,
                    'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                ];

                if (!$preserveExistingKeterangan) {
                    $payload['keterangan'] = $cleanKet;
                } elseif ($cleanKet !== null && ($existing->keterangan === null || $existing->keterangan === '')) {
                    $payload['keterangan'] = $cleanKet;
                }

                if ($existing->approval_status === 'pending') {
                    $payload['approval_status'] = in_array($finalStatus, ['izin', 'sakit'], true)
                        ? 'approved'
                        : 'rejected';
                    $payload['approved_at'] = now();
                }

                $existing->update($payload);

                return $existing;
            }

            return Absensi::create([
                'siswa_id' => $siswaId,
                'tanggal' => $tanggalStr,
                'siswa_kelas_id' => $sk?->id,
                'guru_id' => $guruId,
                'status_hadir' => $finalStatus,
                'keterangan' => $cleanKet,
                'approval_status' => 'approved',
            ]);
        });
    }

    /**
     * Memperbarui catatan/keterangan kehadiran satu siswa secara atomik dengan proteksi kunci rapor.
     */
    public function saveSingleKeterangan(
        int $siswaId,
        string $tanggal,
        ?string $keterangan,
        ?int $guruId = null,
        string $fallbackStatus = 'hadir'
    ): Absensi {
        $tanggalStr = $this->parseSafeDate($tanggal);
        $cleanKet = mb_substr(trim((string) $keterangan), 0, 255);
        $normalizedFallback = $this->normalizeStatus($fallbackStatus);
        if (!in_array($normalizedFallback, ['hadir', 'sakit', 'izin', 'alpa'], true)) {
            $normalizedFallback = 'hadir';
        }

        return DB::transaction(function () use (
            $siswaId,
            $tanggalStr,
            $cleanKet,
            $guruId,
            $normalizedFallback
        ) {
            $existing = Absensi::where('siswa_id', $siswaId)
                ->where('tanggal', $tanggalStr)
                ->lockForUpdate()
                ->first();

            if (RaporSiswa::isDateLockedByPublishedRapor($siswaId, $tanggalStr)) {
                throw new DomainException(self::LOCKED_RAPOR_MESSAGE);
            }

            if ($existing) {
                $existing->update(['keterangan' => $cleanKet]);

                return $existing;
            }

            $sk = SiswaKelas::where('siswa_id', $siswaId)
                ->where('status', 'aktif')
                ->latest()
                ->first();

            return Absensi::create([
                'siswa_id' => $siswaId,
                'tanggal' => $tanggalStr,
                'siswa_kelas_id' => $sk?->id,
                'guru_id' => $guruId,
                'status_hadir' => $normalizedFallback,
                'keterangan' => $cleanKet,
                'approval_status' => 'approved',
            ]);
        });
    }

    /**
     * Memperbarui status kehadiran massal untuk daftar santri dalam satu transaksi atomik.
     *
     * @param array<int, int> $siswaIds
     * @param string $tanggal
     * @param string $status
     * @param int|null $guruId
     * @param array<int, string|null> $keteranganMap
     * @param bool $preserveSakitIzin
     * @param string|null $defaultKeterangan
     * @return array<int, string> Map [siswa_id => final_status]
     */
    public function recordMassStatus(
        array $siswaIds,
        string $tanggal,
        string $status,
        ?int $guruId = null,
        array $keteranganMap = [],
        bool $preserveSakitIzin = false,
        ?string $defaultKeterangan = null
    ): array {
        $siswaIds = array_values(array_unique(array_map('intval', $siswaIds)));
        if (empty($siswaIds)) {
            return [];
        }

        $tanggalStr = $this->parseSafeDate($tanggal);
        $finalStatus = $this->normalizeStatus($status);

        return DB::transaction(function () use (
            $siswaIds,
            $tanggalStr,
            $finalStatus,
            $guruId,
            $keteranganMap,
            $preserveSakitIzin,
            $defaultKeterangan
        ) {
            $existingMap = Absensi::whereIn('siswa_id', $siswaIds)
                ->where('tanggal', $tanggalStr)
                ->lockForUpdate()
                ->get()
                ->keyBy('siswa_id');

            foreach ($siswaIds as $sid) {
                if (RaporSiswa::isDateLockedByPublishedRapor($sid, $tanggalStr)) {
                    throw new DomainException(self::LOCKED_RAPOR_MESSAGE);
                }
            }

            $activeSk = SiswaKelas::whereIn('siswa_id', $siswaIds)
                ->where('status', 'aktif')
                ->orderByDesc('id')
                ->get()
                ->unique('siswa_id')
                ->keyBy('siswa_id');

            $now = now();
            $toInsert = [];
            $appliedStatuses = [];

            foreach ($siswaIds as $sid) {
                $existing = $existingMap->get($sid);
                if ($preserveSakitIzin && $existing && in_array($existing->status_hadir, ['sakit', 'izin'], true)) {
                    $appliedStatuses[$sid] = $existing->status_hadir;
                    continue;
                }

                $sk = $activeSk->get($sid);
                $rawKet = $keteranganMap[$sid] ?? $defaultKeterangan;
                $cleanKet = $rawKet !== null && trim((string) $rawKet) !== ''
                    ? mb_substr(trim((string) $rawKet), 0, 255)
                    : null;

                if ($existing) {
                    $updatePayload = [
                        'status_hadir' => $finalStatus,
                        'guru_id' => $guruId ?? $existing->guru_id,
                        'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                    ];
                    if (($existing->keterangan === null || $existing->keterangan === '') && $cleanKet !== null) {
                        $updatePayload['keterangan'] = $cleanKet;
                    }
                    $existing->update($updatePayload);
                } else {
                    $toInsert[] = [
                        'siswa_id' => $sid,
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $guruId,
                        'tanggal' => $tanggalStr,
                        'status_hadir' => $finalStatus,
                        'keterangan' => $cleanKet,
                        'approval_status' => 'approved',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $appliedStatuses[$sid] = $finalStatus;
            }

            if (!empty($toInsert)) {
                Absensi::insert($toInsert);
            }

            return $appliedStatuses;
        });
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
        $tanggalStr = $this->parseSafeDate($tanggal);

        return DB::transaction(function () use ($items, $tanggalStr) {
            $siswaIds = [];
            foreach ($items as $item) {
                if (!empty($item['siswa_id']) && !empty($item['status_hadir'])) {
                    $siswaIds[] = (int) $item['siswa_id'];
                }
            }
            $siswaIds = array_values(array_unique($siswaIds));
            if (empty($siswaIds)) {
                return 0;
            }

            $existingMap = Absensi::whereIn('siswa_id', $siswaIds)
                ->where('tanggal', $tanggalStr)
                ->lockForUpdate()
                ->get()
                ->keyBy('siswa_id');

            foreach ($siswaIds as $sid) {
                if (RaporSiswa::isDateLockedByPublishedRapor($sid, $tanggalStr)) {
                    throw new DomainException(self::LOCKED_RAPOR_MESSAGE);
                }
            }

            $activeSk = SiswaKelas::whereIn('siswa_id', $siswaIds)
                ->where('status', 'aktif')
                ->orderByDesc('id')
                ->get()
                ->unique('siswa_id')
                ->keyBy('siswa_id');

            $saved = 0;
            foreach ($items as $item) {
                if (empty($item['siswa_id']) || empty($item['status_hadir'])) {
                    continue;
                }

                $sid = (int) $item['siswa_id'];
                $status = $this->normalizeStatus((string) $item['status_hadir']);
                $ket = isset($item['keterangan']) && trim((string) $item['keterangan']) !== ''
                    ? mb_substr(trim((string) $item['keterangan']), 0, 255)
                    : null;
                $guruId = isset($item['guru_id']) ? (int) $item['guru_id'] : null;
                $sk = $activeSk->get($sid);
                $existing = $existingMap->get($sid);

                if ($existing) {
                    $existing->update([
                        'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                        'guru_id' => $guruId ?? $existing->guru_id,
                        'status_hadir' => $status,
                        'keterangan' => $ket,
                    ]);
                } else {
                    Absensi::create([
                        'siswa_id' => $sid,
                        'tanggal' => $tanggalStr,
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $guruId,
                        'status_hadir' => $status,
                        'keterangan' => $ket,
                        'approval_status' => 'approved',
                    ]);
                }
                $saved++;
            }

            return $saved;
        });
    }

    /**
     * Mengirim notifikasi presensi ke seluruh wali santri tanpa N+1 query dan menyegarkan cache header.
     */
    public function notifyParentsForSingleAttendance(
        Siswa $siswa,
        string $tanggal,
        string $status,
        ?string $keterangan = null
    ): void {
        $siswa->loadMissing('walis');
        if ($siswa->walis->isEmpty()) {
            return;
        }

        $tanggalStr = $this->parseSafeDate($tanggal);
        $tglFormatted = Carbon::parse($tanggalStr)->translatedFormat('d F Y');
        $finalStatus = $this->normalizeStatus($status);
        $statusLabel = match ($finalStatus) {
            'alpa' => 'Alpha (Tanpa Keterangan)',
            'sakit' => 'Sakit',
            'izin' => 'Izin',
            default => 'Hadir',
        };

        $now = now();
        $rows = [];
        $userIdsToFlush = [];

        foreach ($siswa->walis as $wali) {
            $rows[] = [
                'user_id' => $wali->user_id,
                'wali_murid_id' => $wali->id,
                'tipe' => 'absensi',
                'judul' => "Pemberitahuan Presensi: Ananda {$siswa->nama_lengkap}",
                'isi' => "Pada tanggal {$tglFormatted}, ananda tercatat {$statusLabel}."
                    . ($keterangan ? " Keterangan: {$keterangan}" : ''),
                'dibaca_pada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($wali->user_id) {
                $userIdsToFlush[(int) $wali->user_id] = true;
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Notifikasi::insert($chunk);
        }

        foreach (array_keys($userIdsToFlush) as $uid) {
            Notifikasi::flushUserHeaderCache($uid);
        }
    }
}
