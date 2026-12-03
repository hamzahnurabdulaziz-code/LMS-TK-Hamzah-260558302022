<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $siswa_id
 * @property int $kegiatan_id
 * @property int $guru_id
 * @property int|null $siswa_kelas_id
 * @property \Illuminate\Support\Carbon $tanggal_penilaian
 * @property string $skala_capaian
 * @property string|null $catatan_guru
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class PenilaianSiswa extends Model
{
    use HasFactory;

    protected $table = 'penilaian_siswas';

    protected $fillable = [
        'siswa_id',
        'kegiatan_id',
        'guru_id',
        'siswa_kelas_id',
        'tanggal_penilaian',
        'skala_capaian',
        'catatan_guru',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penilaian' => 'date',
        ];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id')->withTrashed();
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function siswaKelas()
    {
        return $this->belongsTo(SiswaKelas::class, 'siswa_kelas_id');
    }

    public function getLabelSkalaAttribute(): string
    {
        return match ($this->skala_capaian) {
            'BB' => 'Belum Berkembang (BB)',
            'MB' => 'Mulai Berkembang (MB)',
            'BSH' => 'Berkembang Sesuai Harapan (BSH)',
            'BSB' => 'Berkembang Sangat Baik (BSB)',
            default => $this->skala_capaian ?? 'Belum Dinilai',
        };
    }

    public function getBadgeClassAttribute(): string
    {
        return match ($this->skala_capaian) {
            'BB' => 'bg-amber-100 text-amber-800 border-amber-300',
            'MB' => 'bg-sky-100 text-sky-800 border-sky-300',
            'BSH' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'BSB' => 'bg-purple-100 text-purple-800 border-purple-300',
            default => 'bg-gray-100 text-gray-700 border-gray-300',
        };
    }
}
