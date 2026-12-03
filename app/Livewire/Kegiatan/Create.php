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
        if (!$user || !$user->isGuru() || !$user->guru) {
            abort(403, 'Hanya Tenaga Pendidik / Guru yang berwenang menambah kegiatan pembelajaran.');
        }
        Gate::authorize('create', Kegiatan::class);

        $taAktif = TahunAjaran::active() ?? TahunAjaran::latest()->first();
        $this->tahunAjaranId = (string) ($taAktif?->id ?? '');

        $firstKelas = Kelas::where('wali_kelas_id', $user->guru->id)->orderBy('nama_kelas')->first()
            ?? Kelas::orderBy('nama_kelas')->first();
        $this->kelasId = (string) ($firstKelas?->id ?? '');

        $firstKategori = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->first();
        $this->kategoriKegiatanId = (string) ($firstKategori?->id ?? '');
    }

    public function save()
    {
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
            'guru_id' => $user->guru->id,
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
        $guruId = \Illuminate\Support\Facades\Auth::user()?->guru?->id;

        return view('livewire.kegiatan.create', [
            'kategoris' => KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get(),
            'kelasList' => Kelas::when($guruId, fn ($q) => $q->where('wali_kelas_id', $guruId))->orderBy('nama_kelas')->get(),
            'tahunAjarans' => TahunAjaran::orderByDesc('nama')->get(),
            'taAktif' => TahunAjaran::active(),
        ]);
    }
}
