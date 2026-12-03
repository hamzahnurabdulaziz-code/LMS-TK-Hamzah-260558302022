<?php

namespace App\Livewire\Wali;

use App\Models\Wali;
use App\Models\Siswa;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Anak extends Component
{
    #[Locked]
    public ?int $selectedAnakId = null;

    public function mount(?Wali $wali = null, $anakList = null, ?Siswa $selectedAnak = null): void
    {
        $user = Auth::user();
        $resolvedWali = $wali ?? $user?->wali;
        $list = $anakList ?? ($resolvedWali ? $resolvedWali->siswas()->select(['siswas.id'])->get() : collect());

        $reqId = request('id');
        if ($reqId !== null && $reqId !== '') {
            $found = $list->firstWhere('id', (int) $reqId);
            if (!$found && $user?->isWaliMurid()) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat data santri ini.');
            }
            $this->selectedAnakId = $found?->id;
        } else {
            $this->selectedAnakId = $selectedAnak?->id ?? $list->first()?->id;
        }
    }

    public function selectAnak(int $id): void
    {
        $wali = Auth::user()?->wali;
        if ($wali && $wali->siswas()->where('siswas.id', $id)->exists()) {
            $this->selectedAnakId = $id;
        }
    }

    public function render()
    {
        $wali = Auth::user()?->wali;
        $anakList = $wali ? $wali->siswas()->with(['kelasModel.waliKelas'])->get() : collect();
        $selectedAnak = $this->selectedAnakId
            ? $anakList->firstWhere('id', $this->selectedAnakId)
            : $anakList->first();

        return view('livewire.wali.anak', [
            'wali' => $wali,
            'anakList' => $anakList,
            'selectedAnak' => $selectedAnak,
        ]);
    }
}
