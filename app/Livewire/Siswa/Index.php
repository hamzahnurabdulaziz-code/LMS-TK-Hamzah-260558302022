<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use App\Models\Kelas;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $kelasId = '';
    public string $statusFilter = '';
    public int $perPage = 10;

    protected $queryString = [
        'search' => ['except' => ''],
        'kelasId' => ['except' => ''],
        'statusFilter' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingKelasId()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function delete(int $siswaId)
    {
        $siswa = Siswa::findOrFail($siswaId);
        $nama = $siswa->nama_lengkap;
        $nis = $siswa->nis;
        $fotoPath = $siswa->foto_profil ?: $siswa->foto;

        $siswa->delete();

        if ($fotoPath && !\Illuminate\Support\Str::startsWith($fotoPath, ['http://', 'https://']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoPath)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($fotoPath);
        }

        \App\Models\AuditLog::log('delete', 'siswas', $siswaId, "Menghapus data santri: {$nama} (NIS: {$nis})");
        session()->flash('success', "Data santri {$nama} berhasil dihapus.");
    }

    public function render()
    {
        $query = Siswa::with('kelasModel');

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('nama_lengkap', 'like', '%' . $this->search . '%')
                  ->orWhere('nis', 'like', '%' . $this->search . '%')
                  ->orWhere('nik', 'like', '%' . $this->search . '%');
            });
        }

        if (!empty($this->kelasId)) {
            $query->where('kelas_id', $this->kelasId);
        }

        if (!empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        $siswas = $query->orderBy('nama_lengkap')->paginate($this->perPage);
        $kelasList = Kelas::orderBy('nama_kelas')->get();

        $totalSiswa = Siswa::count();
        $totalAktif = Siswa::where('status', 'aktif')->count();
        $totalTKA = Siswa::where(function ($q) {
            $q->where('kelas', 'like', '%TK-A%')
              ->orWhereHas('kelasModel', function ($qk) {
                  $qk->where('nama_kelas', 'like', '%TK-A%');
              });
        })->count();
        $totalTKB = Siswa::where(function ($q) {
            $q->where('kelas', 'like', '%TK-B%')
              ->orWhereHas('kelasModel', function ($qk) {
                  $qk->where('nama_kelas', 'like', '%TK-B%');
              });
        })->count();

        return view('livewire.siswa.index', [
            'siswas' => $siswas,
            'kelasList' => $kelasList,
            'totalSiswa' => $totalSiswa,
            'totalAktif' => $totalAktif,
            'totalTKA' => $totalTKA,
            'totalTKB' => $totalTKB,
        ]);
    }
}
