<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SiswaInvite extends Model
{
    protected $fillable = [
        'siswa_id',
        'token_hash',
        'target_email',
        'hubungan',
        'created_by',
        'expires_at',
        'used_at',
        'revoked_at',
        'used_by_user_id',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usedBy()
    {
        return $this->belongsTo(User::class, 'used_by_user_id');
    }

    public function isUsable(?string $email = null): bool
    {
        if ($this->used_at !== null || $this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        if (!empty($this->target_email)) {
            if ($email === null || strtolower(trim($this->target_email)) !== strtolower(trim($email))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Buat kode undangan sekali pakai untuk menghubungkan Wali Murid dengan Santri.
     *
     * @return array{invite: self, code: string}
     */
    public static function generateForSiswa(
        Siswa $siswa,
        ?User $creator = null,
        ?string $targetEmail = null,
        string $hubungan = 'Orang Tua',
        int $expiresHours = 72
    ): array {
        $plainCode = 'TKIT-' . strtoupper(Str::random(12));

        $invite = self::create([
            'siswa_id' => $siswa->id,
            'token_hash' => hash('sha256', $plainCode),
            'target_email' => $targetEmail ? strtolower(trim($targetEmail)) : null,
            'hubungan' => $hubungan,
            'created_by' => $creator?->id,
            'expires_at' => now()->addHours($expiresHours),
        ]);

        return [
            'invite' => $invite,
            'code' => $plainCode,
        ];
    }
}
