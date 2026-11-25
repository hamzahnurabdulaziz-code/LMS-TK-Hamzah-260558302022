<?php

namespace App\Livewire\Perkembangan;

use App\Models\Siswa;
use App\Models\Guru;
use App\Models\PerkembanganSiswa;
use App\Models\AuditLog;
use Livewire\Component;

class Edit extends Component
{
    public PerkembanganSiswa $perkembangan;
    public string $siswaId = '';
    public string $tanggal = '';
    public string $aspekPerkembangan = '';
    public ?string $guruId = null;
    public string $catatan = '';
    public string $rekomendasi = '';

    public array $aspekList = [
        'Nilai Agama dan Moral',
        'Fisik Motorik',
        'Kognitif',
        'Bahasa',
        'Sosial Emosional',
        'Seni',
    ];

    public function mount(PerkembanganSiswa $perkembangan): void
    {
        $this->perkembangan = $perkembangan;
        $this->siswaId = (string) $perkembangan->siswa_id;
        $this->tanggal = $perkembangan->tanggal ? $perkembangan->tanggal->format('Y-m-d') : date('Y-m-d');
        $this->aspekPerkembangan = $perkembangan->aspek_perkembangan;
        $this->guruId = $perkembangan->guru_id ? (string) $perkembangan->guru_id : null;
        $this->catatan = $perkembangan->catatan;
        $this->rekomendasi = (string) ($perkembangan->rekomendasi ?? '');
    }

    public function save()
    {
        $this->validate([
            'siswaId' => 'required|exists:siswas,id',
            'tanggal' => 'required|date',
            'aspekPerkembangan' => 'required|string',
            'catatan' => 'required|string',
            'rekomendasi' => 'nullable|string',
            'guruId' => 'nullable|exists:gurus,id',
        ]);

        $this->perkembangan->update([
            'siswa_id' => $this->siswaId,
            'guru_id' => $this->guruId,
            'tanggal' => $this->tanggal,
            'aspek_perkembangan' => $this->aspekPerkembangan,
            'catatan' => $this->catatan,
            'rekomendasi' => $this->rekomendasi ?: null,
        ]);

        AuditLog::log('update', 'perkembangan_siswas', $this->perkembangan->id, "Memperbarui observasi perkembangan siswa ID: {$this->siswaId}");

        session()->flash('success', 'Catatan observasi perkembangan berhasil diperbarui!');
        return redirect()->route('perkembangan.index');
    }

    public function render()
    {
        return view('livewire.perkembangan.edit', [
            'siswas' => Siswa::with('kelasModel')->orderBy('nama_lengkap')->get(),
            'gurus' => Guru::orderBy('nama_lengkap')->get(),
        ]);
    }
}
