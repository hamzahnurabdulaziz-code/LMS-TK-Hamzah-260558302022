<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    use HasFactory;

    protected $table = 'tahun_ajarans';

    protected $fillable = [
        'nama',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'tahun_ajaran_id');
    }

    public function siswaKelas()
    {
        return $this->hasMany(SiswaKelas::class, 'tahun_ajaran_id');
    }

    public function laporanAktivitas()
    {
        return $this->hasMany(LaporanAktivitas::class, 'tahun_ajaran_id');
    }

    public function kegiatans()
    {
        return $this->hasMany(Kegiatan::class, 'tahun_ajaran_id');
    }

    public function raporSiswas()
    {
        return $this->hasMany(RaporSiswa::class, 'tahun_ajaran_id');
    }

    protected static function booted(): void
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('tahun_ajaran_active'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('tahun_ajaran_active'));
    }

    public static function active(): ?self
    {
        try {
            $cached = \Illuminate\Support\Facades\Cache::get('tahun_ajaran_active');

            if ($cached instanceof self) {
                return $cached;
            }

            if (is_array($cached)) {
                if (! empty($cached['__none'])) {
                    return null;
                }

                if (isset($cached['id']) && ($cached['status'] ?? null) === 'aktif') {
                    return (new static())->newFromBuilder($cached);
                }
            }

            $active = static::where('status', 'aktif')->first();

            if ($active !== null) {
                \Illuminate\Support\Facades\Cache::put(
                    'tahun_ajaran_active',
                    $active->getAttributes(),
                    3600
                );
            } else {
                \Illuminate\Support\Facades\Cache::put(
                    'tahun_ajaran_active',
                    ['__none' => true],
                    3600
                );
            }

            return $active;
        } catch (\Throwable) {
            try {
                return static::where('status', 'aktif')->first();
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
