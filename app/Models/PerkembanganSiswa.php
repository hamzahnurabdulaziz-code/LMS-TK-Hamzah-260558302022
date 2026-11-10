<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\PerkembanganSiswa
 *
 * @property int $id
 * @property int $siswa_id
 * @property int $guru_id
 * @property \Illuminate\Support\Carbon|null $tanggal
 * @property string $aspek_perkembangan
 * @property string $catatan
 * @property string|null $rekomendasi
 * @property string $status_bagikan
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Siswa|null $siswa
 * @property-read \App\Models\Guru|null $guru
 */
class PerkembanganSiswa extends Model
{
    use HasFactory;

    protected $table = 'perkembangan_siswas';

    protected $fillable = [
        'siswa_id',
        'guru_id',
        'tanggal',
        'aspek_perkembangan',
        'catatan',
        'rekomendasi',
        'status_bagikan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }
}
