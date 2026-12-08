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
        $allowedKelasIds = Kelas::authorizedIdsFor(\Illuminate\Support\Facades\Auth::user());

        $kelasQuery = Kelas::select(['id', 'nama_kelas'])->orderBy('nama_kelas');
        $siswaQuery = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])->orderBy('nama_lengkap');
        $kegiatanQuery = Kegiatan::select(['id', 'nama_kegiatan', 'kelas_id'])->orderBy('nama_kegiatan');
        $query = PenilaianSiswa::with(['siswa.kelasModel', 'kegiatan.kategori', 'guru']);

        if ($allowedKelasIds !== null) {
            $safeIds = empty($allowedKelasIds) ? [-1] : $allowedKelasIds;
            $kelasQuery->whereIn('id', $safeIds);
            $siswaQuery->whereIn('kelas_id', $safeIds);
            $kegiatanQuery->whereIn('kelas_id', $safeIds);
            $query->whereHas('kegiatan', fn ($q) => $q->whereIn('kelas_id', $safeIds));
        }

        $kelasList = $kelasQuery->get();
        $siswas = $siswaQuery->get();
        $kegiatans = $kegiatanQuery->get();

        if (!empty($this->selectedSiswaId)) {
            $query->where('siswa_id', (int) $this->selectedSiswaId);
        }
        if (!empty($this->selectedKegiatanId)) {
            $query->where('kegiatan_id', (int) $this->selectedKegiatanId);
        }
        if (!empty($this->selectedKelasId)) {
            $reqKelasId = (int) $this->selectedKelasId;
            if ($allowedKelasIds === null || in_array($reqKelasId, $allowedKelasIds, true)) {
                $query->whereHas('kegiatan', function ($q) use ($reqKelasId) {
                    $q->where('kelas_id', $reqKelasId);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        if (!empty($this->selectedTanggal)) {
            try {
                $parsedTanggal = \Carbon\Carbon::parse($this->selectedTanggal)->toDateString();
                $this->resetErrorBag('selectedTanggal');
                $query->where('tanggal_penilaian', $parsedTanggal);
            } catch (\Throwable) {
                $this->addError('selectedTanggal', 'Format filter tanggal tidak valid. Menampilkan seluruh tanggal.');
                session()->flash('error', 'Format filter tanggal tidak valid.');
            }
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
