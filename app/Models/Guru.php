<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Guru
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $nip
 * @property string $nama_lengkap
 * @property string $jenis_kelamin
 * @property string|null $tempat_lahir
 * @property \Illuminate\Support\Carbon|null $tanggal_lahir
 * @property string|null $email
 * @property string|null $no_telepon
 * @property string|null $no_hp
 * @property string|null $alamat
 * @property string|null $jabatan
 * @property string|null $foto
 * @property string $status
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $nama
 * @property-read string $foto_url
 * @property-read \App\Models\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Kelas> $kelasAmpuan
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PerkembanganSiswa> $perkembangans
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Notifikasi> $notifikasis
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Kegiatan> $kegiatans
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PenilaianSiswa> $penilaians
 */
class Guru extends Model
{
    use HasFactory;

    protected $table = 'gurus';

    protected $fillable = [
        'user_id',
        'nip',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'email',
        'no_telepon',
        'no_hp',
        'alamat',
        'jabatan',
        'tanggal_mulai_mengajar',
        'foto',
        'status',
        'alasan_nonaktif',
        'tanggal_nonaktif',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::saving(function (Guru $guru): void {
            if (!empty($guru->no_hp) && empty($guru->no_telepon)) {
                $guru->no_telepon = $guru->no_hp;
            } elseif (!empty($guru->no_telepon) && (empty($guru->no_hp) || $guru->isDirty('no_telepon'))) {
                if (!$guru->isDirty('no_hp')) {
                    $guru->no_hp = $guru->no_telepon;
                }
            }

            if ($guru->isDirty('status') && !$guru->isDirty('is_active')) {
                $guru->is_active = ($guru->status === 'aktif');
            } elseif ($guru->isDirty('is_active') && !$guru->isDirty('status')) {
                if (!$guru->is_active && ($guru->status === 'aktif' || empty($guru->status))) {
                    $guru->status = 'tidak_aktif';
                } elseif ($guru->is_active && $guru->status === 'tidak_aktif') {
                    $guru->status = 'aktif';
                }
            }
        });
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('sidebar_counts_v1'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('sidebar_counts_v1'));
    }

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_mulai_mengajar' => 'date',
            'tanggal_nonaktif' => 'date',
            'is_active' => 'boolean',
            'can_manage_teachers' => 'boolean',
        ];
    }

    public function setStatusAttribute(?string $value): void
    {
        $normalized = strtolower(trim((string) ($value ?? 'aktif')));
        if ($normalized === 'nonaktif') {
            $normalized = 'tidak_aktif';
        }
        $this->attributes['status'] = in_array($normalized, ['aktif', 'tidak_aktif', 'arsip'], true)
            ? $normalized
            : 'aktif';
    }

    public function isActive(): bool
    {
        return (bool) ($this->is_active ?? true) && in_array($this->status, ['aktif', null], true);
    }

    public function isArchived(): bool
    {
        return $this->status === 'arsip';
    }

    /**
     * Cek apakah guru saat ini masih menjadi wali kelas aktif di tahun ajaran aktif.
     */
    public function getActiveKelasAmpuan(?TahunAjaran $activeTa = null)
    {
        $activeTa = $activeTa ?? TahunAjaran::active();

        if ($this->relationLoaded('kelasAmpuan')) {
            return $this->kelasAmpuan
                ->where('status', 'aktif')
                ->when($activeTa, fn ($collection) => $collection->where('tahun_ajaran_id', $activeTa->id))
                ->values();
        }

        $query = $this->kelasAmpuan()->where('status', 'aktif');
        if ($activeTa) {
            $query->where('tahun_ajaran_id', $activeTa->id);
        }
        return $query->get();
    }

    /**
     * Validasi ketat keamanan penghapusan permanen data guru.
     * Mengembalikan array ['can_delete' => bool, 'reason' => string]
     */
    public function checkSafeDeletion(): array
    {
        if ($this->user && $this->user->isAdmin()) {
            return [
                'can_delete' => false,
                'reason' => 'Akun guru terhubung dengan hak akses Administrator utama sistem.',
            ];
        }

        if ($this->getActiveKelasAmpuan()->isNotEmpty()) {
            return [
                'can_delete' => false,
                'reason' => 'Guru masih aktif menjadi wali kelas. Harap tugaskan wali kelas pengganti terlebih dahulu.',
            ];
        }

        $kelasIds = $this->kelasAmpuan()->pluck('id')
            ->merge($this->riwayatMengajars()->whereNotNull('kelas_id')->pluck('kelas_id'))
            ->unique()
            ->filter()
            ->values();

        if ($kelasIds->isNotEmpty() && RaporSiswa::whereIn('kelas_id', $kelasIds)->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Guru memiliki keterkaitan riwayat rapor siswa pada kelas yang pernah diampu.',
            ];
        }

        if ($this->riwayatMengajars()->exists() || $this->kelasAmpuan()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Guru memiliki riwayat penugasan mengajar atau wali kelas. Gunakan fitur Nonaktifkan atau Arsipkan.',
            ];
        }

        if ($this->absensis()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Guru tercatat pada riwayat presensi/absensi santri.',
            ];
        }

        if ($this->penilaians()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Guru memiliki riwayat penilaian capaian santri. Data tidak boleh dihapus demi integritas dokumen akademik.',
            ];
        }

        if ($this->perkembangans()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Guru memiliki riwayat catatan observasi perkembangan santri.',
            ];
        }

        if ($this->kegiatans()->withTrashed()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Guru tercatat sebagai penanggung jawab kegiatan belajar mengajar.',
            ];
        }

        if ($this->user && $this->user->pengumumans()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Akun guru memiliki riwayat penerbitan surat pengumuman resmi sekolah.',
            ];
        }

        if ($this->user && $this->user->laporanAktivitas()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Akun guru memiliki riwayat pencetakan laporan administrasi sekolah.',
            ];
        }

        if ($this->user && $this->user->auditLogs()->exists()) {
            return [
                'can_delete' => false,
                'reason' => 'Akun guru tercatat dalam jejak audit aktivitas sistem sekolah.',
            ];
        }

        return [
            'can_delete' => true,
            'reason' => 'Guru tidak memiliki relasi historis penting dan aman untuk dihapus permanen.',
        ];
    }

    // Accessors for ERD compatibility
    public function getNamaAttribute()
    {
        return $this->nama_lengkap;
    }

    public function getNoHpAttribute()
    {
        return $this->attributes['no_hp'] ?? $this->no_telepon;
    }

    public function getFotoUrlAttribute(): string
    {
        if ($this->foto) {
            if (\Illuminate\Support\Str::startsWith($this->foto, ['http://', 'https://'])) {
                return $this->foto;
            }
            return asset('storage/' . ltrim($this->foto, '/'));
        }

        $encodedName = urlencode($this->nama_lengkap ?? $this->nama ?? 'Guru');
        return "https://ui-avatars.com/api/?name={$encodedName}&background=059669&color=ffffff&bold=true";
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kelasAmpuan()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class, 'guru_id');
    }

    public function riwayatMengajars()
    {
        return $this->hasMany(RiwayatMengajarGuru::class, 'guru_id');
    }

    public function invitations()
    {
        return $this->hasMany(GuruInvitation::class, 'guru_id');
    }

    public function latestInvitation()
    {
        return $this->hasOne(GuruInvitation::class, 'guru_id')->latestOfMany();
    }

    public function perkembangans()
    {
        return $this->hasMany(PerkembanganSiswa::class, 'guru_id');
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class, 'guru_id');
    }

    public function kegiatans()
    {
        return $this->hasMany(Kegiatan::class, 'guru_id');
    }

    public function penilaians()
    {
        return $this->hasMany(PenilaianSiswa::class, 'guru_id');
    }
}
