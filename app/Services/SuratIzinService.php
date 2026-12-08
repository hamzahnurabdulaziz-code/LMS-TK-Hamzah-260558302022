<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class SuratIzinService
{
    public const LOCKED_RAPOR_MESSAGE = 'Tanggal tersebut sudah masuk dalam Rapor resmi yang diterbitkan. Hubungi wali kelas untuk koreksi resmi.';

    /**
     * Mencatat pengajuan surat izin/sakit dari Wali Murid dengan status persetujuan 'pending'
     * sekaligus merekam status_hadir ('izin'/'sakit') pada tabel absensis secara atomik.
     */
    public function submitLeave(
        Siswa $siswa,
        User $waliUser,
        ?int $waliMuridId,
        string $tanggal,
        string $statusHadir,
        string $catatanResmi,
        string $pesanKeGuru,
        string $balasanKeWali
    ): Absensi {
        $siswa->loadMissing('kelasModel.waliKelas');

        $status = strtolower(trim($statusHadir)) === 'sakit' ? 'sakit' : 'izin';
        $label = $status === 'sakit' ? 'Sakit' : 'Izin';
        $tanggalParsed = Carbon::parse($tanggal)
            ->timezone(config('app.timezone', 'Asia/Jakarta'))
            ->toDateString();
        $cleanCatatan = mb_substr(trim($catatanResmi), 0, 255);

        return DB::transaction(function () use (
            $siswa,
            $waliUser,
            $waliMuridId,
            $tanggalParsed,
            $status,
            $label,
            $cleanCatatan,
            $pesanKeGuru,
            $balasanKeWali
        ) {
            $existing = Absensi::where('siswa_id', $siswa->id)
                ->where('tanggal', $tanggalParsed)
                ->lockForUpdate()
                ->first();

            if (RaporSiswa::isDateLockedByPublishedRapor((int) $siswa->id, $tanggalParsed)) {
                throw new DomainException(self::LOCKED_RAPOR_MESSAGE);
            }

            $oldStatus = $existing?->status_hadir;
            $sk = SiswaKelas::where('siswa_id', $siswa->id)
                ->where('status', 'aktif')
                ->latest()
                ->first();

            $absensi = Absensi::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'tanggal' => $tanggalParsed,
                ],
                [
                    'siswa_kelas_id' => $sk?->id ?? $existing?->siswa_kelas_id,
                    'guru_id' => $siswa->kelasModel?->wali_kelas_id ?? $existing?->guru_id,
                    'status_hadir' => $status,
                    'keterangan' => $cleanCatatan,
                    'approval_status' => 'pending',
                    'approved_by' => null,
                    'approved_at' => null,
                    'catatan_persetujuan' => null,
                ]
            );

            AuditLog::log(
                $existing ? 'update_izin_wali' : 'create_izin_wali',
                'absensis',
                $absensi->id,
                "Wali {$waliUser->name} mengirim {$label} untuk {$siswa->nama_lengkap} tanggal {$tanggalParsed}"
                    . ($oldStatus ? " (status sebelumnya: {$oldStatus})" : ''),
                $waliUser->id
            );

            $namaKelas = $siswa->kelasModel?->nama_kelas ?? ($siswa->kelas ?? 'TKIT');
            $notifLink = route('absensi.index', [
                'tanggal' => $tanggalParsed,
                'kelas_id' => $siswa->kelas_id,
            ]);

            $now = now();
            $notifRows = [];
            $notifiedUserIds = [];
            $userIdsToFlush = [];

            if ($siswa->kelasModel && $siswa->kelasModel->waliKelas) {
                $waliKelas = $siswa->kelasModel->waliKelas;
                $notifRows[] = [
                    'user_id' => $waliKelas->user_id,
                    'guru_id' => $waliKelas->id,
                    'wali_murid_id' => null,
                    'judul' => "Surat {$label} Masuk: {$siswa->nama_lengkap} ({$namaKelas})",
                    'isi' => $pesanKeGuru,
                    'tipe' => 'izin_sakit',
                    'link_url' => $notifLink,
                    'dibaca_pada' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($waliKelas->user_id) {
                    $notifiedUserIds[] = (int) $waliKelas->user_id;
                    $userIdsToFlush[(int) $waliKelas->user_id] = true;
                }
            }

            $adminIds = User::where('role', 'admin')
                ->where('account_status', 'active')
                ->when(!empty($notifiedUserIds), fn ($q) => $q->whereNotIn('id', $notifiedUserIds))
                ->pluck('id');

            foreach ($adminIds as $adminId) {
                $notifRows[] = [
                    'user_id' => $adminId,
                    'guru_id' => null,
                    'wali_murid_id' => null,
                    'judul' => "Surat {$label} Santri: {$siswa->nama_lengkap} ({$namaKelas})",
                    'isi' => $pesanKeGuru,
                    'tipe' => 'izin_sakit',
                    'link_url' => $notifLink,
                    'dibaca_pada' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $userIdsToFlush[(int) $adminId] = true;
            }

            $notifRows[] = [
                'user_id' => $waliUser->id,
                'guru_id' => null,
                'wali_murid_id' => $waliMuridId,
                'judul' => "Surat {$label}: {$siswa->nama_lengkap} Telah Diterima Sekolah",
                'isi' => $balasanKeWali . " (Catatan Presensi: {$cleanCatatan} | Status: Menunggu Konfirmasi)",
                'tipe' => 'izin_sakit',
                'link_url' => route('wali.absensi'),
                'dibaca_pada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $userIdsToFlush[(int) $waliUser->id] = true;

            foreach (array_chunk($notifRows, 200) as $chunk) {
                Notifikasi::insert($chunk);
            }

            foreach (array_keys($userIdsToFlush) as $uid) {
                Notifikasi::flushUserHeaderCache($uid);
            }

            return $absensi;
        });
    }

    /**
     * Menyetujui pengajuan surat izin/sakit santri oleh Wali Kelas atau Admin.
     */
    public function approveLeave(int $absensiId, User $actor, ?string $catatan = null): Absensi
    {
        return $this->reviewLeave($absensiId, $actor, true, $catatan);
    }

    /**
     * Menolak pengajuan surat izin/sakit santri oleh Wali Kelas atau Admin.
     */
    public function rejectLeave(int $absensiId, User $actor, ?string $catatan = null): Absensi
    {
        return $this->reviewLeave($absensiId, $actor, false, $catatan);
    }

    /**
     * Eksekusi persetujuan atau penolakan surat izin/sakit secara atomik.
     */
    protected function reviewLeave(int $absensiId, User $actor, bool $approved, ?string $catatan = null): Absensi
    {
        $cleanCatatan = $catatan !== null && trim($catatan) !== ''
            ? mb_substr(trim($catatan), 0, 255)
            : null;

        return DB::transaction(function () use ($absensiId, $actor, $approved, $cleanCatatan) {
            $absensi = Absensi::with(['siswa.kelasModel', 'siswa.walis'])
                ->lockForUpdate()
                ->findOrFail($absensiId);

            $siswa = $absensi->siswa;
            if (!$siswa) {
                throw new DomainException('Data santri pada presensi tidak ditemukan.');
            }

            $this->authorizeActorForStudent($actor, $siswa);

            $tanggalStr = $absensi->tanggal instanceof Carbon
                ? $absensi->tanggal->toDateString()
                : Carbon::parse((string) $absensi->tanggal)->toDateString();

            if (RaporSiswa::isDateLockedByPublishedRapor((int) $siswa->id, $tanggalStr)) {
                throw new DomainException(AttendanceService::LOCKED_RAPOR_MESSAGE);
            }

            $currentStatus = strtolower((string) $absensi->status_hadir);
            $jenisLabel = $currentStatus === 'sakit' ? 'Sakit' : 'Izin';

            if ($approved) {
                $newStatusHadir = in_array($currentStatus, ['izin', 'sakit'], true) ? $currentStatus : 'izin';
                $approvalStatus = 'approved';
            } else {
                $newStatusHadir = $currentStatus === 'hadir' ? 'hadir' : 'alpa';
                $approvalStatus = 'rejected';
            }

            $absensi->update([
                'status_hadir' => $newStatusHadir,
                'approval_status' => $approvalStatus,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'catatan_persetujuan' => $cleanCatatan,
                'guru_id' => $actor->guru?->id ?? $absensi->guru_id,
            ]);

            $aksiAudit = $approved ? 'approve_izin_wali' : 'reject_izin_wali';
            $ketAudit = ($approved ? 'Menyetujui' : 'Menolak')
                . " surat {$jenisLabel} santri {$siswa->nama_lengkap} tanggal {$tanggalStr}"
                . ($cleanCatatan ? " (Catatan: {$cleanCatatan})" : '');

            AuditLog::log($aksiAudit, 'absensis', $absensi->id, $ketAudit, $actor->id);

            $this->notifyWalisAfterReview($siswa, $tanggalStr, $jenisLabel, $approved, $cleanCatatan);

            return $absensi->fresh(['siswa.kelasModel']);
        });
    }

    /**
     * Pastikan hanya Admin atau Wali Kelas yang mengampu kelas santri yang dapat memverifikasi izin.
     */
    protected function authorizeActorForStudent(User $actor, Siswa $siswa): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        $allowedKelasIds = Kelas::authorizedIdsFor($actor);
        $isWaliKelas = $actor->guru
            && (int) ($siswa->kelasModel?->wali_kelas_id ?? 0) === (int) $actor->guru->id;
        $inAllowedClass = $allowedKelasIds !== null
            && in_array((int) $siswa->kelas_id, $allowedKelasIds, true);

        if (!$isWaliKelas && !$inAllowedClass) {
            abort(403, 'Anda hanya berwenang memverifikasi surat izin santri pada kelas yang Anda ampu.');
        }
    }

    /**
     * Kirim notifikasi hasil konfirmasi surat izin/sakit ke akun Wali Murid yang terhubung.
     */
    protected function notifyWalisAfterReview(
        Siswa $siswa,
        string $tanggalStr,
        string $jenisLabel,
        bool $approved,
        ?string $catatan
    ): void {
        if ($siswa->walis->isEmpty()) {
            return;
        }

        $tglFormatted = Carbon::parse($tanggalStr)->translatedFormat('l, d F Y');
        $statusWord = $approved ? 'Disetujui' : 'Ditolak';
        $judul = "Konfirmasi Surat {$jenisLabel} {$statusWord}: {$siswa->nama_lengkap}";
        $isi = $approved
            ? "Alhamdulillah, surat {$jenisLabel} ananda {$siswa->nama_lengkap} pada {$tglFormatted} telah DISETUJUI oleh wali kelas."
            : "Pemberitahuan: Pengajuan surat {$jenisLabel} ananda {$siswa->nama_lengkap} pada {$tglFormatted} DITOLAK oleh sekolah.";

        if ($catatan) {
            $isi .= " Catatan guru: {$catatan}";
        }

        $now = now();
        $rows = [];
        $userIdsToFlush = [];
        $linkUrl = route('wali.absensi');

        foreach ($siswa->walis as $wali) {
            $rows[] = [
                'user_id' => $wali->user_id,
                'wali_murid_id' => $wali->id,
                'guru_id' => null,
                'judul' => $judul,
                'isi' => $isi,
                'tipe' => 'izin_sakit',
                'link_url' => $linkUrl,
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
