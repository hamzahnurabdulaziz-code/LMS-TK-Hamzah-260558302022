<?php

namespace App\Livewire\Perkembangan;

use App\Models\Siswa;
use App\Models\Guru;
use App\Models\PerkembanganSiswa;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Create extends Component
{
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

    public function mount(?string $selectedSiswaId = null): void
    {
        $this->siswaId = $selectedSiswaId ?? (string) request('siswa_id', '');
        $this->tanggal = date('Y-m-d');
        $this->aspekPerkembangan = $this->aspekList[0] ?? '';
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

        $guruIdToSave = $this->guruId ?: (Auth::user()?->guru?->id ?? Guru::first()?->id);

        $perkembangan = PerkembanganSiswa::create([
            'siswa_id' => $this->siswaId,
            'guru_id' => $guruIdToSave,
            'tanggal' => $this->tanggal,
            'aspek_perkembangan' => $this->aspekPerkembangan,
            'catatan' => $this->catatan,
            'rekomendasi' => $this->rekomendasi ?: null,
        ]);

        AuditLog::log('create', 'perkembangan_siswas', $perkembangan->id, "Mencatat observasi perkembangan siswa ID: {$this->siswaId}");

        session()->flash('success', 'Catatan observasi perkembangan berhasil disimpan!');
        return redirect()->route('perkembangan.index');
    }

    public function render()
    {
        return view('livewire.perkembangan.create', [
            'siswas' => Siswa::with('kelasModel')->orderBy('nama_lengkap')->get(),
            'gurus' => Guru::orderBy('nama_lengkap')->get(),
        ]);
    }
}
