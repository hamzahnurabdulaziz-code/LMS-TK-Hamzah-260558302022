<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class SiswaService
{
    /**
     * Simpan unggahan foto santri ke disk publik dengan ekstensi yang terverifikasi.
     */
    public function storeUploadedPhoto($uploadedFile): string
    {
        $rawExt = strtolower((string) ($uploadedFile->guessExtension() ?: $uploadedFile->getClientOriginalExtension() ?: 'jpg'));
        $ext = match ($rawExt) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            default => 'jpg',
        };

        $filename = Str::random(32) . '.' . $ext;

        return $uploadedFile->storeAs('foto-profil/siswas', $filename, 'public');
    }

    /**
     * Hapus berkas foto lama santri secara aman setelah transaksi database berhasil commit.
     */
    public function deletePhotoAfterCommit(?string $path, ?int $excludeSiswaId = null): void
    {
        if (empty($path) || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        DB::afterCommit(static function () use ($path, $excludeSiswaId): void {
            $stillReferenced = Siswa::where(function ($q) use ($path) {
                $q->where('foto', $path)->orWhere('foto_profil', $path);
            })
                ->when($excludeSiswaId, static fn ($q) => $q->where('id', '!=', $excludeSiswaId))
                ->exists();

            if (!$stillReferenced && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        });
    }

    /**
     * Tautkan otomatis ke akun Wali Murid yang sudah terverifikasi email apabila email_wali cocok.
     */
    public function autoLinkVerifiedWaliByEmail(Siswa $siswa): void
    {
        if ($siswa->status !== 'aktif' || empty($siswa->email_wali)) {
            return;
        }

        $normalizedEmail = Str::lower(trim((string) $siswa->email_wali));
        if ($normalizedEmail === '') {
            return;
        }

        $verifiedWaliUser = User::with('wali')
            ->where('role', 'wali_murid')
            ->where('account_status', 'active')
            ->whereNotNull('email_verified_at')
            ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])
            ->first();

        if ($verifiedWaliUser && $verifiedWaliUser->wali) {
            app(ParentVerificationService::class)->autoActivateTrustedLinksForUser($verifiedWaliUser);
        }
    }

    /**
     * Buat data santri baru beserta riwayat penempatan kelas dan rollback cleanup foto.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSiswa(array $data, $uploadedFile = null, ?User $actor = null): Siswa
    {
        $actor = $actor ?? Auth::user();
        $fotoPath = null;
        if ($uploadedFile) {
            $fotoPath = $this->storeUploadedPhoto($uploadedFile);
            $data['foto'] = $fotoPath;
            $data['foto_profil'] = $fotoPath;
        }

        $targetKelasId = !empty($data['kelas_id']) ? (int) $data['kelas_id'] : null;
        $kls = $targetKelasId ? Kelas::findOrFail($targetKelasId) : null;

        if ($kls) {
            $data['kelas'] = $kls->nama_kelas;
            $data['tahun_ajaran'] = !empty($data['tahun_ajaran']) ? $data['tahun_ajaran'] : $kls->tahun_ajaran;
        } else {
            $data['kelas_id'] = null;
            $data['kelas'] = null;
        }

        try {
            return DB::transaction(function () use ($data, $kls, $actor) {
                $siswa = Siswa::create($data);

                if ($siswa->kelas_id) {
                    $taId = $kls?->tahun_ajaran_id ?? (TahunAjaran::active() ?? TahunAjaran::latest()->first())?->id;
                    SiswaKelas::firstOrCreate([
                        'siswa_id' => $siswa->id,
                        'kelas_id' => $siswa->kelas_id,
                        'tahun_ajaran_id' => $taId,
                    ], [
                        'status' => $siswa->status === 'aktif' ? 'aktif' : ($siswa->status === 'lulus' ? 'lulus' : 'pindah'),
                    ]);
                }

                $this->autoLinkVerifiedWaliByEmail($siswa);

                AuditLog::log(
                    'create',
                    'siswas',
                    $siswa->id,
                    "Tambah data santri baru: {$siswa->nama_lengkap} (NIS: {$siswa->nis})",
                    $actor?->id
                );

                return $siswa;
            });
        } catch (\Throwable $e) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            throw $e;
        }
    }

    /**
     * Perbarui data santri beserta riwayat penempatan kelas dan pembersihan foto lama setelah commit.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSiswa(Siswa $siswa, array $data, $uploadedFile = null, ?User $actor = null): Siswa
    {
        $actor = $actor ?? Auth::user();
        $oldFoto = $siswa->foto_profil ?: $siswa->foto;
        $newFotoPath = null;

        if ($uploadedFile) {
            $newFotoPath = $this->storeUploadedPhoto($uploadedFile);
            $data['foto'] = $newFotoPath;
            $data['foto_profil'] = $newFotoPath;
        }

        try {
            return DB::transaction(function () use ($siswa, $data, $oldFoto, $newFotoPath, $actor) {
                $defaultTaId = (TahunAjaran::active() ?? TahunAjaran::latest()->first())?->id;

                if (!empty($data['kelas_id'])) {
                    $kls = Kelas::findOrFail((int) $data['kelas_id']);
                    $data['kelas'] = $kls->nama_kelas;
                    $data['tahun_ajaran'] = $kls->tahun_ajaran ?: ($data['tahun_ajaran'] ?? $siswa->tahun_ajaran);
                    $taId = $kls->tahun_ajaran_id ?? $defaultTaId;

                    if ((int) $siswa->kelas_id !== (int) $kls->id) {
                        SiswaKelas::where('siswa_id', $siswa->id)
                            ->where('status', 'aktif')
                            ->when($taId, static fn ($q) => $q->where('tahun_ajaran_id', $taId))
                            ->where('kelas_id', '!=', $kls->id)
                            ->update(['status' => 'pindah']);
                    }

                    $skStatus = ($data['status'] ?? $siswa->status) === 'aktif'
                        ? 'aktif'
                        : (($data['status'] ?? $siswa->status) === 'lulus' ? 'lulus' : 'pindah');

                    SiswaKelas::updateOrCreate([
                        'siswa_id' => $siswa->id,
                        'kelas_id' => $kls->id,
                        'tahun_ajaran_id' => $taId,
                    ], [
                        'status' => $skStatus,
                    ]);
                } else {
                    $data['kelas_id'] = null;
                    $data['kelas'] = null;
                    SiswaKelas::where('siswa_id', $siswa->id)
                        ->where('status', 'aktif')
                        ->update(['status' => ($data['status'] ?? $siswa->status) === 'lulus' ? 'lulus' : 'pindah']);
                }

                if (($data['status'] ?? $siswa->status) !== 'aktif') {
                    SiswaKelas::where('siswa_id', $siswa->id)
                        ->where('status', 'aktif')
                        ->update(['status' => ($data['status'] ?? $siswa->status) === 'lulus' ? 'lulus' : 'pindah']);
                }

                $siswa->update($data);

                $this->autoLinkVerifiedWaliByEmail($siswa->fresh());

                if ($newFotoPath && $oldFoto && $oldFoto !== $newFotoPath) {
                    $this->deletePhotoAfterCommit($oldFoto, $siswa->id);
                }

                AuditLog::log(
                    'update',
                    'siswas',
                    $siswa->id,
                    "Perbarui data santri: {$siswa->nama_lengkap} (NIS: {$siswa->nis})",
                    $actor?->id
                );

                return $siswa;
            });
        } catch (\Throwable $e) {
            if ($newFotoPath && Storage::disk('public')->exists($newFotoPath)) {
                Storage::disk('public')->delete($newFotoPath);
            }
            throw $e;
        }
    }

    /**
     * Hapus data santri secara aman jika belum memiliki rekam akademik.
     */
    public function deleteSiswa(Siswa $siswa, ?User $actor = null): void
    {
        $actor = $actor ?? Auth::user();
        $safety = $siswa->checkSafeDeletion();
        if (!$safety['can_delete']) {
            throw new RuntimeException((string) $safety['reason']);
        }

        $id = $siswa->id;
        $nama = $siswa->nama_lengkap;
        $nis = $siswa->nis;
        $fotoPath = $siswa->foto_profil ?: $siswa->foto;

        DB::transaction(function () use ($siswa, $id, $nama, $nis, $fotoPath, $actor) {
            $siswa->siswaKelas()->delete();
            $siswa->allWaliLinks()->detach();
            $siswa->delete();

            AuditLog::log('delete', 'siswas', $id, "Menghapus data santri: {$nama} (NIS: {$nis})", $actor?->id);
            $this->deletePhotoAfterCommit($fotoPath, $id);
        });
    }

    /**
     * Promosi / kenaikan kelas massal atau kelulusan santri secara atomik tanpa merusak riwayat & rapor lama.
     *
     * @param  array<int, int|string>  $siswaIds
     * @return array{processed: int, skipped: int, mode: string, target_label: string}
     */
    public function promoteStudents(
        array $siswaIds,
        string $mode,
        ?Kelas $targetKelas = null,
        ?TahunAjaran $sourceTa = null,
        ?TahunAjaran $targetTa = null,
        ?User $actor = null
    ): array {
        $actor = $actor ?? Auth::user();
        if (!in_array($mode, ['naik_kelas', 'lulus'], true)) {
            throw new InvalidArgumentException('Mode promosi harus berupa naik_kelas atau lulus.');
        }

        if ($mode === 'naik_kelas') {
            if (!$targetKelas || $targetKelas->status !== 'aktif') {
                throw new InvalidArgumentException('Kelas tujuan kenaikan kelas wajib dipilih dan berstatus aktif.');
            }
            $targetTa = $targetTa ?? ($targetKelas->tahun_ajaran_id ? TahunAjaran::find($targetKelas->tahun_ajaran_id) : TahunAjaran::active());
            if (!$targetTa) {
                throw new InvalidArgumentException('Tahun ajaran tujuan tidak ditemukan.');
            }
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $siswaIds), static fn (int $v): bool => $v > 0)));
        sort($ids);
        if (empty($ids)) {
            throw new InvalidArgumentException('Pilih minimal satu santri untuk diproses.');
        }

        $processed = 0;
        $skipped = 0;

        DB::transaction(function () use ($ids, $mode, $targetKelas, $sourceTa, $targetTa, $actor, &$processed, &$skipped) {
            foreach ($ids as $sid) {
                $siswa = Siswa::lockForUpdate()->find($sid);
                if (!$siswa) {
                    $skipped++;
                    continue;
                }

                if ($mode === 'lulus') {
                    if ($siswa->status === 'lulus') {
                        $skipped++;
                        continue;
                    }

                    SiswaKelas::where('siswa_id', $siswa->id)
                        ->where('status', 'aktif')
                        ->when($sourceTa, static fn ($q) => $q->where('tahun_ajaran_id', $sourceTa->id))
                        ->update(['status' => 'lulus']);

                    $siswa->update([
                        'status' => 'lulus',
                    ]);
                    $processed++;
                    continue;
                }

                // Mode: naik_kelas
                $alreadyInTarget = SiswaKelas::where('siswa_id', $siswa->id)
                    ->where('kelas_id', $targetKelas->id)
                    ->where('tahun_ajaran_id', $targetTa->id)
                    ->where('status', 'aktif')
                    ->exists()
                    && (int) $siswa->kelas_id === (int) $targetKelas->id;

                if ($alreadyInTarget) {
                    $skipped++;
                    continue;
                }

                // Tutup riwayat kelas aktif sebelumnya sebagai 'selesai' (beda TA) atau 'pindah' (TA sama) tanpa menghapus baris historis
                $previousActiveQuery = SiswaKelas::where('siswa_id', $siswa->id)->where('status', 'aktif');
                if ($sourceTa && (int) $sourceTa->id !== (int) $targetTa->id) {
                    (clone $previousActiveQuery)
                        ->where('tahun_ajaran_id', $sourceTa->id)
                        ->update(['status' => 'selesai']);
                }

                SiswaKelas::where('siswa_id', $siswa->id)
                    ->where('status', 'aktif')
                    ->where(function ($q) use ($targetKelas, $targetTa) {
                        $q->where('kelas_id', '!=', $targetKelas->id)
                            ->orWhere('tahun_ajaran_id', '!=', $targetTa->id);
                    })
                    ->update(['status' => ($sourceTa && (int) $sourceTa->id !== (int) $targetTa->id) ? 'selesai' : 'pindah']);

                SiswaKelas::updateOrCreate([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $targetKelas->id,
                    'tahun_ajaran_id' => $targetTa->id,
                ], [
                    'status' => 'aktif',
                ]);

                $siswa->update([
                    'kelas_id' => $targetKelas->id,
                    'kelas' => $targetKelas->nama_kelas,
                    'tahun_ajaran' => $targetTa->nama ?: $targetKelas->tahun_ajaran,
                    'status' => 'aktif',
                ]);

                $processed++;
            }

            $label = $mode === 'lulus'
                ? 'Kelulusan Santri'
                : "Kenaikan Kelas ke {$targetKelas->nama_kelas} ({$targetTa->nama})";

            AuditLog::log(
                'promosi_siswa',
                'siswas',
                null,
                "Promosi massal ({$label}): {$processed} diproses, {$skipped} dilewati",
                $actor?->id
            );
        });

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'mode' => $mode,
            'target_label' => $mode === 'lulus'
                ? 'Lulus TKIT Al-Kautsar'
                : "{$targetKelas->nama_kelas} ({$targetTa->nama})",
        ];
    }
}
