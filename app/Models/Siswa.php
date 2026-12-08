<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Siswa
 *
 * @property int $id
 * @property int|null $kelas_id
 * @property string $nis
 * @property string|null $nisn
 * @property string|null $nik
 * @property string $nama_lengkap
 * @property string $jenis_kelamin
 * @property string|null $tempat_lahir
 * @property \Illuminate\Support\Carbon|null $tanggal_lahir
 * @property string|null $agama
 * @property string|null $alamat
 * @property string|null $nama_ayah
 * @property string|null $nama_ibu
 * @property string|null $nama_wali
 * @property string|null $nama_orang_tua
 * @property string|null $no_telepon_orang_tua
 * @property string|null $no_hp_orang_tua
 * @property string|null $email_wali
 * @property string|null $kelas
 * @property string|null $tahun_ajaran
 * @property \Illuminate\Support\Carbon|null $tanggal_masuk
 * @property string|null $foto
 * @property string|null $foto_profil
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $nama
 * @property-read \Illuminate\Support\Carbon|null $tgl_lahir
 * @property-read string $foto_url
 * @property-read int $hadir_count
 * @property-read int $izin_count
 * @property-read int $sakit_count
 * @property-read int $alpa_count
 * @property-read int $total_presensi
 * @property-read float $persentase_kehadiran
 * @property-read string $predikat_sikap
 * @property-read \App\Models\Kelas|null $kelasModel
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SiswaKelas> $siswaKelas
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Kelas> $kelasHistory
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Wali> $walis
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PerkembanganSiswa> $perkembangans
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Absensi> $absensis
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PenilaianSiswa> $penilaians
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RaporSiswa> $raporSiswas
 */
class Siswa extends Model
{
    use HasFactory;

    protected $table = 'siswas';

    protected $fillable = [
        'kelas_id',
        'nis',
        'nisn',
        'nik',
        'nama_lengkap',
        'nama_panggilan',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'alamat',
        'nama_ayah',
        'nama_ibu',
        'nama_wali',
        'nama_orang_tua',
        'no_telepon_orang_tua',
        'no_hp_orang_tua',
        'email_wali',
        'kelas',
        'tahun_ajaran',
        'tanggal_masuk',
        'foto',
        'foto_profil',
        'status',
    ];

    protected static function booted(): void
    {
        static::saving(function (Siswa $siswa): void {
            if ($siswa->isDirty('foto_profil') && !$siswa->isDirty('foto')) {
                $siswa->foto = $siswa->foto_profil;
            } elseif ($siswa->isDirty('foto') && !$siswa->isDirty('foto_profil')) {
                $siswa->foto_profil = $siswa->foto;
            } elseif (empty($siswa->foto_profil) && !empty($siswa->foto)) {
                $siswa->foto_profil = $siswa->foto;
            } elseif (empty($siswa->foto) && !empty($siswa->foto_profil)) {
                $siswa->foto = $siswa->foto_profil;
            }

            if ($siswa->isDirty('no_hp_orang_tua') && !$siswa->isDirty('no_telepon_orang_tua')) {
                $siswa->no_telepon_orang_tua = $siswa->no_hp_orang_tua;
            } elseif ($siswa->isDirty('no_telepon_orang_tua') && !$siswa->isDirty('no_hp_orang_tua')) {
                $siswa->no_hp_orang_tua = $siswa->no_telepon_orang_tua;
            } elseif (empty($siswa->no_hp_orang_tua) && !empty($siswa->no_telepon_orang_tua)) {
                $siswa->no_hp_orang_tua = $siswa->no_telepon_orang_tua;
            } elseif (empty($siswa->no_telepon_orang_tua) && !empty($siswa->no_hp_orang_tua)) {
                $siswa->no_telepon_orang_tua = $siswa->no_hp_orang_tua;
            }

            if (empty($siswa->nama_orang_tua)) {
                $siswa->nama_orang_tua = $siswa->nama_ayah ?: ($siswa->nama_ibu ?: $siswa->nama_wali);
            }

            if ($siswa->isDirty('nama_orang_tua') && !$siswa->isDirty('nama_wali') && empty($siswa->nama_wali)) {
                $siswa->nama_wali = $siswa->nama_orang_tua;
            }

            if ($siswa->isDirty('kelas_id') && !$siswa->isDirty('kelas')) {
                $siswa->kelas = $siswa->kelas_id
                    ? Kelas::where('id', $siswa->kelas_id)->value('nama_kelas')
                    : null;
            }
        });
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('sidebar_counts_v1'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('sidebar_counts_v1'));
    }

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
        ];
    }

    // Mutator untuk kompatibilitas mode ketat MySQL (L/P vs Laki-laki/Perempuan)
    public function setJenisKelaminAttribute(?string $value): void
    {
        if ($value !== null) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['l', 'laki-laki', 'laki', 'male', 'ikhwan'], true)) {
                $value = 'L';
            } elseif (in_array($normalized, ['p', 'perempuan', 'wanita', 'female', 'akhwat'], true)) {
                $value = 'P';
            }
        }

        $this->attributes['jenis_kelamin'] = $value;
    }

    // Accessor for ERD compatibility
    public function getNamaAttribute()
    {
        return $this->nama_lengkap;
    }

    public function getTglLahirAttribute()
    {
        return $this->tanggal_lahir;
    }

    public function getFotoUrlAttribute(): string
    {
        $path = $this->foto_profil ?: $this->foto;
        if (!empty($path)) {
            if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) {
                return $path;
            }
            return asset('storage/' . ltrim($path, '/'));
        }

        // Default Avatar berdasarkan jenis kelamin
        $encodedName = urlencode($this->nama_lengkap ?? 'Santri');
        $bgColor = ($this->jenis_kelamin === 'P' || $this->jenis_kelamin === 'Perempuan') ? 'ec4899' : '0284c7';
        return "https://ui-avatars.com/api/?name={$encodedName}&background={$bgColor}&color=ffffff&bold=true";
    }

    // Presensi & Sikap Accessors
    public function getHadirCountAttribute(): int
    {
        if ($this->relationLoaded('absensis')) {
            return $this->absensis->where('status_hadir', 'hadir')->count();
        }
        return $this->absensis()->where('status_hadir', 'hadir')->count();
    }

    public function getIzinCountAttribute(): int
    {
        if ($this->relationLoaded('absensis')) {
            return $this->absensis->where('status_hadir', 'izin')->count();
        }
        return $this->absensis()->where('status_hadir', 'izin')->count();
    }

    public function getSakitCountAttribute(): int
    {
        if ($this->relationLoaded('absensis')) {
            return $this->absensis->where('status_hadir', 'sakit')->count();
        }
        return $this->absensis()->where('status_hadir', 'sakit')->count();
    }

    public function getAlpaCountAttribute(): int
    {
        if ($this->relationLoaded('absensis')) {
            return $this->absensis->whereIn('status_hadir', ['alpa', 'alpha'])->count();
        }
        return $this->absensis()->whereIn('status_hadir', ['alpa', 'alpha'])->count();
    }

    public function getTotalPresensiAttribute(): int
    {
        return $this->hadir_count + $this->izin_count + $this->sakit_count + $this->alpa_count;
    }

    public function getPersentaseKehadiranAttribute(): float
    {
        if ($this->total_presensi === 0) {
            return 0.0;
        }
        return round(($this->hadir_count / $this->total_presensi) * 100, 1);
    }

    public function getPredikatSikapAttribute(): string
    {
        if ($this->total_presensi === 0) {
            return 'Belum Ada Data';
        }
        $pct = $this->persentase_kehadiran;
        if ($pct >= 90) {
            return 'Sangat Baik (Mumtaz)';
        } elseif ($pct >= 75) {
            return 'Baik (Jayyid Jiddan)';
        } elseif ($pct >= 60) {
            return 'Cukup (Jayyid)';
        }
        return 'Perlu Perhatian (Maqbul)';
    }

    /**
     * Validasi ketat keamanan penghapusan permanen data santri.
     *
     * @return array{can_delete: bool, reason: string}
     */
    public function checkSafeDeletion(): array
    {
        if (
            $this->raporSiswas()->exists()
            || $this->absensis()->exists()
            || $this->penilaians()->exists()
            || $this->perkembangans()->exists()
            || $this->invites()->exists()
        ) {
            return [
                'can_delete' => false,
                'reason' => "Santri {$this->nama_lengkap} memiliki riwayat rapor, presensi, penilaian, perkembangan, atau undangan wali sehingga tidak boleh dihapus permanen. Ubah status menjadi Lulus/Pindah/Keluar.",
            ];
        }

        return [
            'can_delete' => true,
            'reason' => 'Data santri tidak memiliki riwayat akademik dan aman dihapus.',
        ];
    }

    public function invites()
    {
        return $this->hasMany(SiswaInvite::class, 'siswa_id');
    }

    public function kelasModel()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function siswaKelas()
    {
        return $this->hasMany(SiswaKelas::class, 'siswa_id');
    }

    public function kelasHistory()
    {
        return $this->belongsToMany(Kelas::class, 'siswa_kelas', 'siswa_id', 'kelas_id')
                    ->withPivot('status', 'tahun_ajaran_id')
                    ->withTimestamps();
    }

    public function walis()
    {
        return $this->belongsToMany(Wali::class, 'siswa_wali_murid', 'siswa_id', 'wali_murid_id')
            ->wherePivot('status', 'terverifikasi')
            ->withPivot(['hubungan', 'status', 'verification_method', 'verified_at', 'verified_by', 'catatan_admin'])
            ->withTimestamps();
    }

    public function allWaliLinks()
    {
        return $this->belongsToMany(Wali::class, 'siswa_wali_murid', 'siswa_id', 'wali_murid_id')
            ->withPivot(['hubungan', 'status', 'verification_method', 'verified_at', 'verified_by', 'catatan_admin'])
            ->withTimestamps();
    }

    public function perkembangans()
    {
        return $this->hasMany(PerkembanganSiswa::class, 'siswa_id');
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class, 'siswa_id');
    }

    public function penilaians()
    {
        return $this->hasMany(PenilaianSiswa::class, 'siswa_id');
    }

    public function raporSiswas()
    {
        return $this->hasMany(RaporSiswa::class, 'siswa_id');
    }
}
