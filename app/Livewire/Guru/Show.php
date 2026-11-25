<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use Livewire\Component;

class Show extends Component
{
    public int $guruId;

    public function mount(Guru $guru)
    {
        $this->guruId = $guru->id;
    }

    public function render()
    {
        $guru = Guru::with(['user', 'kelasAmpuan', 'perkembangans.siswa'])->findOrFail($this->guruId);

        return view('livewire.guru.show', [
            'guru' => $guru,
        ]);
    }
}
