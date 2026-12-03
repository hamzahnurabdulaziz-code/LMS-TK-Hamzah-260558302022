<?php

namespace App\Livewire\Kegiatan;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Edit extends Component
{
    #[Locked]
    public int $kegiatanId;
    public string $namaKegiatan = '';
    public string $kategoriKegiatanId = '';
    public string $kelasId = '';
    public string $tahunAjaranId = '';
    public string $semester = '1';
    public string $status = 'aktif';
    public string $deskripsi = '';
    public string $indikatorPenilaian = '';

    public function mount(Kegiatan $kegiatan): void
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!$user || !$user->isGuru() || !$user->guru) {
            abort(403, 'Hanya Tenaga Pendidik / Guru yang berwenang mengedit kegiatan pembelajaran.');
        }
        Gate::authorize('update', $kegiatan);

        $this->kegiatanId = $kegiatan->id;
        $this->namaKegiatan = $kegiatan->nama_kegiatan;
        $this->kategoriKegiatanId = (string) $kegiatan->kategori_kegiatan_id;
        $this->kelasId = (string) $kegiatan->kelas_id;
        $this->tahunAjaranId = (string) $kegiatan->tahun_ajaran_id;
        $this->semester = \App\Models\RaporSiswa::normalizeSemester((string) $kegiatan->semester);
        $this->status = $kegiatan->status;
        $this->deskripsi = (string) ($kegiatan->deskripsi ?? '');
        $this->indikatorPenilaian = (string) ($kegiatan->indikator_penilaian ?? '');
    }

    public function save()
    {
        $kegiatan = Kegiatan::with('kelas')->findOrFail($this->kegiatanId);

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
        Gate::authorize('update', [$kegiatan, $targetKelas]);

        $kegiatan->update([
            'nama_kegiatan' => $this->namaKegiatan,
            'kategori_kegiatan_id' => $this->kategoriKegiatanId,
            'kelas_id' => $this->kelasId,
            'tahun_ajaran_id' => $this->tahunAjaranId,
            'semester' => \App\Models\RaporSiswa::normalizeSemester($this->semester),
            'status' => $this->status,
            'deskripsi' => $this->deskripsi ?: null,
            'indikator_penilaian' => $this->indikatorPenilaian ?: null,
        ]);

        AuditLog::log('update', 'kegiatans', $kegiatan->id, "Memperbarui kegiatan: {$kegiatan->nama_kegiatan}");

        session()->flash('success', "Kegiatan '{$kegiatan->nama_kegiatan}' berhasil diperbarui!");
        return redirect()->route('kegiatan.index');
    }

    public function render()
    {
        $guruId = \Illuminate\Support\Facades\Auth::user()?->guru?->id;

        return view('livewire.kegiatan.edit', [
            'kegiatan' => Kegiatan::findOrFail($this->kegiatanId),
            'kategoris' => KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get(),
            'kelasList' => Kelas::when($guruId, fn ($q) => $q->where('wali_kelas_id', $guruId))->orderBy('nama_kelas')->get(),
            'tahunAjarans' => TahunAjaran::orderByDesc('nama')->get(),
        ]);
    }
}
