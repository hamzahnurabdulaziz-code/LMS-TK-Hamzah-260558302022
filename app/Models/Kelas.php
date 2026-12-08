<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_kelas
 * @property string|null $tahun_ajaran
 * @property int|null $tahun_ajaran_id
 * @property int|null $wali_kelas_id
 * @property string|null $deskripsi
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Kelas extends Model
{
    use HasFactory;

    protected $table = 'kelas';

    public const DEFAULT_LEVELS = ['KB', 'TK-A', 'TK-B', 'Umum'];

    protected $fillable = [
        'nama_kelas',
        'tingkat',
        'kapasitas',
        'status',
        'tahun_ajaran',
        'tahun_ajaran_id',
        'wali_kelas_id',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Kelas $kelas): void {
            $waliChanged = $kelas->wasRecentlyCreated
                ? !empty($kelas->wali_kelas_id)
                : $kelas->wasChanged('wali_kelas_id');

            if (!$waliChanged) {
                return;
            }

            $oldWaliId = $kelas->getOriginal('wali_kelas_id');
            $oldTaId = $kelas->getOriginal('tahun_ajaran_id') ?? $kelas->tahun_ajaran_id;
            if ($oldWaliId && (int) $oldWaliId !== (int) $kelas->wali_kelas_id) {
                $query = RiwayatMengajarGuru::where('guru_id', $oldWaliId)
                    ->where('kelas_id', $kelas->id)
                    ->where('status', 'aktif');
                if ($oldTaId) {
                    $query->where('tahun_ajaran_id', $oldTaId);
                }
                $query->update([
                    'status' => 'selesai',
                    'tanggal_selesai' => now()->toDateString(),
                    'catatan' => 'Pergantian penugasan wali kelas pada rombel ' . $kelas->nama_kelas,
                ]);
            }

            if (!empty($kelas->wali_kelas_id)) {
                $taId = $kelas->tahun_ajaran_id ?? TahunAjaran::active()?->id;
                $taNama = $kelas->tahun_ajaran
                    ?: ($taId ? TahunAjaran::whereKey($taId)->value('nama') : null)
                    ?: '2026/2027';

                RiwayatMengajarGuru::firstOrCreate(
                    [
                        'guru_id' => (int) $kelas->wali_kelas_id,
                        'kelas_id' => $kelas->id,
                        'tahun_ajaran_id' => $taId,
                        'status' => 'aktif',
                    ],
                    [
                        'nama_kelas' => $kelas->nama_kelas,
                        'tahun_ajaran' => $taNama,
                        'jabatan' => 'Wali Kelas',
                        'tanggal_mulai' => now()->toDateString(),
                        'tanggal_selesai' => null,
                        'catatan' => "Penugasan wali kelas {$kelas->nama_kelas} T.A. {$taNama}",
                    ]
                );
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'aktif');
    }

    public function isActive(): bool
    {
        return ($this->status ?? 'aktif') === 'aktif';
    }

    public function waliKelas()
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    public function siswas()
    {
        return $this->hasMany(Siswa::class, 'kelas_id');
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function kegiatans()
    {
        return $this->hasMany(Kegiatan::class, 'kelas_id');
    }

    public function raporSiswas()
    {
        return $this->hasMany(RaporSiswa::class, 'kelas_id');
    }

    public function siswaKelas()
    {
        return $this->hasMany(SiswaKelas::class, 'kelas_id');
    }

    public function pengumumans()
    {
        return $this->belongsToMany(Pengumuman::class, 'pengumuman_kelas', 'kelas_id', 'pengumuman_id');
    }

    /**
     * Verifikasi keamanan penghapusan kelas/rombel.
     * Kelas tidak boleh dihapus jika memiliki relasi ke data santri, kegiatan, penilaian, rapor, atau pengumuman.
     */
    public function checkSafeDeletion(): array
    {
        $reasons = [];

        $siswaCount = $this->siswas()->count() + $this->siswaKelas()->count();
        if ($siswaCount > 0) {
            $reasons[] = "Terdapat {$siswaCount} santri terdaftar / riwayat penempatan santri di kelas ini.";
        }

        $kegiatanCount = $this->kegiatans()->withTrashed()->count();
        if ($kegiatanCount > 0) {
            $reasons[] = "Terdapat {$kegiatanCount} kegiatan / jadwal penilaian pembelajaran di kelas ini.";
        }

        $raporCount = $this->raporSiswas()->count();
        if ($raporCount > 0) {
            $reasons[] = "Terdapat {$raporCount} arsip rapor santri di kelas ini.";
        }

        $pengumumanCount = \Illuminate\Support\Facades\DB::table('pengumuman_kelas')->where('kelas_id', $this->id)->count();
        if ($pengumumanCount > 0) {
            $reasons[] = "Terdapat {$pengumumanCount} pengumuman sekolah yang menargetkan kelas ini.";
        }

        return [
            'can_delete' => empty($reasons),
            'reasons' => $reasons,
        ];
    }

    /**
     * Daftar tingkat kelas kanonik yang diizinkan (menggabungkan konfigurasi sekolah & tingkat dinamis yang sudah ada).
     *
     * @return array<int, string>
     */
    public static function allowedLevels(bool $includeExistingDynamic = true): array
    {
        $configured = config('school.class_levels', self::DEFAULT_LEVELS);
        $levels = is_array($configured) && !empty($configured) ? $configured : self::DEFAULT_LEVELS;

        if ($includeExistingDynamic) {
            try {
                $existing = static::query()
                    ->whereNotNull('tingkat')
                    ->where('tingkat', '!=', '')
                    ->distinct()
                    ->pluck('tingkat')
                    ->all();
                $levels = array_values(array_unique(array_merge($levels, $existing)));
            } catch (\Throwable) {
                // Ignore if table does not exist during early migration
            }
        }

        return $levels;
    }

    /**
     * Kembalikan daftar kelas_id yang diampu user jika non-admin Guru, atau null untuk Admin aktif (akses penuh).
     *
     * @return array<int, int>|null
     */
    public static function authorizedIdsFor(?User $user): ?array
    {
        if (!$user || !$user->isAccountActive()) {
            return [];
        }

        if ($user->isAdmin()) {
            return null;
        }

        if (!$user->isGuru() || !$user->guru || !$user->guru->isActive()) {
            return [];
        }

        return $user->guru->kelasAmpuan()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
