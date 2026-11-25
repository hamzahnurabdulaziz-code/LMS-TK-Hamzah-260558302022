<?php

namespace App\Livewire\Penilaian;

use App\Models\PenilaianSiswa;
use App\Models\AuditLog;
use Livewire\Component;

class Edit extends Component
{
    public int $penilaianId;
    public string $tanggalPenilaian = '';
    public string $skalaCapaian = '';
    public string $catatanGuru = '';
    public string $status = 'final';

    public function mount(PenilaianSiswa $penilaian)
    {
        $this->penilaianId = $penilaian->id;
        $this->tanggalPenilaian = $penilaian->tanggal_penilaian->toDateString();
        $this->skalaCapaian = (string) $penilaian->skala_capaian;
        $this->catatanGuru = (string) ($penilaian->catatan_guru ?? '');
        $this->status = (string) $penilaian->status;
    }

    public function save()
    {
        $this->validate([
            'tanggalPenilaian' => 'required|date',
            'skalaCapaian' => 'required|in:BB,MB,BSH,BSB',
            'catatanGuru' => 'nullable|string|max:1000',
            'status' => 'required|in:draft,final',
        ]);

        $penilaian = PenilaianSiswa::findOrFail($this->penilaianId);
        $penilaian->update([
            'tanggal_penilaian' => $this->tanggalPenilaian,
            'skala_capaian' => $this->skalaCapaian,
            'catatan_guru' => $this->catatanGuru,
            'status' => $this->status,
        ]);

        AuditLog::log('update', 'penilaian_siswas', $penilaian->id, "Mengoreksi penilaian santri {$penilaian->siswa?->nama_lengkap}");

        session()->flash('success', 'Penilaian perkembangan santri berhasil diperbarui!');
        return redirect()->route('penilaian.riwayat', ['siswa_id' => $penilaian->siswa_id]);
    }

    public function render()
    {
        $penilaian = PenilaianSiswa::with(['siswa', 'kegiatan'])->findOrFail($this->penilaianId);
        return view('livewire.penilaian.edit', [
            'penilaian' => $penilaian,
        ]);
    }
}
