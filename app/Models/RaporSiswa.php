<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $siswa_id
 * @property int $kelas_id
 * @property int|null $tahun_ajaran_id
 * @property string $semester
 * @property int $total_hadir
 * @property int $total_sakit
 * @property int $total_izin
 * @property int $total_alpa
 * @property string|null $catatan_wali_kelas
 * @property string|null $narasi_capaian
 * @property string|null $rekomendasi
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $tanggal_terbit
 * @property int|null $published_by
 * @property int|null $updated_by
 * @property string|null $catatan_revisi
 * @property int $versi
 * @property array|null $data_snapshot
 * @property array|null $riwayat_revisi
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Siswa|null $siswa
 * @property-read \App\Models\Kelas|null $kelas
 * @property-read \App\Models\TahunAjaran|null $tahunAjaran
 * @property-read \App\Models\User|null $publisher
 * @property-read \App\Models\User|null $updater
 */
class RaporSiswa extends Model
{
    use HasFactory;

    protected $table = 'rapor_siswas';

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'tahun_ajaran_id',
        'semester',
        'total_hadir',
        'total_sakit',
        'total_izin',
        'total_alpa',
        'catatan_wali_kelas',
        'narasi_capaian',
        'rekomendasi',
        'status',
        'tanggal_terbit',
        'published_by',
        'updated_by',
        'catatan_revisi',
        'versi',
        'data_snapshot',
        'riwayat_revisi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
            'data_snapshot' => 'array',
            'riwayat_revisi' => 'array',
        ];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isPublished(): bool
    {
        return in_array($this->status, ['sudah_dibagikan', 'published']);
    }

    /**
     * Hitung ulang presensi santri dari sumber data tabel absensis secara akurat.
     */
    public function recalculatePresensi(): void
    {
        $absensiQuery = Absensi::where('siswa_id', $this->siswa_id);

        if ($this->tahunAjaran && $this->tahunAjaran->tanggal_mulai && $this->tahunAjaran->tanggal_selesai) {
            $absensiQuery->whereBetween('tanggal', [
                $this->tahunAjaran->tanggal_mulai,
                $this->tahunAjaran->tanggal_selesai,
            ]);
        }

        $this->total_hadir = (clone $absensiQuery)->where('status_hadir', 'hadir')->count();
        $this->total_sakit = (clone $absensiQuery)->where('status_hadir', 'sakit')->count();
        $this->total_izin = (clone $absensiQuery)->where('status_hadir', 'izin')->count();
        $this->total_alpa = (clone $absensiQuery)->whereIn('status_hadir', ['alpa', 'alpha'])->count();
        $this->save();
    }

    /**
     * Catat riwayat revisi ke dalam log permanen rapor.
     */
    public function tambahRiwayatRevisi(string $catatan, ?User $user = null): void
    {
        $riwayat = $this->riwayat_revisi ?? [];
        $riwayat[] = [
            'versi' => $this->versi,
            'status' => $this->status,
            'catatan' => $catatan,
            'user_id' => $user?->id ?? auth()->id(),
            'user_name' => $user?->name ?? auth()->user()?->name ?? 'Dewan Guru',
            'waktu' => now()->toIso8601String(),
            'total_hadir' => $this->total_hadir,
            'total_sakit' => $this->total_sakit,
            'total_izin' => $this->total_izin,
            'total_alpa' => $this->total_alpa,
        ];

        $this->riwayat_revisi = $riwayat;
        $this->save();
    }
}
