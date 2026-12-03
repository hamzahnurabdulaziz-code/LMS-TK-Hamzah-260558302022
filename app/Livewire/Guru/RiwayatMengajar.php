<?php

namespace App\Livewire\Guru;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\RiwayatMengajarGuru;
use App\Models\TahunAjaran;
use App\Services\GuruManagementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RiwayatMengajar extends Component
{
    #[Locked]
    public int $guruId;
    public ?int $kelasId = null;
    public ?int $tahunAjaranId = null;
    public string $catatan = '';

    public function mount(Guru $guru): void
    {
        Gate::authorize('view', $guru);
        $this->guruId = $guru->id;
        $activeTa = TahunAjaran::active() ?? TahunAjaran::latest('id')->first();
        $this->tahunAjaranId = $activeTa?->id;
    }

    public function assignKelas(): void
    {
        Gate::authorize('assignWaliKelas', Guru::class);

        $this->validate([
            'kelasId' => ['required', 'integer', 'exists:kelas,id'],
            'tahunAjaranId' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $guru = Guru::findOrFail($this->guruId);

        try {
            app(GuruManagementService::class)->assignWaliKelas(
                $guru,
                (int) $this->kelasId,
                (int) $this->tahunAjaranId,
                $this->catatan,
                Auth::user()
            );
            $this->catatan = '';
            session()->flash('success', 'Penugasan wali kelas berhasil ditambahkan ke riwayat mengajar.');
        } catch (\InvalidArgumentException $e) {
            $this->addError('kelasId', $e->getMessage());
        }
    }

    public function markCompleted(int $riwayatId): void
    {
        Gate::authorize('assignWaliKelas', Guru::class);

        $riwayat = RiwayatMengajarGuru::where('guru_id', $this->guruId)->findOrFail($riwayatId);
        $riwayat->update([
            'status' => 'selesai',
            'tanggal_selesai' => now()->toDateString(),
        ]);

        if ($riwayat->kelas_id) {
            Kelas::where('id', $riwayat->kelas_id)
                ->where('wali_kelas_id', $this->guruId)
                ->update(['wali_kelas_id' => null]);
        }

        AuditLog::log(
            'update',
            'riwayat_mengajar_gurus',
            $riwayat->id,
            "Menandai selesai penugasan {$riwayat->nama_kelas} ({$riwayat->tahun_ajaran})",
            Auth::id()
        );

        session()->flash('success', 'Status penugasan pada riwayat telah diperbarui menjadi Selesai.');
    }

    public function render()
    {
        $guru = Guru::with(['kelasAmpuan.tahunAjaran'])->findOrFail($this->guruId);
        $riwayats = RiwayatMengajarGuru::with(['kelas', 'tahunAjaran'])
            ->where('guru_id', $this->guruId)
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $user = Auth::user();

        return view('livewire.guru.riwayat-mengajar', [
            'guru' => $guru,
            'riwayats' => $riwayats,
            'kelasOptions' => Kelas::select(['id', 'nama_kelas', 'tahun_ajaran_id'])->with('tahunAjaran:id,nama')->orderBy('nama_kelas')->get(),
            'tahunAjaranOptions' => TahunAjaran::select(['id', 'nama', 'status'])->orderByDesc('status')->orderByDesc('nama')->get(),
            'canManage' => $user ? $user->canManageTeachers() : false,
        ]);
    }
}
