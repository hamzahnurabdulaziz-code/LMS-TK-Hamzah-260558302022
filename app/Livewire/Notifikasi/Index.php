<?php

namespace App\Livewire\Notifikasi;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public function markAsRead(int $id)
    {
        $user = Auth::user();
        $notif = $user?->wali?->notifikasis()->find($id);
        if ($notif && empty($notif->dibaca_pada)) {
            $notif->update(['dibaca_pada' => now()]);
        }
    }

    public function markAllRead()
    {
        $user = Auth::user();
        if ($user?->wali) {
            $user->wali->notifikasis()->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);
        }
    }

    public function render()
    {
        $user = Auth::user();
        $wali = $user?->wali;
        $notifikasis = $wali ? $wali->notifikasis()->latest()->paginate(10) : collect();

        return view('livewire.notifikasi.index', [
            'notifikasis' => $notifikasis,
        ]);
    }
}
