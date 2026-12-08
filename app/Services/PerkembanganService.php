<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Notifikasi;
use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PerkembanganService
{
    /**
     * Tentukan siswa_kelas_id yang selaras dengan tanggal observasi atau tahun ajaran aktif.
     */
    public function resolveSiswaKelasId(Siswa $siswa, string $tanggal): ?int
    {
        $matchingTa = TahunAjaran::whereNotNull('tanggal_mulai')
            ->whereNotNull('tanggal_selesai')
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 1 ELSE 0 END DESC")
            ->first();

        if ($matchingTa) {
            $byTa = SiswaKelas::where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $matchingTa->id)
                ->orderByDesc('id')
                ->value('id');

            if ($byTa) {
                return (int) $byTa;
            }
        }

        if ($siswa->kelas_id) {
            $byCurrentClass = SiswaKelas::where('siswa_id', $siswa->id)
                ->where('kelas_id', $siswa->kelas_id)
                ->where('status', 'aktif')
                ->orderByDesc('id')
                ->value('id');

            if ($byCurrentClass) {
                return (int) $byCurrentClass;
            }
        }

        $activeFallback = SiswaKelas::where('siswa_id', $siswa->id)
            ->where('status', 'aktif')
            ->orderByDesc('id')
            ->value('id');

        return $activeFallback ? (int) $activeFallback : null;
    }

    /**
     * Kirim notifikasi observasi ke wali murid terverifikasi tanpa membocorkan ke user_id aktor.
     */
    public function notifyVerifiedWalis(Siswa $siswa, string $aspek, ?string $observerName = null): void
    {
        $siswa->loadMissing('walis');

        if ($siswa->walis->isEmpty()) {
            return;
        }

        $labelPengamat = $observerName ? "Ustadz/ah {$observerName}" : 'Ustadz/ah';

        foreach ($siswa->walis as $wali) {
            Notifikasi::create([
                'user_id' => $wali->user_id,
                'wali_murid_id' => $wali->id,
                'judul' => "Observasi Perkembangan: {$siswa->nama_lengkap}",
                'isi' => "{$labelPengamat} telah mencatat hasil observasi perkembangan aspek {$aspek} untuk ananda {$siswa->nama_lengkap}.",
                'tipe' => 'perkembangan',
                'link_url' => route('wali.perkembangan', ['id' => $siswa->id]),
                'dibaca_pada' => null,
            ]);

            if (!empty($wali->user_id)) {
                Notifikasi::flushUserHeaderCache((int) $wali->user_id);
            }
        }
    }

    /**
     * Simpan catatan observasi baru secara terpusat.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordObservation(Siswa $siswa, array $data, ?User $actor = null, bool $notifyWali = true): PerkembanganSiswa
    {
        $actor = $actor ?? Auth::user();
        $siswa->loadMissing('kelasModel');
        PerkembanganSiswa::authorizeClassAccess($actor, $siswa);

        $tanggal = (string) ($data['tanggal'] ?? now()->toDateString());
        $statusBagikan = (string) ($data['status_bagikan'] ?? 'sudah_dibagikan');

        if ($actor && $actor->isAdmin()) {
            $guruId = !empty($data['guru_id'])
                ? (int) $data['guru_id']
                : ($actor->guru?->id ?? $siswa->kelasModel?->wali_kelas_id ?? Guru::where('is_active', true)->value('id'));
        } else {
            $guruId = $actor?->guru?->id ?? $siswa->kelasModel?->wali_kelas_id;
        }

        return DB::transaction(function () use ($siswa, $data, $actor, $tanggal, $statusBagikan, $guruId, $notifyWali) {
            $perkembangan = PerkembanganSiswa::create([
                'siswa_id' => $siswa->id,
                'siswa_kelas_id' => $this->resolveSiswaKelasId($siswa, $tanggal),
                'guru_id' => $guruId,
                'tanggal' => $tanggal,
                'aspek_perkembangan' => (string) $data['aspek_perkembangan'],
                'catatan' => (string) $data['catatan'],
                'rekomendasi' => !empty($data['rekomendasi']) ? (string) $data['rekomendasi'] : null,
                'status_bagikan' => $statusBagikan,
            ]);

            AuditLog::log(
                'create',
                'perkembangan_siswas',
                $perkembangan->id,
                "Mencatat observasi perkembangan aspek {$perkembangan->aspek_perkembangan} santri: {$siswa->nama_lengkap}"
            );

            if ($notifyWali && $statusBagikan === 'sudah_dibagikan') {
                $this->notifyVerifiedWalis($siswa, $perkembangan->aspek_perkembangan, $actor?->name);
            }

            return $perkembangan;
        });
    }

    /**
     * Perbarui catatan observasi yang sudah ada secara terpusat.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateObservation(PerkembanganSiswa $perkembangan, Siswa $targetSiswa, array $data, ?User $actor = null): PerkembanganSiswa
    {
        $actor = $actor ?? Auth::user();
        $perkembangan->loadMissing('siswa.kelasModel');
        PerkembanganSiswa::authorizeClassAccess($actor, $perkembangan->siswa);

        $targetSiswa->loadMissing('kelasModel');
        PerkembanganSiswa::authorizeClassAccess($actor, $targetSiswa);

        $tanggal = (string) ($data['tanggal'] ?? ($perkembangan->tanggal?->format('Y-m-d') ?? now()->toDateString()));
        $wasShared = ($perkembangan->status_bagikan ?? 'sudah_dibagikan') === 'sudah_dibagikan';
        $statusBagikan = (string) ($data['status_bagikan'] ?? $perkembangan->status_bagikan ?? 'sudah_dibagikan');

        $guruId = ($actor && $actor->isAdmin())
            ? (!empty($data['guru_id']) ? (int) $data['guru_id'] : $perkembangan->guru_id)
            : ($actor?->guru?->id ?? $perkembangan->guru_id);

        return DB::transaction(function () use ($perkembangan, $targetSiswa, $data, $actor, $tanggal, $wasShared, $statusBagikan, $guruId) {
            $perkembangan->update([
                'siswa_id' => $targetSiswa->id,
                'siswa_kelas_id' => $this->resolveSiswaKelasId($targetSiswa, $tanggal),
                'guru_id' => $guruId,
                'tanggal' => $tanggal,
                'aspek_perkembangan' => (string) $data['aspek_perkembangan'],
                'catatan' => (string) $data['catatan'],
                'rekomendasi' => !empty($data['rekomendasi']) ? (string) $data['rekomendasi'] : null,
                'status_bagikan' => $statusBagikan,
            ]);

            AuditLog::log(
                'update',
                'perkembangan_siswas',
                $perkembangan->id,
                "Memperbarui observasi perkembangan santri ID: {$targetSiswa->id}"
            );

            if (!$wasShared && $statusBagikan === 'sudah_dibagikan') {
                $this->notifyVerifiedWalis($targetSiswa, $perkembangan->aspek_perkembangan, $actor?->name);
            }

            return $perkembangan;
        });
    }
}
