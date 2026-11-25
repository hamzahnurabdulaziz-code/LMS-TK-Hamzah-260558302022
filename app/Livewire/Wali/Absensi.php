<?php

namespace App\Livewire\Wali;

use App\Models\Wali;
use App\Models\Siswa;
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
        $anakList = $wali ? $wali->siswas()->with('kelasModel')->get() : collect();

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
            $stats = [
                'hadir' => AbsensiModel::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'hadir')->count(),
                'izin' => AbsensiModel::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'izin')->count(),
                'alpa' => AbsensiModel::where('siswa_id', $selectedAnak->id)->whereIn('status_hadir', ['alpa', 'alpha'])->count(),
                'sakit' => AbsensiModel::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'sakit')->count(),
            ];
            $todayAbsensi = AbsensiModel::where('siswa_id', $selectedAnak->id)->whereDate('tanggal', Carbon::today())->first();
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
