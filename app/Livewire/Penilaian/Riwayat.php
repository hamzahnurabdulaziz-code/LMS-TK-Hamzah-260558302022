<?php

namespace App\Livewire\Penilaian;

use App\Models\PenilaianSiswa;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\AuditLog;
use Livewire\Component;
use Livewire\WithPagination;

class Riwayat extends Component
{
    use WithPagination;

    public string $selectedKelasId = '';
    public string $selectedSiswaId = '';
    public string $selectedKegiatanId = '';
    public string $selectedTanggal = '';
    public int $perPage = 20;

    protected $queryString = [
        'selectedKelasId' => ['except' => ''],
        'selectedSiswaId' => ['except' => ''],
        'selectedKegiatanId' => ['except' => ''],
        'selectedTanggal' => ['except' => ''],
    ];

    public function updatingSelectedKelasId()
    {
        $this->resetPage();
    }

    public function updatingSelectedSiswaId()
    {
        $this->resetPage();
    }

    public function updatingSelectedKegiatanId()
    {
        $this->resetPage();
    }

    public function delete(int $id)
    {
        $penilaian = PenilaianSiswa::findOrFail($id);
        \Illuminate\Support\Facades\Gate::authorize('delete', $penilaian);

        $nama = $penilaian->siswa?->nama_lengkap;
        $penilaian->delete();

        AuditLog::log('delete', 'penilaian_siswas', null, "Menghapus catatan penilaian santri {$nama}");
        session()->flash('success', 'Catatan observasi penilaian berhasil dihapus.');
    }

    public function render()
    {
        $kelasList = Kelas::select(['id', 'nama_kelas'])->orderBy('nama_kelas')->get();
        $siswas = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])->orderBy('nama_lengkap')->get();
        $kegiatans = Kegiatan::select(['id', 'nama_kegiatan', 'kelas_id'])->orderBy('nama_kegiatan')->get();

        $query = PenilaianSiswa::with(['siswa.kelasModel', 'kegiatan.kategori', 'guru']);

        if (!empty($this->selectedSiswaId)) {
            $query->where('siswa_id', $this->selectedSiswaId);
        }
        if (!empty($this->selectedKegiatanId)) {
            $query->where('kegiatan_id', $this->selectedKegiatanId);
        }
        if (!empty($this->selectedKelasId)) {
            $query->whereHas('siswa', function ($q) {
                $q->where('kelas_id', $this->selectedKelasId);
            });
        }
        if (!empty($this->selectedTanggal)) {
            $query->where('tanggal_penilaian', \Carbon\Carbon::parse($this->selectedTanggal)->toDateString());
        }

        $penilaians = $query->orderByDesc('tanggal_penilaian')->paginate($this->perPage);

        return view('livewire.penilaian.riwayat', [
            'penilaians' => $penilaians,
            'kelasList' => $kelasList,
            'siswas' => $siswas,
            'kegiatans' => $kegiatans,
        ]);
    }
}
