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

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'sudah_dibagikan';
    public const PUBLISHED_STATUSES = ['sudah_dibagikan', 'published'];

    public static function normalizeSemester(mixed $raw): string
    {
        return match (strtolower(trim((string) $raw))) {
            '2', 'genap', 'semester 2', 'ii' => '2',
            default => '1',
        };
    }

    public static function semesterVariants(mixed $raw): array
    {
        return self::normalizeSemester($raw) === '2'
            ? ['2', 'genap', 'Genap', 'Semester 2', 'semester 2']
            : ['1', 'ganjil', 'Ganjil', 'Semester 1', 'semester 1'];
    }

    public function scopePublished($query)
    {
        return $query->whereIn('status', self::PUBLISHED_STATUSES);
    }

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
        return in_array($this->status, self::PUBLISHED_STATUSES, true);
    }

    public function getSemesterDateRange(): ?array
    {
        $this->loadMissing('tahunAjaran');
        return $this->tahunAjaran?->getSemesterDateRange((string) $this->semester);
    }

    /**
     * Hitung ulang presensi santri dari sumber data tabel absensis secara akurat per semester.
     */
    public function recalculatePresensi(): void
    {
        $absensiQuery = Absensi::where('siswa_id', $this->siswa_id);
        $range = $this->getSemesterDateRange();

        if ($range !== null) {
            $absensiQuery->whereBetween('tanggal', [$range['start_date'], $range['end_date']]);
        } else {
            $siswaKelasId = SiswaKelas::where('siswa_id', $this->siswa_id)
                ->where('kelas_id', $this->kelas_id)
                ->when($this->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $this->tahun_ajaran_id))
                ->orderByDesc('id')
                ->value('id');

            if ($siswaKelasId) {
                $absensiQuery->where('siswa_kelas_id', $siswaKelasId);
            } else {
                $absensiQuery->whereNull('siswa_kelas_id');
            }
        }

        $stats = $absensiQuery->selectRaw(
            "SUM(CASE WHEN status_hadir = 'hadir' THEN 1 ELSE 0 END) as total_hadir, "
            . "SUM(CASE WHEN status_hadir = 'sakit' THEN 1 ELSE 0 END) as total_sakit, "
            . "SUM(CASE WHEN status_hadir = 'izin' THEN 1 ELSE 0 END) as total_izin, "
            . "SUM(CASE WHEN status_hadir IN ('alpa', 'alpha') THEN 1 ELSE 0 END) as total_alpa"
        )->first();

        $this->total_hadir = (int) ($stats->total_hadir ?? 0);
        $this->total_sakit = (int) ($stats->total_sakit ?? 0);
        $this->total_izin = (int) ($stats->total_izin ?? 0);
        $this->total_alpa = (int) ($stats->total_alpa ?? 0);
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

    /**
     * Bangun struktur data_snapshot imutabel dari kondisi capaian & presensi saat ini.
     */
    public function buildDataSnapshot(?User $user = null): array
    {
        $kegiatans = Kegiatan::with('kategori')
            ->where('kelas_id', $this->kelas_id)
            ->where('tahun_ajaran_id', $this->tahun_ajaran_id)
            ->whereIn('semester', self::semesterVariants($this->semester))
            ->where('status', 'aktif')
            ->get();

        $penilaianMap = PenilaianSiswa::where('siswa_id', $this->siswa_id)
            ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
            ->where('status', 'final')
            ->orderByDesc('tanggal_penilaian')
            ->orderByDesc('id')
            ->get()
            ->groupBy('kegiatan_id')
            ->map(fn ($group) => $group->first());

        $penilaianItems = [];
        foreach ($kegiatans as $kegiatan) {
            $nilai = $penilaianMap->get($kegiatan->id);
            $penilaianItems[] = [
                'kegiatan_id' => $kegiatan->id,
                'kategori' => $kegiatan->kategori?->nama_kategori ?? 'Kegiatan Umum',
                'kegiatan' => $kegiatan->nama_kegiatan,
                'indikator' => $kegiatan->indikator_penilaian,
                'skala' => $nilai?->skala_capaian ?? 'Belum Dinilai',
                'catatan' => $nilai?->catatan_guru ?? '-',
                'tanggal' => $nilai?->tanggal_penilaian?->translatedFormat('d M Y') ?? '-',
            ];
        }

        return [
            'total_hadir' => $this->total_hadir,
            'total_sakit' => $this->total_sakit,
            'total_izin' => $this->total_izin,
            'total_alpa' => $this->total_alpa,
            'catatan' => $this->catatan_wali_kelas,
            'narasi_capaian' => $this->narasi_capaian,
            'rekomendasi' => $this->rekomendasi,
            'penilaian' => $penilaianItems,
            'published_at' => now()->toIso8601String(),
            'published_by' => $user?->name ?? auth()->user()?->name ?? 'Dewan Guru',
        ];
    }

    /**
     * Cek apakah tanggal presensi sudah terkunci oleh rapor terpublikasi pada semester/tahun ajaran terkait.
     */
    public static function isDateLockedByPublishedRapor(int $siswaId, string $tanggal): bool
    {
        $publishedRapors = self::with('tahunAjaran')
            ->where('siswa_id', $siswaId)
            ->whereIn('status', self::PUBLISHED_STATUSES)
            ->get();

        foreach ($publishedRapors as $rapor) {
            $range = $rapor->tahunAjaran?->getSemesterDateRange((string) $rapor->semester);
            if ($range === null) {
                continue;
            }

            if ($tanggal >= $range['start_date'] && $tanggal <= $range['end_date']) {
                return true;
            }
        }

        return false;
    }
}
