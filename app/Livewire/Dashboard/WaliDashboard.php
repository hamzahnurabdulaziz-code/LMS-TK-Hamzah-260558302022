<?php

namespace App\Livewire\Dashboard;

use App\Models\PerkembanganSiswa;
use App\Models\Absensi;
use App\Models\Pengumuman;
use App\Models\Jadwal;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class WaliDashboard extends Component
{
    public ?int $selectedAnakId = null;

    public function mount()
    {
        $user = Auth::user();
        $wali = $user?->wali;
        if ($wali) {
            $first = $wali->siswas()->first();
            $this->selectedAnakId = $first?->id;
        }
    }

    public function selectAnak(int $id)
    {
        $wali = Auth::user()?->wali;
        if ($wali && $wali->siswas()->where('siswas.id', $id)->exists()) {
            $this->selectedAnakId = $id;
        }
    }

    public function render()
    {
        $user = Auth::user();
        $wali = $user?->wali;
        $anakList = $wali ? $wali->siswas()->with(['kelasModel', 'perkembangans.guru', 'absensis'])->get() : collect();

        $selectedAnak = $this->selectedAnakId
            ? $anakList->firstWhere('id', $this->selectedAnakId)
            : $anakList->first();

        $recentPerkembangan = collect();
        $recentAbsensi = collect();
        $statsAbsensi = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];
        $todayAbsensi = null;

        if ($selectedAnak) {
            $recentPerkembangan = PerkembanganSiswa::where('siswa_id', $selectedAnak->id)
                ->where('status_bagikan', 'sudah_dibagikan')
                ->with('guru')
                ->latest('tanggal')
                ->take(5)
                ->get();

            $recentAbsensi = Absensi::where('siswa_id', $selectedAnak->id)
                ->latest('tanggal')
                ->take(10)
                ->get();

            $statsAbsensi = [
                'hadir' => Absensi::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'hadir')->count(),
                'izin' => Absensi::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'izin')->count(),
                'alpa' => Absensi::where('siswa_id', $selectedAnak->id)->whereIn('status_hadir', ['alpa', 'alpha'])->count(),
                'sakit' => Absensi::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'sakit')->count(),
            ];

            $todayAbsensi = Absensi::where('siswa_id', $selectedAnak->id)
                ->where('tanggal', Carbon::today()->toDateString())
                ->first();
        }

        $pengumumanQuery = Pengumuman::with(['kelas', 'kelasTargets']);
        app(\App\Services\PengumumanService::class)->filterForUser($pengumumanQuery, $user);
        $pengumumans = $pengumumanQuery->where('is_active', true)->latest('tanggal_publish')->take(5)->get();
        $jadwals = Jadwal::orderBy('tanggal')->take(5)->get();
        $notifikasis = $wali ? $wali->notifikasis()->latest()->take(5)->get() : collect();
        $unreadNotifCount = $wali ? $wali->notifikasis()->whereNull('dibaca_pada')->count() : 0;

        return view('livewire.dashboard.wali-dashboard', [
            'wali' => $wali,
            'anakList' => $anakList,
            'selectedAnak' => $selectedAnak,
            'recentPerkembangan' => $recentPerkembangan,
            'recentAbsensi' => $recentAbsensi,
            'statsAbsensi' => $statsAbsensi,
            'todayAbsensi' => $todayAbsensi,
            'pengumumans' => $pengumumans,
            'jadwals' => $jadwals,
            'notifikasis' => $notifikasis,
            'unreadNotifCount' => $unreadNotifCount,
        ]);
    }
}
