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

    public static function active()
    {
        return \Illuminate\Support\Facades\Cache::remember(
            'tahun_ajaran_active',
            3600,
            fn () => static::where('status', 'aktif')->first()
        );
    }
}
