<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public int $siswaId;

    public function mount(Siswa $siswa)
    {
        \Illuminate\Support\Facades\Gate::authorize('view', $siswa);
        $this->siswaId = $siswa->id;
    }

    public function render()
    {
        $siswa = Siswa::with(['kelasModel.waliKelas'])->findOrFail($this->siswaId);
        return view('livewire.siswa.show', [
            'siswa' => $siswa,
        ]);
    }
}
