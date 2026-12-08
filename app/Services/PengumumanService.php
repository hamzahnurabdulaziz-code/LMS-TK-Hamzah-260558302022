<?php

namespace App\Services;

use App\Models\Pengumuman;
use App\Models\Kelas;
use App\Models\Wali;
use App\Models\Siswa;
use App\Models\Notifikasi;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;

class PengumumanService
{
    /**
     * Hapus berkas lampiran lama setelah transaksi database berhasil commit.
     */
    public function deleteAttachmentAfterCommit(?string $path, ?int $excludePengumumanId = null): void
    {
        if (empty($path) || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        DB::afterCommit(static function () use ($path, $excludePengumumanId): void {
            $stillReferenced = Pengumuman::where('lampiran', $path)
                ->when($excludePengumumanId, static fn ($q) => $q->where('id', '!=', $excludePengumumanId))
                ->exists();

            if (!$stillReferenced && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        });
    }
    /**
     * Dapatkan daftar kelas yang berhak dikelola oleh pengguna saat ini.
     */
    public function getAuthorizedClasses(?User $user = null, ?int $tahunAjaranId = null)
    {
        $user = $user ?? Auth::user();

        if (!$user) {
            return collect();
        }

        if ($user->isAdmin()) {
            $query = Kelas::orderBy('nama_kelas');
            if ($tahunAjaranId) {
                $query->where('tahun_ajaran_id', $tahunAjaranId);
            }
            return $query->get();
        }

        if ($user->isGuru() && $user->guru) {
            $query = $user->guru->kelasAmpuan()->orderBy('nama_kelas');
            if ($tahunAjaranId) {
                $query->where('kelas.tahun_ajaran_id', $tahunAjaranId);
            }
            return $query->get();
        }

        return collect();
    }

    /**
     * Dapatkan seluruh kelas aktif berdasarkan tahun ajaran.
     * Digunakan untuk target "Semua Kelas".
     */
    public function getAllActiveClasses(?int $tahunAjaranId = null)
    {
        $tahunAjaranId = $tahunAjaranId ?? optional(TahunAjaran::active())->id;

        if (!$tahunAjaranId) {
            return collect();
        }

        return Kelas::where('tahun_ajaran_id', $tahunAjaranId)
                     ->orderBy('nama_kelas')
                     ->get();
    }

    /**
     * Periksa apakah pengguna berhak mengirim pengumuman ke kelas tertentu.
     */
    public function canTargetClass(int $kelasId, ?User $user = null): bool
    {
        $user = $user ?? Auth::user();

        if (!$user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru() && $user->guru) {
            return $user->guru->kelasAmpuan()->where('kelas.id', $kelasId)->exists();
        }

        return false;
    }

    /**
     * Filter query pengumuman berdasarkan hak akses pengguna.
     */
    public function filterForUser(Builder $query, ?User $user = null): Builder
    {
        $user = $user ?? Auth::user();

        if (!$user) {
            // Guest only sees published public announcements
            return $query->where('status', 'published')
                         ->where('is_active', true)
                         ->where(function ($q) {
                             $q->where('target', 'Semua')
                               ->orWhereNull('target');
                         })
                         ->whereNull('kelas_id')
                         ->whereDoesntHave('kelasTargets');
        }

        if ($user->isAdmin()) {
            // Admin sees all announcements
            return $query;
        }

        if ($user->isGuru()) {
            // Guru sees: all published public/guru announcements + their own drafts/announcements
            return $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere(function ($pub) {
                      $pub->where('status', 'published')
                          ->where('is_active', true);
                  });
            });
        }

        if ($user->isWaliMurid()) {
            // Wali murid only sees published & active announcements meant for them
            $wali = $user->wali;
            if (!$wali) {
                return $query->whereRaw('1 = 0');
            }

            // Get all class IDs of active children of this wali
            $childClassIds = $wali->siswas()
                                  ->where('siswas.status', 'aktif')
                                  ->pluck('siswas.kelas_id')
                                  ->filter()
                                  ->unique()
                                  ->toArray();

            return $query->where('status', 'published')
                         ->where('is_active', true)
                         ->where(function ($q) use ($childClassIds) {
                             // Public to all or all wali murid
                             $q->where(function ($all) {
                                 $all->whereIn('target', ['Semua', 'Wali Murid'])
                                     ->whereNull('kelas_id')
                                     ->whereDoesntHave('kelasTargets');
                             });

                             // "Semua Kelas" — wali sees if any child is in a class
                             // belonging to the same tahun_ajaran
                             $q->orWhere(function ($semuaKelas) use ($childClassIds) {
                                 $semuaKelas->where('target', 'Semua Kelas');
                                if (!empty($childClassIds)) {
                                    // Wali sees "Semua Kelas" announcement if child's class
                                    // is in the same tahun_ajaran as the announcement
                                    $semuaKelas->where(function ($ta) use ($childClassIds) {
                                        $childTahunAjaranIds = Kelas::whereIn('id', $childClassIds)
                                            ->pluck('tahun_ajaran_id')
                                            ->filter()
                                            ->unique()
                                            ->toArray();
                                        if (!empty($childTahunAjaranIds)) {
                                            $ta->whereIn('tahun_ajaran_id', $childTahunAjaranIds);
                                        } else {
                                            $ta->whereRaw('1 = 0');
                                        }
                                    });
                                } else {
                                    $semuaKelas->whereRaw('1 = 0');
                                }
                             });

                             // Specific to child's class
                            if (!empty($childClassIds)) {
                                $q->orWhereIn('kelas_id', $childClassIds)
                                  ->orWhereHas('kelasTargets', function ($kt) use ($childClassIds) {
                                      $kt->whereIn('kelas.id', $childClassIds);
                                  });
                            }
                         });
        }

        return $query;
    }

    /**
     * Cek apakah Wali Murid berhak membaca pengumuman tertentu.
     */
    public function canWaliView(Pengumuman $pengumuman, ?User $user = null): bool
    {
        $user = $user ?? Auth::user();

        if (!$user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru()) {
            return $pengumuman->isPublished() || (int) $pengumuman->user_id === (int) $user->id;
        }

        if (!$user->isWaliMurid() || !$pengumuman->isPublished()) {
            return false;
        }

        $target = strtolower(trim($pengumuman->target ?? 'semua'));
        $hasSpecificClass = !empty($pengumuman->kelas_id) || $pengumuman->kelasTargets()->exists();

        // If general announcement without class restriction
        if (!$hasSpecificClass && in_array($target, ['semua', 'wali murid'])) {
            return true;
        }

        // Must check if wali's active children belong to targeted class
        $wali = $user->wali;
        if (!$wali) {
            return false;
        }

        $childClassIds = $wali->siswas()
                              ->where('siswas.status', 'aktif')
                              ->pluck('siswas.kelas_id')
                              ->filter()
                              ->unique()
                              ->toArray();

        if (empty($childClassIds)) {
            return false;
        }

        // "Semua Kelas" — wali can see if child's class is in the same tahun_ajaran
        if ($target === 'semua kelas') {
            $announcementTahunAjaranId = $pengumuman->tahun_ajaran_id;
            if ($announcementTahunAjaranId) {
                $childTahunAjaranIds = Kelas::whereIn('id', $childClassIds)
                    ->pluck('tahun_ajaran_id')
                    ->filter()
                    ->unique()
                    ->toArray();
                return in_array($announcementTahunAjaranId, $childTahunAjaranIds);
            }
            // If no tahun_ajaran_id set, treat as visible to all wali
            return true;
        }

        if ($pengumuman->kelas_id && in_array($pengumuman->kelas_id, $childClassIds)) {
            return true;
        }

        if ($pengumuman->kelasTargets()->whereIn('kelas.id', $childClassIds)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Publikasikan pengumuman dan kirimkan notifikasi ke Wali Murid yang dituju.
     */
    public function publishAndNotify(Pengumuman $pengumuman): void
    {
        DB::transaction(function () use ($pengumuman) {
            $pengumuman->update([
                'status' => 'published',
                'is_active' => true,
                'tanggal_publish' => $pengumuman->tanggal_publish
                    ? $pengumuman->tanggal_publish->toDateString()
                    : now()->toDateString(),
            ]);

            AuditLog::log('update', 'pengumumans', $pengumuman->id, "Mempublikasikan pengumuman: {$pengumuman->judul}");

            // Identifikasi sasaran wali murid terverifikasi
            $target = $pengumuman->target ?? 'Semua';
            $hasSpecificClass = !empty($pengumuman->kelas_id) || $pengumuman->kelasTargets()->exists();

            if ($target === 'Semua Kelas') {
                // Ambil semua kelas dari tahun ajaran yang dipilih
                $tahunAjaranId = $pengumuman->tahun_ajaran_id
                    ?? optional(TahunAjaran::active())->id;

                if ($tahunAjaranId) {
                    $classIds = Kelas::where('tahun_ajaran_id', $tahunAjaranId)
                        ->pluck('id');
                } else {
                    $classIds = collect();
                }

                $siswaIds = Siswa::whereIn('kelas_id', $classIds)
                                 ->where('status', 'aktif')
                                 ->pluck('id');

                $waliIds = DB::table('siswa_wali_murid')
                             ->whereIn('siswa_id', $siswaIds)
                             ->where('status', 'terverifikasi')
                             ->pluck('wali_murid_id')
                             ->unique();

                $waliQuery = Wali::whereIn('id', $waliIds);
            } elseif (!$hasSpecificClass && in_array($target, ['Semua', 'Wali Murid'])) {
                // Hanya wali murid yang terverifikasi atau memiliki relasi santri terverifikasi
                $waliQuery = Wali::query()->where(function ($q) {
                    $q->where('verification_status', 'terverifikasi')
                      ->orWhereHas('siswas');
                });
            } else {
                // Kumpulkan semua class IDs
                $classIds = collect([$pengumuman->kelas_id])
                    ->merge($pengumuman->kelasTargets()->pluck('kelas.id'))
                    ->filter()
                    ->unique();

                $siswaIds = Siswa::whereIn('kelas_id', $classIds)
                                 ->where('status', 'aktif')
                                 ->pluck('id');

                $waliIds = DB::table('siswa_wali_murid')
                             ->whereIn('siswa_id', $siswaIds)
                             ->where('status', 'terverifikasi')
                             ->pluck('wali_murid_id')
                             ->unique();

                $waliQuery = Wali::whereIn('id', $waliIds);
            }

            // Kirim notifikasi massal secara idempoten (chunkById + insertOrIgnore, bebas 2N query)
            $now = now();
            $judulNotif = 'Pengumuman Baru: ' . $pengumuman->judul;
            $isiNotif = Str::limit(strip_tags($pengumuman->isi), 140);
            $linkNotif = route('pengumuman.show', $pengumuman);
            $notifiedUserIds = [];

            $waliQuery->select(['id', 'user_id'])->chunkById(200, function ($walisChunk) use (
                $pengumuman,
                $judulNotif,
                $isiNotif,
                $linkNotif,
                $now,
                &$notifiedUserIds
            ) {
                $existingWaliIds = Notifikasi::where('pengumuman_id', $pengumuman->id)
                    ->whereIn('wali_murid_id', $walisChunk->pluck('id'))
                    ->pluck('wali_murid_id')
                    ->all();

                $existingLookup = array_flip($existingWaliIds);
                $rows = [];

                foreach ($walisChunk as $wali) {
                    if (isset($existingLookup[$wali->id])) {
                        continue;
                    }
                    $rows[] = [
                        'wali_murid_id' => $wali->id,
                        'pengumuman_id' => $pengumuman->id,
                        'user_id' => $wali->user_id,
                        'judul' => $judulNotif,
                        'isi' => $isiNotif,
                        'link_url' => $linkNotif,
                        'tipe' => 'pengumuman',
                        'dibaca_pada' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if (!empty($wali->user_id)) {
                        $notifiedUserIds[(int) $wali->user_id] = true;
                    }
                }

                if (!empty($rows)) {
                    Notifikasi::insertOrIgnore($rows);
                }
            });

            foreach (array_keys($notifiedUserIds) as $uid) {
                Notifikasi::flushUserHeaderCache((int) $uid);
            }
        });
    }

    /**
     * Tandai notifikasi pengumuman sebagai sudah dibaca untuk wali murid.
     */
    public function markAsReadForWali(Pengumuman $pengumuman, ?User $user = null): void
    {
        $user = $user ?? Auth::user();

        if ($user && $user->isWaliMurid() && $user->wali) {
            $updated = Notifikasi::where('pengumuman_id', $pengumuman->id)
                      ->where('wali_murid_id', $user->wali->id)
                      ->whereNull('dibaca_pada')
                      ->update(['dibaca_pada' => now()]);

            if ($updated > 0) {
                Notifikasi::flushUserHeaderCache($user->id);
            }
        }
    }
}
