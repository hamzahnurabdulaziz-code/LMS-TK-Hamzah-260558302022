<?php

namespace App\Livewire\TahunAjaran;

use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Livewire\Component;

class Index extends Component
{
    public function activate(int $id)
    {
        $ta = TahunAjaran::findOrFail($id);

        TahunAjaran::where('status', 'aktif')->update(['status' => 'arsip']);
        $ta->status = 'aktif';
        $ta->save();

        AuditLog::log('update', 'tahun_ajarans', $ta->id, "Mengaktifkan tahun ajaran: {$ta->nama}");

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
