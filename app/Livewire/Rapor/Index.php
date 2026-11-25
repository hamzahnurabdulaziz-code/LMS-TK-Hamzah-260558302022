<?php

namespace App\Livewire\Rapor;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Siswa;
use App\Models\RaporSiswa;
use Livewire\Component;

class Index extends Component
{
    public string $kelasId = '';
    public string $tahunAjaranId = '';
    public string $semester = '1';
    public string $search = '';

    public function mount()
    {
        $taAktif = TahunAjaran::active() ?? TahunAjaran::latest()->first();
        $this->tahunAjaranId = (string) ($taAktif?->id ?? '');

        $firstKelas = Kelas::orderBy('nama_kelas')->first();
        $this->kelasId = (string) ($firstKelas?->id ?? '');
    }

    public function render()
    {
        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();

        $query = Siswa::query();

        if (!empty($this->kelasId)) {
            $query->where('kelas_id', $this->kelasId);
        }

        if (!empty($this->search)) {
            $query->where('nama_lengkap', 'like', '%' . $this->search . '%');
        }

        $siswas = $query->orderBy('nama_lengkap')->get();

        $rapors = RaporSiswa::where('kelas_id', $this->kelasId)
            ->where('tahun_ajaran_id', $this->tahunAjaranId)
            ->where('semester', (int) $this->semester)
            ->get()
            ->keyBy('siswa_id');

        return view('livewire.rapor.index', [
            'kelasList' => $kelasList,
            'tahunAjarans' => $tahunAjarans,
            'siswas' => $siswas,
            'rapors' => $rapors,
        ]);
    }
}
