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

        $siswas = collect();
        $rapors = collect();

        if (!empty($this->kelasId)) {
            $kelasIdInt = (int) $this->kelasId;
            $taIdInt = !empty($this->tahunAjaranId) ? (int) $this->tahunAjaranId : null;

            $query = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])->where(function ($q) use ($kelasIdInt, $taIdInt) {
                $q->where('kelas_id', $kelasIdInt)
                    ->orWhereHas('siswaKelas', function ($sk) use ($kelasIdInt, $taIdInt) {
                        $sk->where('kelas_id', $kelasIdInt)
                            ->whereIn('status', ['aktif', 'selesai', 'lulus'])
                            ->when($taIdInt, fn ($t) => $t->where('tahun_ajaran_id', $taIdInt));
                    });
            });

            if (!empty($this->search)) {
                $query->where('nama_lengkap', 'like', '%' . $this->search . '%');
            }

            $siswas = $query->orderBy('nama_lengkap')->get();

            if (!empty($this->tahunAjaranId)) {
                $semesterVariants = match ((string) $this->semester) {
                    '1', 'ganjil', 'Ganjil' => ['1', 'ganjil', 'Ganjil'],
                    '2', 'genap', 'Genap' => ['2', 'genap', 'Genap'],
                    default => [(string) $this->semester],
                };

                $rapors = RaporSiswa::where('kelas_id', (int) $this->kelasId)
                    ->where('tahun_ajaran_id', (int) $this->tahunAjaranId)
                    ->whereIn('semester', $semesterVariants)
                    ->get()
                    ->keyBy('siswa_id');
            }
        }

        return view('livewire.rapor.index', [
            'kelasList' => $kelasList,
            'tahunAjarans' => $tahunAjarans,
            'siswas' => $siswas,
            'rapors' => $rapors,
        ]);
    }
}
