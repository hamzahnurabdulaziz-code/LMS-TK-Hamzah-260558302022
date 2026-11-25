<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Notifikasi
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $wali_murid_id
 * @property int|null $guru_id
 * @property string $judul
 * @property string $isi
 * @property string $tipe
 * @property string|null $link_url
 * @property \Illuminate\Support\Carbon|null $dibaca_pada
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $user
 * @property-read \App\Models\Wali|null $wali
 * @property-read \App\Models\Guru|null $guru
 */
class Notifikasi extends Model
{
    use HasFactory;

    protected $table = 'notifikasis';

    protected $fillable = [
        'user_id',
        'wali_murid_id',
        'pengumuman_id',
        'guru_id',
        'judul',
        'isi',
        'tipe',
        'link_url',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function wali()
    {
        return $this->belongsTo(Wali::class, 'wali_murid_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function pengumuman()
    {
        return $this->belongsTo(Pengumuman::class, 'pengumuman_id');
    }
}
