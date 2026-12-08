<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    protected static function booted(): void
    {
        static::saved(fn (Notifikasi $notif) => static::flushForNotification($notif));
        static::deleted(fn (Notifikasi $notif) => static::flushForNotification($notif));
    }

    public static function headerCacheKeyForUser(int $userId): string
    {
        return 'header_notif_u_' . $userId;
    }

    public static function flushUserHeaderCache(?int $userId): void
    {
        if (!$userId) {
            return;
        }
        try {
            \Illuminate\Support\Facades\Cache::forget(static::headerCacheKeyForUser($userId));
        } catch (\Throwable) {
            // Ignore cache driver exceptions
        }
    }

    public static function flushForNotification(self $notif): void
    {
        if ($notif->user_id) {
            static::flushUserHeaderCache((int) $notif->user_id);
        }
        if ($notif->wali_murid_id) {
            $waliUserId = $notif->relationLoaded('wali')
                ? $notif->wali?->user_id
                : Wali::where('id', $notif->wali_murid_id)->value('user_id');
            if ($waliUserId) {
                static::flushUserHeaderCache((int) $waliUserId);
            }
        }
        if ($notif->guru_id) {
            $guruUserId = $notif->relationLoaded('guru')
                ? $notif->guru?->user_id
                : Guru::where('id', $notif->guru_id)->value('user_id');
            if ($guruUserId) {
                static::flushUserHeaderCache((int) $guruUserId);
            }
        }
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

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        $waliId = $user->wali?->id;
        $guruId = $user->guru?->id;

        if ($user->isWaliMurid()) {
            return $query->where(function (Builder $q) use ($user, $waliId) {
                if ($waliId) {
                    $q->where('wali_murid_id', $waliId)
                        ->orWhere(function (Builder $sub) use ($user) {
                            $sub->where('user_id', $user->id)
                                ->whereNull('wali_murid_id')
                                ->whereNull('guru_id');
                        });
                } else {
                    $q->where('user_id', $user->id)
                        ->whereNull('wali_murid_id')
                        ->whereNull('guru_id');
                }
            });
        }

        return $query->where(function (Builder $q) use ($user, $guruId) {
            if ($guruId) {
                $q->where('guru_id', $guruId)
                    ->orWhere(function (Builder $sub) use ($user, $guruId) {
                        $sub->where('user_id', $user->id)
                            ->whereNull('wali_murid_id')
                            ->where(function (Builder $g) use ($guruId) {
                                $g->whereNull('guru_id')->orWhere('guru_id', $guruId);
                            });
                    });
            } else {
                $q->where('user_id', $user->id)
                    ->whereNull('wali_murid_id')
                    ->whereNull('guru_id');
            }
        });
    }
}
