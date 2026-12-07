<?php

namespace App\Livewire\Kegiatan;

use App\Models\Kegiatan;
use App\Models\KategoriKegiatan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $kelasId = '';
    public string $tahunAjaranId = '';
    public string $semester = '';
    public string $kategoriId = '';
    public int $perPage = 10;

    protected $queryString = [
        'search' => ['except' => ''],
        'kelasId' => ['except' => ''],
        'tahunAjaranId' => ['except' => ''],
        'semester' => ['except' => ''],
        'kategoriId' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingKelasId()
    {
        $this->resetPage();
    }

    public function toggleStatus(int $id)
    {
        $kegiatan = Kegiatan::findOrFail($id);
        \Illuminate\Support\Facades\Gate::authorize('update', $kegiatan);

        $kegiatan->status = $kegiatan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $kegiatan->save();

        AuditLog::log('update', 'kegiatans', $kegiatan->id, "Mengubah status kegiatan {$kegiatan->nama_kegiatan} menjadi {$kegiatan->status}");
        session()->flash('success', "Status kegiatan {$kegiatan->nama_kegiatan} berhasil diubah!");
    }

    public function delete(int $id)
    {
        $kegiatan = Kegiatan::findOrFail($id);
        \Illuminate\Support\Facades\Gate::authorize('delete', $kegiatan);
        $nama = $kegiatan->nama_kegiatan;
        $kegiatan->delete();

        AuditLog::log('delete', 'kegiatans', $id, "Menghapus kegiatan: {$nama}");
        session()->flash('success', "Kegiatan {$nama} berhasil dihapus.");
    }

    public function render()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(\Illuminate\Support\Facades\Auth::user());
        $query = Kegiatan::with(['kategori', 'guru', 'createdBy', 'kelas', 'tahunAjaran'])
            ->withCount('penilaians');
        if ($allowedKelasIds !== null) {
            $query->whereIn('kelas_id', $allowedKelasIds);
        }

        if (!empty($this->search)) {
            $query->where('nama_kegiatan', 'like', '%' . $this->search . '%');
        }

        if (!empty($this->kelasId)) {
            $query->where('kelas_id', $this->kelasId);
        }

        if (!empty($this->tahunAjaranId)) {
            $query->where('tahun_ajaran_id', $this->tahunAjaranId);
        }

        if (!empty($this->semester)) {
            $query->whereIn('semester', \App\Models\RaporSiswa::semesterVariants((string) $this->semester));
        }

        if (!empty($this->kategoriId)) {
            $query->where('kategori_kegiatan_id', $this->kategoriId);
        }

        $kegiatans = $query->orderByDesc('id')->paginate($this->perPage);
        $kelasQuery = Kelas::orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }
        $kelasList = $kelasQuery->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();
        $kategoris = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get();

        return view('livewire.kegiatan.index', [
            'kegiatans' => $kegiatans,
            'kelasList' => $kelasList,
            'tahunAjarans' => $tahunAjarans,
            'kategoris' => $kategoris,
        ]);
    }
}
