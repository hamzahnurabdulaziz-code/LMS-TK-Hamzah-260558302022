<?php

namespace App\Livewire\Wali;

use App\Models\Pengumuman as PengumumanModel;
use App\Services\PengumumanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Pengumuman extends Component
{
    use WithPagination;

    public function render(PengumumanService $service)
    {
        $user = Auth::user();
        $query = PengumumanModel::with(['user', 'kelas', 'kelasTargets', 'tahunAjaran']);

        $service->filterForUser($query, $user);

        $pengumumans = $query->orderBy('tanggal_publish', 'desc')
                             ->orderBy('id', 'desc')
                             ->paginate(6);

        $unreadPengumumanIds = [];
        if ($user && $user->isWaliMurid() && $user->wali) {
            $unreadPengumumanIds = $user->wali->notifikasis()
                ->whereNull('dibaca_pada')
                ->pluck('pengumuman_id')
                ->filter()
                ->toArray();
        }

        return view('livewire.wali.pengumuman', [
            'pengumumans' => $pengumumans,
            'unreadPengumumanIds' => $unreadPengumumanIds,
        ]);
    }
}
