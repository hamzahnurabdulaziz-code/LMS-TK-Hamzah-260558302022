<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Pengumuman
 *
 * @property int $id
 * @property int $user_id
 * @property string $judul
 * @property string $isi
 * @property \Illuminate\Support\Carbon|null $tanggal_publish
 * @property string|null $kategori
 * @property string|null $target
 * @property string|null $status
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $user
 */
class Pengumuman extends Model
{
    use HasFactory;

    protected $table = 'pengumumans';

    protected $fillable = [
        'user_id',
        'judul',
        'isi',
        'tanggal_publish',
        'tanggal_kegiatan',
        'waktu_kegiatan',
        'tempat_kegiatan',
        'kategori',
        'target',
        'kelas_id',
        'tahun_ajaran_id',
        'lampiran',
        'status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_publish' => 'date',
            'tanggal_kegiatan' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $flush = static function (): void {
            try {
                \Illuminate\Support\Facades\Cache::forget('sidebar_counts_v1');
                \Illuminate\Support\Facades\Cache::put('header_pengumuman_ver', (string) microtime(true), 86400);
            } catch (\Throwable) {
                // Ignore cache errors
            }
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function kelasTargets()
    {
        return $this->belongsToMany(Kelas::class, 'pengumuman_kelas', 'pengumuman_id', 'kelas_id')
                    ->withTimestamps();
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class, 'pengumuman_id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && (bool) $this->is_active;
    }

    public function getLampiranUrlAttribute(): ?string
    {
        if (!$this->lampiran) {
            return null;
        }

        if (\Illuminate\Support\Str::startsWith($this->lampiran, ['http://', 'https://'])) {
            return $this->lampiran;
        }

        return asset('storage/' . ltrim($this->lampiran, '/'));
    }
}
