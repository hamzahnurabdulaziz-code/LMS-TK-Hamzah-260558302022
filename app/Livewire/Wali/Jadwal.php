<?php

namespace App\Livewire\Wali;

use Livewire\Component;

class Jadwal extends Component
{
    public function render()
    {
        return view('livewire.wali.jadwal', [
            'jadwals' => \App\Models\Jadwal::orderBy('tanggal')->limit(100)->get(),
        ]);
    }
}
