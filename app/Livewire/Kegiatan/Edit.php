<?php

namespace App\Livewire\Kegiatan;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Edit extends Component
{
    public Kegiatan $kegiatan;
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

        $this->kegiatan = $kegiatan;
        $this->namaKegiatan = $kegiatan->nama_kegiatan;
        $this->kategoriKegiatanId = (string) $kegiatan->kategori_kegiatan_id;
        $this->kelasId = (string) $kegiatan->kelas_id;
        $this->tahunAjaranId = (string) $kegiatan->tahun_ajaran_id;
        $this->semester = (string) $kegiatan->semester;
        $this->status = $kegiatan->status;
        $this->deskripsi = (string) ($kegiatan->deskripsi ?? '');
        $this->indikatorPenilaian = (string) ($kegiatan->indikator_penilaian ?? '');
    }

    public function save()
    {
        Gate::authorize('update', $this->kegiatan);

        $this->validate([
            'namaKegiatan' => 'required|string|max:150',
            'kategoriKegiatanId' => 'required|exists:kategori_kegiatans,id',
            'kelasId' => 'required|exists:kelas,id',
            'tahunAjaranId' => 'required|exists:tahun_ajarans,id',
            'semester' => 'required|in:1,2',
            'status' => 'required|in:aktif,nonaktif',
            'deskripsi' => 'nullable|string',
            'indikatorPenilaian' => 'nullable|string',
        ]);

        $this->kegiatan->update([
            'nama_kegiatan' => $this->namaKegiatan,
            'kategori_kegiatan_id' => $this->kategoriKegiatanId,
            'kelas_id' => $this->kelasId,
            'tahun_ajaran_id' => $this->tahunAjaranId,
            'semester' => (int) $this->semester,
            'status' => $this->status,
            'deskripsi' => $this->deskripsi ?: null,
            'indikator_penilaian' => $this->indikatorPenilaian ?: null,
        ]);

        AuditLog::log('update', 'kegiatans', $this->kegiatan->id, "Memperbarui kegiatan: {$this->kegiatan->nama_kegiatan}");

        session()->flash('success', "Kegiatan '{$this->kegiatan->nama_kegiatan}' berhasil diperbarui!");
        return redirect()->route('kegiatan.index');
    }

    public function render()
    {
        return view('livewire.kegiatan.edit', [
            'kategoris' => KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get(),
            'kelasList' => Kelas::orderBy('nama_kelas')->get(),
            'tahunAjarans' => TahunAjaran::orderByDesc('nama')->get(),
        ]);
    }
}
