<?php

namespace App\Livewire\Kegiatan;

use App\Models\Kegiatan;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Show extends Component
{
    public Kegiatan $kegiatan;

    public function mount(Kegiatan $kegiatan): void
    {
        Gate::authorize('view', $kegiatan);
        $kegiatan->load(['kategori', 'guru', 'kelas', 'tahunAjaran', 'penilaians.siswa']);
        $this->kegiatan = $kegiatan;
    }

    public function render()
    {
        return view('livewire.kegiatan.show', [
            'kegiatan' => $this->kegiatan,
        ]);
    }
}
