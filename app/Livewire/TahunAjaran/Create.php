<?php

namespace App\Livewire\TahunAjaran;

use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Livewire\Component;

class Create extends Component
{
    public string $nama = '';
    public string $tanggalMulai = '';
    public string $tanggalSelesai = '';
    public string $status = 'mendatang';

    public function mount(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('create', TahunAjaran::class);
    }

    public function save()
    {
        \Illuminate\Support\Facades\Gate::authorize('create', TahunAjaran::class);

        $this->validate([
            'nama' => 'required|string|max:60|unique:tahun_ajarans,nama',
            'status' => 'required|in:aktif,arsip,mendatang',
            'tanggalMulai' => 'nullable|date',
            'tanggalSelesai' => 'nullable|date|after_or_equal:tanggalMulai',
        ]);

        $ta = \Illuminate\Support\Facades\DB::transaction(function () {
            if ($this->status === 'aktif') {
                TahunAjaran::lockForUpdate()->where('status', 'aktif')->update(['status' => 'arsip']);
            }

            return TahunAjaran::create([
                'nama' => $this->nama,
                'status' => $this->status,
                'tanggal_mulai' => $this->tanggalMulai ?: null,
                'tanggal_selesai' => $this->tanggalSelesai ?: null,
            ]);
        });

        \Illuminate\Support\Facades\Cache::forget('tahun_ajaran_active');
        AuditLog::log('create', 'tahun_ajarans', $ta->id, "Menambahkan tahun ajaran baru: {$ta->nama}");

        session()->flash('success', "Tahun ajaran {$ta->nama} berhasil ditambahkan!");
        return redirect()->route('tahun-ajaran.index');
    }

    public function render()
    {
        return view('livewire.tahun-ajaran.create');
    }
}
