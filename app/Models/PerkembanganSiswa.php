<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\PerkembanganSiswa
 *
 * @property int $id
 * @property int $siswa_id
 * @property int $guru_id
 * @property \Illuminate\Support\Carbon|null $tanggal
 * @property string $aspek_perkembangan
 * @property string $catatan
 * @property string|null $rekomendasi
 * @property string $status_bagikan
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Siswa|null $siswa
 * @property-read \App\Models\Guru|null $guru
 */
class PerkembanganSiswa extends Model
{
    use HasFactory;

    protected $table = 'perkembangan_siswas';

    public const ASPEK_LIST = [
        'Nilai Agama & Moral',
        'Fisik & Motorik',
        'Kognitif & Logika',
        'Bahasa & Literasi',
        'Sosial Emosional & Kemandirian',
        'Seni & Kreativitas',
    ];

    protected $fillable = [
        'siswa_id',
        'siswa_kelas_id',
        'guru_id',
        'tanggal',
        'aspek_perkembangan',
        'catatan',
        'rekomendasi',
        'status_bagikan',
    ];

    public static function authorizeClassAccess(?User $user, ?Siswa $siswa): void
    {
        if (!$user || !$user->isAccountActive() || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->isAdmin()) {
            return;
        }

        if (!$user->guru || !$user->guru->isActive()) {
            abort(403, 'Akun Anda belum terhubung dengan profil Guru yang aktif.');
        }

        if (!$siswa) {
            return;
        }

        $siswa->loadMissing('kelasModel');
        $waliKelasId = $siswa->kelasModel?->wali_kelas_id;
        if ($waliKelasId === null || (int) $waliKelasId !== (int) $user->guru->id) {
            abort(403, 'Anda hanya berwenang mengelola catatan perkembangan santri pada kelas yang Anda ampu.');
        }
    }

    public function siswaKelas()
    {
        return $this->belongsTo(SiswaKelas::class, 'siswa_kelas_id');
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }
}
