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
        static::saved(fn () => static::flushActiveCache());
        static::deleted(fn () => static::flushActiveCache());
    }

    public static function flushActiveCache(): void
    {
        try {
            \Illuminate\Support\Facades\Cache::forget('tahun_ajaran_active');
            \Illuminate\Support\Facades\Cache::forget('sidebar_counts_v1');
        } catch (\Throwable) {
            // Ignore cache driver exceptions during bootstrap/CLI
        }
    }

    /**
     * Hitung rentang tanggal Semester 1 / 2 secara terpusat & deterministik.
     *
     * @return array{start: \Illuminate\Support\Carbon, end: \Illuminate\Support\Carbon, start_date: string, end_date: string, semester: string}|null
     */
    public function getSemesterDateRange(string $semester): ?array
    {
        $normalized = in_array(strtolower(trim($semester)), ['2', 'genap', 'ii', 'semester 2'], true) ? '2' : '1';

        if ($this->tanggal_mulai && $this->tanggal_selesai) {
            $start = $this->tanggal_mulai->copy()->startOfDay();
            $end = $this->tanggal_selesai->copy()->endOfDay();
            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            $diffDays = (int) $start->diffInDays($end);
            if ($diffDays < 1) {
                return [
                    'start' => $start,
                    'end' => $end,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'semester' => $normalized,
                ];
            }

            $midPoint = $start->copy()->addDays((int) floor($diffDays / 2))->endOfDay();
            $semStart = $normalized === '1' ? $start : $midPoint->copy()->addDay()->startOfDay();
            $semEnd = $normalized === '1' ? $midPoint : $end;

            return [
                'start' => $semStart,
                'end' => $semEnd,
                'start_date' => $semStart->toDateString(),
                'end_date' => $semEnd->toDateString(),
                'semester' => $normalized,
            ];
        }

        if (preg_match('/^(\d{4})\s*\/\s*(\d{4})$/', trim((string) $this->nama), $matches)) {
            $y1 = (int) $matches[1];
            $y2 = max($y1, (int) $matches[2]);
            $semStart = $normalized === '1'
                ? \Illuminate\Support\Carbon::create($y1, 7, 1)->startOfDay()
                : \Illuminate\Support\Carbon::create($y2, 1, 1)->startOfDay();
            $semEnd = $normalized === '1'
                ? \Illuminate\Support\Carbon::create($y1, 12, 31)->endOfDay()
                : \Illuminate\Support\Carbon::create($y2, 6, 30)->endOfDay();

            return [
                'start' => $semStart,
                'end' => $semEnd,
                'start_date' => $semStart->toDateString(),
                'end_date' => $semEnd->toDateString(),
                'semester' => $normalized,
            ];
        }

        return null;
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
