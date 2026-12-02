<?php

namespace App\Livewire\TahunAjaran;

use App\Models\AuditLog;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Index extends Component
{
    public function activate(int $id)
    {
        $ta = DB::transaction(function () use ($id) {
            $ta = TahunAjaran::lockForUpdate()->findOrFail($id);
            Gate::authorize('update', $ta);

            TahunAjaran::where('id', '!=', $ta->id)
                ->where('status', 'aktif')
                ->update(['status' => 'arsip']);

            $ta->status = 'aktif';
            $ta->save();

            Cache::forget('tahun_ajaran_active');

            AuditLog::log('update', 'tahun_ajarans', $ta->id, "Mengaktifkan tahun ajaran: {$ta->nama}");

            return $ta;
        });

        session()->flash('success', "Tahun ajaran {$ta->nama} berhasil diaktifkan sebagai periode aktif!");
    }

    public function render()
    {
        $tahunAjarans = TahunAjaran::withCount(['kelas', 'siswaKelas'])
            ->orderByDesc('nama')
            ->get();

        return view('livewire.tahun-ajaran.index', [
            'tahunAjarans' => $tahunAjarans,
        ]);
    }
}
