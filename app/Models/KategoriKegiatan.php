<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_kategori
 * @property string|null $deskripsi
 * @property int $urutan
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class KategoriKegiatan extends Model
{
    use HasFactory;

    protected $table = 'kategori_kegiatans';

    protected $fillable = [
        'nama_kategori',
        'deskripsi',
        'urutan',
        'status',
    ];

    public function kegiatans()
    {
        return $this->hasMany(Kegiatan::class, 'kategori_kegiatan_id');
    }
}
