<?php

namespace App\Livewire\Perkembangan;

use App\Models\Siswa;
use App\Models\Guru;
use App\Models\PerkembanganSiswa;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Edit extends Component
{
    #[Locked]
    public PerkembanganSiswa $perkembangan;
    public string $siswaId = '';
    public string $tanggal = '';
    public string $aspekPerkembangan = '';
    public ?string $guruId = null;
    public string $catatan = '';
    public string $rekomendasi = '';

    public array $aspekList = PerkembanganSiswa::ASPEK_LIST;

    public function mount(PerkembanganSiswa $perkembangan): void
    {
        $perkembangan->loadMissing('siswa.kelasModel');
        PerkembanganSiswa::authorizeClassAccess(Auth::user(), $perkembangan->siswa);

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
        $this->perkembangan->loadMissing('siswa.kelasModel');
        PerkembanganSiswa::authorizeClassAccess(Auth::user(), $this->perkembangan->siswa);

        $this->validate([
            'siswaId' => 'required|exists:siswas,id',
            'tanggal' => 'required|date',
            'aspekPerkembangan' => 'required|string|max:120',
            'catatan' => 'required|string',
            'rekomendasi' => 'nullable|string',
            'guruId' => 'nullable|exists:gurus,id',
        ]);

        $targetSiswa = Siswa::with('kelasModel')->findOrFail($this->siswaId);
        PerkembanganSiswa::authorizeClassAccess(Auth::user(), $targetSiswa);

        $guruIdToSave = Auth::user()?->isAdmin()
            ? $this->guruId
            : (Auth::user()?->guru?->id ?? $this->perkembangan->guru_id);

        $siswaKelasId = $this->perkembangan->siswa_kelas_id;
        if ((int) $this->siswaId !== (int) $this->perkembangan->siswa_id || empty($siswaKelasId)) {
            $siswaKelasId = \App\Models\SiswaKelas::where('siswa_id', $this->siswaId)->where('status', 'aktif')->latest()->value('id');
        }

        $this->perkembangan->update([
            'siswa_id' => $this->siswaId,
            'siswa_kelas_id' => $siswaKelasId,
            'guru_id' => $guruIdToSave,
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
        $allowedKelasIds = \App\Models\Kelas::authorizedIdsFor(Auth::user());
        $siswaQuery = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
            ->with('kelasModel:id,nama_kelas')
            ->orderBy('nama_lengkap');
        if ($allowedKelasIds !== null) {
            $siswaQuery->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }

        return view('livewire.perkembangan.edit', [
            'siswas' => $siswaQuery->get(),
            'gurus' => Guru::select(['id', 'nama_lengkap', 'nip', 'jabatan'])->orderBy('nama_lengkap')->get(),
        ]);
    }
}
