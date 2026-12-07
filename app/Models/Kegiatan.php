<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $kategori_kegiatan_id
 * @property int|null $guru_id
 * @property int|null $created_by_user_id
 * @property int $kelas_id
 * @property int|null $tahun_ajaran_id
 * @property string $semester
 * @property string $nama_kegiatan
 * @property string|null $deskripsi
 * @property string|null $indikator_penilaian
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Kegiatan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'kegiatans';

    protected $fillable = [
        'kategori_kegiatan_id',
        'guru_id',
        'created_by_user_id',
        'kelas_id',
        'tahun_ajaran_id',
        'semester',
        'nama_kegiatan',
        'deskripsi',
        'indikator_penilaian',
        'status',
    ];

    public function kategori()
    {
        return $this->belongsTo(KategoriKegiatan::class, 'kategori_kegiatan_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function penilaians()
    {
        return $this->hasMany(PenilaianSiswa::class, 'kegiatan_id');
    }
}
