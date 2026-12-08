<?php

namespace App\Livewire\Rapor;

use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Models\Absensi;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Edit extends Component
{
    public RaporSiswa $rapor;
    public Siswa $siswa;
    public array $kategoriHasil = [];
    public $absensis;

    public function mount(RaporSiswa $rapor, ?Siswa $siswa = null, array $kategoriHasil = [], $absensis = null): void
    {
        Gate::authorize('update', $rapor);

        $this->rapor = $rapor;
        $this->rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran', 'publisher', 'updater']);
        $this->siswa = $siswa ?? $this->rapor->siswa;

        if (!empty($kategoriHasil)) {
            $this->kategoriHasil = $kategoriHasil;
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
        return view('livewire.rapor.edit');
    }
}
