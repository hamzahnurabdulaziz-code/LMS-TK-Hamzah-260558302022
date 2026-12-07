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

    public array $aspekList = PerkembanganSiswa::ASPEK_LIST;

    public function mount(?string $selectedSiswaId = null): void
    {
        $this->siswaId = $selectedSiswaId ?? (string) request('siswa_id', '');
        if ($this->siswaId !== '') {
            $siswa = Siswa::with('kelasModel')->find($this->siswaId);
            PerkembanganSiswa::authorizeClassAccess(Auth::user(), $siswa);
        }
        $this->tanggal = date('Y-m-d');
        $this->aspekPerkembangan = $this->aspekList[0] ?? '';
    }

    public function save()
    {
        $this->validate([
            'siswaId' => 'required|exists:siswas,id',
            'tanggal' => 'required|date',
            'aspekPerkembangan' => 'required|string|max:120',
            'catatan' => 'required|string',
            'rekomendasi' => 'nullable|string',
            'guruId' => 'nullable|exists:gurus,id',
        ]);

        $siswa = Siswa::with('kelasModel')->findOrFail($this->siswaId);
        PerkembanganSiswa::authorizeClassAccess(Auth::user(), $siswa);

        $guruIdToSave = Auth::user()?->isAdmin()
            ? ($this->guruId ?: (Auth::user()?->guru?->id ?? Guru::first()?->id))
            : Auth::user()?->guru?->id;

        $sk = \App\Models\SiswaKelas::where('siswa_id', $this->siswaId)->where('status', 'aktif')->latest()->first();

        $perkembangan = PerkembanganSiswa::create([
            'siswa_id' => $this->siswaId,
            'siswa_kelas_id' => $sk?->id,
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
        $allowedKelasIds = \App\Models\Kelas::authorizedIdsFor(Auth::user());
        $siswaQuery = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
            ->with('kelasModel:id,nama_kelas')
            ->orderBy('nama_lengkap');
        if ($allowedKelasIds !== null) {
            $siswaQuery->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }

        return view('livewire.perkembangan.create', [
            'siswas' => $siswaQuery->get(),
            'gurus' => Guru::select(['id', 'nama_lengkap', 'nip', 'jabatan'])->orderBy('nama_lengkap')->get(),
        ]);
    }
}
