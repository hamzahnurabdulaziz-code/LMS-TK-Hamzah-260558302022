<?php

namespace App\Livewire\Rapor;

use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Models\Absensi;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Show extends Component
{
    public RaporSiswa $rapor;
    public Siswa $siswa;
    public array $kategoriHasil = [];
    public $absensis;

    public function mount(RaporSiswa $rapor, ?Siswa $siswa = null, array $kategoriHasil = [], $absensis = null): void
    {
        Gate::authorize('view', $rapor);

        $this->rapor = $rapor;
        $this->rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran', 'publisher', 'updater']);
        $this->siswa = $siswa ?? $this->rapor->siswa;

        if (!empty($kategoriHasil)) {
            $this->kategoriHasil = $kategoriHasil;
        } elseif ($this->rapor->isPublished() && !empty($this->rapor->data_snapshot)) {
            $snapshot = $this->rapor->data_snapshot;
            $this->rapor->total_hadir = $snapshot['total_hadir'] ?? $this->rapor->total_hadir;
            $this->rapor->total_sakit = $snapshot['total_sakit'] ?? $this->rapor->total_sakit;
            $this->rapor->total_izin = $snapshot['total_izin'] ?? $this->rapor->total_izin;
            $this->rapor->total_alpa = $snapshot['total_alpa'] ?? $this->rapor->total_alpa;
            $this->rapor->catatan_wali_kelas = $snapshot['catatan'] ?? $this->rapor->catatan_wali_kelas;
            $this->rapor->narasi_capaian = $snapshot['narasi_capaian'] ?? $this->rapor->narasi_capaian;
            $this->rapor->rekomendasi = $snapshot['rekomendasi'] ?? $this->rapor->rekomendasi;

            $this->kategoriHasil = [];
            foreach (($snapshot['penilaian'] ?? []) as $item) {
                $katNama = $item['kategori'] ?? 'Kegiatan Umum';
                $this->kategoriHasil[$katNama][] = [
                    'kegiatan' => (object) [
                        'nama_kegiatan' => $item['kegiatan'] ?? '-',
                        'indikator_penilaian' => $item['indikator'] ?? '-',
                    ],
                    'capaian' => $item['skala'] ?? 'Belum Dinilai',
                    'catatan' => $item['catatan'] ?? '-',
                    'tanggal' => $item['tanggal'] ?? '-',
                ];
            }
        } else {
            $kegiatans = Kegiatan::with('kategori')
                ->where('kelas_id', $this->rapor->kelas_id)
                ->where('tahun_ajaran_id', $this->rapor->tahun_ajaran_id)
                ->whereIn('semester', RaporSiswa::semesterVariants($this->rapor->semester))
                ->where('status', 'aktif')
                ->get();

            $penilaians = PenilaianSiswa::where('siswa_id', $this->siswa->id)
                ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
                ->where('status', 'final')
                ->orderByDesc('tanggal_penilaian')
                ->orderByDesc('id')
                ->get();

            $this->kategoriHasil = [];
            foreach ($kegiatans as $kegiatan) {
                $katNama = $kegiatan->kategori?->nama_kategori ?? 'Kegiatan Umum';
                $latestNilai = $penilaians->where('kegiatan_id', $kegiatan->id)->first();

                $this->kategoriHasil[$katNama][] = [
                    'kegiatan' => $kegiatan,
                    'capaian' => $latestNilai?->skala_capaian ?? 'Belum Dinilai',
                    'catatan' => $latestNilai?->catatan_guru ?? '-',
                    'tanggal' => $latestNilai?->tanggal_penilaian?->translatedFormat('d M Y') ?? '-',
                ];
            }
        }

        if ($absensis !== null) {
            $this->absensis = $absensis;
        } else {
            $range = $this->rapor->getSemesterDateRange();
            $absensiQuery = Absensi::where('siswa_id', $this->siswa->id);
            if ($range !== null) {
                $absensiQuery->whereBetween('tanggal', [$range['start_date'], $range['end_date']]);
            }
            $this->absensis = $absensiQuery->orderByDesc('tanggal')->limit(120)->get();
        }
    }

    public function render()
    {
        return view('livewire.rapor.show');
    }
}
