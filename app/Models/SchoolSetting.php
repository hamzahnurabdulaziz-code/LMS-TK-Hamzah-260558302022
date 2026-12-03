<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolSetting extends Model
{
    use HasFactory;

    protected $table = 'school_settings';

    protected $fillable = [
        'key',
        'value',
        'group',
        'updated_by',
    ];

    /** @var array<string, mixed>|null */
    protected static ?array $memoryCache = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::clearMemoryCache());
        static::deleted(fn () => static::clearMemoryCache());
    }

    public static function clearMemoryCache(): void
    {
        static::$memoryCache = null;
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (static::$memoryCache === null) {
            try {
                static::$memoryCache = static::pluck('value', 'key')->all();
            } catch (\Throwable) {
                return $default;
            }
        }

        if (array_key_exists($key, static::$memoryCache) && static::$memoryCache[$key] !== null) {
            return static::$memoryCache[$key];
        }

        return $default;
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', ?int $userId = null): self
    {
        $record = static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value === null ? null : (string) $value,
                'group' => $group,
                'updated_by' => $userId,
            ]
        );
        static::clearMemoryCache();

        return $record;
    }
}
