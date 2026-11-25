<?php

namespace App\Livewire\TahunAjaran;

use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Livewire\Component;

class Edit extends Component
{
    public TahunAjaran $tahunAjaran;
    public string $nama = '';
    public string $tanggalMulai = '';
    public string $tanggalSelesai = '';
    public string $status = 'aktif';

    public function mount(TahunAjaran $tahunAjaran): void
    {
        $this->tahunAjaran = $tahunAjaran;
        $this->nama = $tahunAjaran->nama;
        $this->tanggalMulai = $tahunAjaran->tanggal_mulai ? $tahunAjaran->tanggal_mulai->format('Y-m-d') : '';
        $this->tanggalSelesai = $tahunAjaran->tanggal_selesai ? $tahunAjaran->tanggal_selesai->format('Y-m-d') : '';
        $this->status = $tahunAjaran->status;
    }

    public function save()
    {
        $this->validate([
            'nama' => 'required|string|max:60|unique:tahun_ajarans,nama,' . $this->tahunAjaran->id,
            'status' => 'required|in:aktif,arsip,mendatang',
            'tanggalMulai' => 'nullable|date',
            'tanggalSelesai' => 'nullable|date|after_or_equal:tanggalMulai',
        ]);

        if ($this->status === 'aktif' && $this->tahunAjaran->status !== 'aktif') {
            TahunAjaran::where('status', 'aktif')->update(['status' => 'arsip']);
        }

        $this->tahunAjaran->update([
            'nama' => $this->nama,
            'status' => $this->status,
            'tanggal_mulai' => $this->tanggalMulai ?: null,
            'tanggal_selesai' => $this->tanggalSelesai ?: null,
        ]);

        AuditLog::log('update', 'tahun_ajarans', $this->tahunAjaran->id, "Memperbarui tahun ajaran: {$this->nama}");

        session()->flash('success', "Tahun ajaran {$this->nama} berhasil diperbarui!");
        return redirect()->route('tahun-ajaran.index');
    }

    public function render()
    {
        return view('livewire.tahun-ajaran.edit');
    }
}
