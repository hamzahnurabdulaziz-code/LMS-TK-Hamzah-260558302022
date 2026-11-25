<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use Livewire\Component;

class Show extends Component
{
    public int $siswaId;

    public function mount(Siswa $siswa)
    {
        $this->siswaId = $siswa->id;
    }

    public function render()
    {
        $siswa = Siswa::with(['kelasModel', 'walis', 'absensis', 'perkembangans.guru'])->findOrFail($this->siswaId);
        return view('livewire.siswa.show', [
            'siswa' => $siswa,
        ]);
    }
}
