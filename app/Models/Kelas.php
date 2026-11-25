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

        $kegiatanCount = $this->kegiatans()->count();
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
}
