<?php

namespace App\Livewire\Wali;

use App\Models\Wali;
use App\Models\Absensi as AbsensiModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Absensi extends Component
{
    use WithPagination;

    public ?string $selectedAnakId = null;

    protected $queryString = [
        'selectedAnakId' => ['except' => '', 'as' => 'id'],
    ];

    public function mount(?string $selectedAnakId = null): void
    {
        $this->selectedAnakId = $selectedAnakId ?? request('id');
        $this->checkAuthorization();
    }

    protected function checkAuthorization(): void
    {
        $user = Auth::user();
        if ($this->selectedAnakId && $user?->isWaliMurid()) {
            $wali = $user->wali;
            $owns = $wali ? $wali->siswas()->where('siswas.id', (int) $this->selectedAnakId)->exists() : false;
            if (!$owns) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat absensi santri ini.');
            }
        }
    }

    public function render()
    {
        $this->checkAuthorization();
        $user = Auth::user();
        $wali = $user?->wali;
        $anakList = $wali
            ? $wali->siswas()->with('kelasModel')->get()
            : ($user?->isAdmin() ? \App\Models\Siswa::where('status', 'aktif')->with('kelasModel')->orderBy('nama_lengkap')->limit(30)->get() : collect());

        if ($this->selectedAnakId) {
            $selectedAnak = $anakList->firstWhere('id', (int) $this->selectedAnakId);
        } else {
            $selectedAnak = $anakList->first();
        }

        $absensis = collect();
        $stats = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];
        $todayAbsensi = null;

        if ($selectedAnak) {
            $absensis = AbsensiModel::where('siswa_id', $selectedAnak->id)->latest('tanggal')->paginate(15);
            $rekap = AbsensiModel::where('siswa_id', $selectedAnak->id)
                ->selectRaw("
                    SUM(CASE WHEN status_hadir = 'hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN status_hadir = 'izin' THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN status_hadir IN ('alpa', 'alpha') THEN 1 ELSE 0 END) as alpa,
                    SUM(CASE WHEN status_hadir = 'sakit' THEN 1 ELSE 0 END) as sakit
                ")
                ->first();

            $stats = [
                'hadir' => (int) ($rekap->hadir ?? 0),
                'izin' => (int) ($rekap->izin ?? 0),
                'alpa' => (int) ($rekap->alpa ?? 0),
                'sakit' => (int) ($rekap->sakit ?? 0),
            ];
            $todayAbsensi = AbsensiModel::where('siswa_id', $selectedAnak->id)
                ->where('tanggal', Carbon::today()->toDateString())
                ->first();
        }

        return view('livewire.wali.absensi', [
            'wali' => $wali,
            'anakList' => $anakList,
            'selectedAnak' => $selectedAnak,
            'absensis' => $absensis,
            'stats' => $stats,
            'todayAbsensi' => $todayAbsensi,
        ]);
    }
}
