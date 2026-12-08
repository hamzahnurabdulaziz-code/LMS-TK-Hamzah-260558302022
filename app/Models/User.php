<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * App\Models\User
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $pending_email
 * @property string $password
 * @property string $role
 * @property string|null $foto_profil
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $foto_url
 * @property-read \App\Models\Guru|null $guru
 * @property-read \App\Models\Wali|null $wali
 * @property-read \App\Models\Wali|null $waliProfile
 * @property-read \App\Models\WaliMurid|null $waliMurid
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Pengumuman> $pengumumans
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $auditLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LaporanAktivitas> $laporanAktivitas
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Notifikasi> $notifikasis
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'pending_email',
        'password',
        'account_status',
        'foto_profil',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->role)) {
                $user->role = 'wali_murid';
            }
        });
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getFotoUrlAttribute(): string
    {
        if ($this->foto_profil) {
            if (\Illuminate\Support\Str::startsWith($this->foto_profil, ['http://', 'https://'])) {
                return $this->foto_profil;
            }
            return asset('storage/' . ltrim($this->foto_profil, '/'));
        }

        // Jika user adalah guru dan punya foto di data guru
        if ($this->guru && $this->guru->foto) {
            $guruFoto = $this->guru->foto_url;
            if (!empty($guruFoto)) {
                return $guruFoto;
            }
        }

        // Default avatar
        $encodedName = urlencode($this->name ?? 'Pengguna');
        return "https://ui-avatars.com/api/?name={$encodedName}&background=059669&color=ffffff&bold=true";
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isWaliMurid(): bool
    {
        return $this->role === 'wali_murid';
    }

    public function isAccountActive(): bool
    {
        if (($this->account_status ?? 'active') !== 'active') {
            return false;
        }

        if ($this->isGuru() && $this->guru && !$this->guru->isActive()) {
            return false;
        }

        return true;
    }

    public function canManageTeachers(): bool
    {
        if ($this->isAdmin()) {
            return ($this->account_status ?? 'active') === 'active';
        }

        return $this->isGuru()
            && ($this->account_status ?? 'active') === 'active'
            && $this->guru !== null
            && $this->guru->isActive()
            && (bool) $this->guru->can_manage_teachers;
    }

    public function guru()
    {
        return $this->hasOne(Guru::class);
    }

    public function wali()
    {
        return $this->hasOne(Wali::class);
    }

    public function waliProfile()
    {
        return $this->hasOne(Wali::class);
    }

    public function waliMurid()
    {
        return $this->hasOne(WaliMurid::class);
    }

    public function pengumumans()
    {
        return $this->hasMany(Pengumuman::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function laporanAktivitas()
    {
        return $this->hasMany(LaporanAktivitas::class);
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class);
    }
}
