<?php

namespace App\Livewire\Wali;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Notifikasi extends Component
{
    use WithPagination;

    public function render()
    {
        $user = Auth::user();
        $wali = $user?->wali;
        $notifikasis = $wali ? $wali->notifikasis()->latest()->paginate(10) : collect();

        return view('livewire.wali.notifikasi', [
            'notifikasis' => $notifikasis,
        ]);
    }
}
