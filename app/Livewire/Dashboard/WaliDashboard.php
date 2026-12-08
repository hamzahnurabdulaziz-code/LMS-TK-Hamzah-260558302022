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
        $anakList = $wali ? $wali->siswas()->with(['kelasModel.waliKelas'])->get() : collect();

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

            $rekapAbsensi = Absensi::where('siswa_id', $selectedAnak->id)
                ->selectRaw("
                    SUM(CASE WHEN status_hadir = 'hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN status_hadir = 'izin' THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN status_hadir IN ('alpa', 'alpha') THEN 1 ELSE 0 END) as alpa,
                    SUM(CASE WHEN status_hadir = 'sakit' THEN 1 ELSE 0 END) as sakit
                ")
                ->first();

            $statsAbsensi = [
                'hadir' => (int) ($rekapAbsensi->hadir ?? 0),
                'izin' => (int) ($rekapAbsensi->izin ?? 0),
                'alpa' => (int) ($rekapAbsensi->alpa ?? 0),
                'sakit' => (int) ($rekapAbsensi->sakit ?? 0),
            ];

            $todayAbsensi = Absensi::where('siswa_id', $selectedAnak->id)
                ->where('tanggal', Carbon::today()->toDateString())
                ->first();
        }

        $pengumumanQuery = Pengumuman::with(['kelas', 'kelasTargets']);
        app(\App\Services\PengumumanService::class)->filterForUser($pengumumanQuery, $user);
        $pengumumans = $pengumumanQuery->where('status', 'published')->where('is_active', true)->latest('tanggal_publish')->take(5)->get();
        $childClassIds = $anakList->pluck('kelas_id')->filter()->unique()->values()->all();
        $jadwals = Jadwal::where('is_published', true)
            ->where('tanggal', '>=', Carbon::today()->toDateString())
            ->where(function ($q) use ($childClassIds) {
                $q->whereNull('kelas_id');
                if (!empty($childClassIds)) {
                    $q->orWhereIn('kelas_id', $childClassIds);
                }
            })
            ->orderBy('tanggal')
            ->take(5)
            ->get();
        $notifQuery = $user ? \App\Models\Notifikasi::ownedBy($user) : null;
        $notifikasis = $notifQuery ? (clone $notifQuery)->latest()->take(5)->get() : collect();
        $unreadNotifCount = $notifQuery ? (clone $notifQuery)->whereNull('dibaca_pada')->count() : 0;
        $pendingCount = $wali ? $wali->pendingSiswaLinks()->count() : 0;

        return view('livewire.dashboard.wali-dashboard', [
            'wali' => $wali,
            'anakList' => $anakList,
            'pendingCount' => $pendingCount,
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
