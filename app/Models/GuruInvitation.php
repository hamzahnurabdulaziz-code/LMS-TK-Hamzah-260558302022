<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuruInvitation extends Model
{
    use HasFactory;

    protected $table = 'guru_invitations';

    protected $fillable = [
        'guru_id',
        'user_id',
        'email',
        'token_hash',
        'invited_by',
        'expires_at',
        'accepted_at',
        'revoked_at',
        'last_sent_at',
        'send_error',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_sent_at' => 'datetime',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isValid(): bool
    {
        return !$this->isAccepted() && !$this->isRevoked() && !$this->isExpired();
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->isAccepted()) {
            return 'Diterima';
        }
        if ($this->isRevoked()) {
            return 'Dibatalkan';
        }
        if ($this->isExpired()) {
            return 'Kedaluwarsa';
        }

        return 'Menunggu Aktivasi';
    }
}
