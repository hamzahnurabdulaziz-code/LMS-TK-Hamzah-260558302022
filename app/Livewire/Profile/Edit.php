<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Edit extends Component
{
    public function render()
    {
        return view('livewire.profile.edit', [
            'user' => Auth::user(),
        ]);
    }
}
