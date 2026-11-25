<?php

namespace App\Livewire\Wali;

use Livewire\Component;

class Jadwal extends Component
{
    public $jadwals;

    public function mount($jadwals = null): void
    {
        $this->jadwals = $jadwals ?? \App\Models\Jadwal::orderBy('tanggal')->get();
    }

    public function render()
    {
        return view('livewire.wali.jadwal');
    }
}
