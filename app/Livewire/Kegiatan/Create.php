<?php

namespace App\Livewire\Kegiatan;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Create extends Component
{
    public string $namaKegiatan = '';
    public string $kategoriKegiatanId = '';
    public string $kelasId = '';
    public string $tahunAjaranId = '';
    public string $semester = '1';
    public string $status = 'aktif';
    public string $deskripsi = '';
    public string $indikatorPenilaian = '';

    public function mount(): void
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        Gate::authorize('create', Kegiatan::class);

        $taAktif = TahunAjaran::active() ?? TahunAjaran::latest()->first();
        $this->tahunAjaranId = (string) ($taAktif?->id ?? '');

        $allowedKelasIds = Kelas::authorizedIdsFor($user);
        $kelasQuery = Kelas::where('status', 'aktif')->orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }
        $authorizedKelas = $kelasQuery->get();
        if ($authorizedKelas->count() === 1) {
            $this->kelasId = (string) $authorizedKelas->first()->id;
        } elseif ($authorizedKelas->isNotEmpty()) {
            $this->kelasId = (string) $authorizedKelas->first()->id;
        }

        $firstKategori = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->first();
        $this->kategoriKegiatanId = (string) ($firstKategori?->id ?? '');
    }

    public function save()
    {
        Gate::authorize('create', Kegiatan::class);

        $this->validate([
            'namaKegiatan' => 'required|string|max:150',
            'kategoriKegiatanId' => 'required|exists:kategori_kegiatans,id',
            'kelasId' => 'required|exists:kelas,id',
            'tahunAjaranId' => 'required|exists:tahun_ajarans,id',
            'semester' => 'required|in:1,2,ganjil,genap',
            'status' => 'required|in:aktif,nonaktif',
            'deskripsi' => 'nullable|string',
            'indikatorPenilaian' => 'nullable|string',
        ]);

        $targetKelas = Kelas::findOrFail($this->kelasId);
        Gate::authorize('create', [Kegiatan::class, $targetKelas]);

        $user = \Illuminate\Support\Facades\Auth::user();
        $kegiatan = Kegiatan::create([
            'guru_id' => $user?->guru?->id,
            'created_by_user_id' => $user?->id,
            'nama_kegiatan' => $this->namaKegiatan,
            'kategori_kegiatan_id' => $this->kategoriKegiatanId,
            'kelas_id' => $this->kelasId,
            'tahun_ajaran_id' => $this->tahunAjaranId,
            'semester' => \App\Models\RaporSiswa::normalizeSemester($this->semester),
            'status' => $this->status,
            'deskripsi' => $this->deskripsi ?: null,
            'indikator_penilaian' => $this->indikatorPenilaian ?: null,
        ]);

        AuditLog::log('create', 'kegiatans', $kegiatan->id, "Membuat kegiatan baru: {$kegiatan->nama_kegiatan}");

        session()->flash('success', "Kegiatan '{$kegiatan->nama_kegiatan}' berhasil ditambahkan!");
        return redirect()->route('kegiatan.index');
    }

    public function render()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $allowedKelasIds = Kelas::authorizedIdsFor($user);
        $kelasQuery = Kelas::where('status', 'aktif')->orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }
        $kelasList = $kelasQuery->get();

        return view('livewire.kegiatan.create', [
            'kategoris' => KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get(),
            'kelasList' => $kelasList,
            'tahunAjarans' => TahunAjaran::orderByDesc('nama')->get(),
            'taAktif' => TahunAjaran::active(),
        ]);
    }
}
