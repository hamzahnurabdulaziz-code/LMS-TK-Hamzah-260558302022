<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * App\Models\AuditLog
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $aksi
 * @property string|null $nama_tabel
 * @property int|null $record_id
 * @property string|null $keterangan
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read \App\Models\User|null $user
 * @property string|null $tabel Alias for nama_tabel
 * @property string|null $deskripsi Alias for keterangan
 * @property string|null $action Alias for aksi
 */
class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'aksi',
        'nama_tabel',
        'record_id',
        'keterangan',
        'ip_address',
        'user_agent',
        'tabel',
        'deskripsi',
        'description',
        'action',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Accessor & Mutator Aliases for Backward Compatibility
    public function getTabelAttribute(): ?string
    {
        return $this->nama_tabel;
    }

    public function setTabelAttribute(?string $value): void
    {
        $this->attributes['nama_tabel'] = $value;
    }

    public function getDeskripsiAttribute(): ?string
    {
        return $this->keterangan;
    }

    public function setDeskripsiAttribute(?string $value): void
    {
        $this->attributes['keterangan'] = $value;
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->keterangan;
    }

    public function setDescriptionAttribute(?string $value): void
    {
        $this->attributes['keterangan'] = $value;
    }

    public function getActionAttribute(): ?string
    {
        return $this->aksi;
    }

    public function setActionAttribute(?string $value): void
    {
        $this->attributes['aksi'] = $value;
    }

    /**
     * Helper cepat untuk mencatat audit log
     */
    public static function log(
        string $aksi,
        ?string $namaTabel = null,
        ?int $recordId = null,
        ?string $keterangan = null,
        ?int $userId = null
    ): self {
        return static::create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $aksi,
            'nama_tabel' => $namaTabel,
            'record_id' => $recordId,
            'keterangan' => $keterangan,
            'ip_address' => Request::ip() ?? '127.0.0.1',
            'user_agent' => Request::userAgent() ?? 'System',
        ]);
    }
}
