<?php

namespace App\Livewire\Wali;

use Livewire\Component;

class Jadwal extends Component
{
    public function render()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $wali = $user?->wali;
        $query = \App\Models\Jadwal::with('kelas')
            ->where('is_published', true);

        if ($user && $user->isWaliMurid()) {
            $childClassIds = $wali
                ? $wali->siswas()->where('siswas.status', 'aktif')->pluck('siswas.kelas_id')->filter()->unique()->values()->all()
                : [];
            $query->where(function ($q) use ($childClassIds) {
                $q->whereNull('kelas_id');
                if (!empty($childClassIds)) {
                    $q->orWhereIn('kelas_id', $childClassIds);
                }
            });
        }

        return view('livewire.wali.jadwal', [
            'jadwals' => $query->orderBy('tanggal')->limit(100)->get(),
        ]);
    }
}
