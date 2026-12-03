<?php

namespace App\Livewire\Kelas;

use App\Models\Kelas;
use Livewire\Component;

class Show extends Component
{
    public int $kelasId;

    public function mount($kelas = null, $kela = null)
    {
        $target = $kelas ?? $kela ?? request()->route('kelas') ?? request()->route('kela');
        if ($target instanceof Kelas) {
            $this->kelasId = $target->id;
        } elseif (is_numeric($target)) {
            $this->kelasId = (int) $target;
        } else {
            $this->kelasId = Kelas::firstOrFail()->id;
        }
    }

    public function render()
    {
        $kelas = Kelas::with(['waliKelas', 'tahunAjaran', 'siswas' => fn ($q) => $q->orderBy('nama_lengkap')])
            ->withCount(['siswas', 'kegiatans'])
            ->findOrFail($this->kelasId);

        return view('livewire.kelas.show', [
            'kelas' => $kelas,
        ]);
    }
}
