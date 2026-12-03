<?php

namespace App\Livewire\Dashboard;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Pengumuman;
use App\Models\PerkembanganSiswa;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Notifikasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AdminDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();

        $guruStats = Guru::selectRaw('COUNT(*) as total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as aktif')->first();
        $totalGuru = (int) ($guruStats->total ?? 0);
        $guruAktif = (int) ($guruStats->aktif ?? 0);

        $siswaStats = Siswa::leftJoin('kelas', 'siswas.kelas_id', '=', 'kelas.id')
            ->selectRaw("
                COUNT(siswas.id) as total,
                SUM(CASE WHEN siswas.status = 'aktif' THEN 1 ELSE 0 END) as aktif,
                SUM(CASE WHEN kelas.tingkat = 'TK-A' OR kelas.nama_kelas LIKE '%TK-A%' OR siswas.kelas LIKE '%TK-A%' THEN 1 ELSE 0 END) as tka,
                SUM(CASE WHEN kelas.tingkat = 'TK-B' OR kelas.nama_kelas LIKE '%TK-B%' OR siswas.kelas LIKE '%TK-B%' THEN 1 ELSE 0 END) as tkb
            ")
            ->first();
        $totalSiswa = (int) ($siswaStats->total ?? 0);
        $siswaAktif = (int) ($siswaStats->aktif ?? 0);
        $siswaTKA = (int) ($siswaStats->tka ?? 0);
        $siswaTKB = (int) ($siswaStats->tkb ?? 0);

        $totalPengumuman = Pengumuman::count();
        $totalPerkembangan = PerkembanganSiswa::count();

        $recentGurus = Guru::latest()->take(5)->get();
        $recentSiswas = Siswa::with('kelasModel')->latest()->take(5)->get();
        $recentPerkembangan = PerkembanganSiswa::with(['siswa', 'guru'])->latest()->take(4)->get();
        $recentPengumuman = Pengumuman::latest('tanggal_publish')->take(3)->get();
        $upcomingJadwal = Jadwal::where('tanggal', '>=', now()->toDateString())->orderBy('tanggal')->take(3)->get();

        // Statistik Kehadiran Hari Ini (1 query agregasi)
        $today = Carbon::today()->toDateString();
        $todayStats = Absensi::where('tanggal', $today)
            ->selectRaw("
                SUM(CASE WHEN status_hadir = 'hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status_hadir = 'izin' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status_hadir IN ('alpa', 'alpha') THEN 1 ELSE 0 END) as alpa,
                SUM(CASE WHEN status_hadir = 'sakit' THEN 1 ELSE 0 END) as sakit
            ")
            ->first();
        $hadirToday = (int) ($todayStats->hadir ?? 0);
        $izinToday = (int) ($todayStats->izin ?? 0);
        $alpaToday = (int) ($todayStats->alpa ?? 0);
        $sakitToday = (int) ($todayStats->sakit ?? 0);
        $alpaSiswasToday = Absensi::where('tanggal', $today)
            ->whereIn('status_hadir', ['alpa', 'alpha'])
            ->with('siswa.kelasModel')
            ->get();

        // Surat Izin & Sakit Santri Terkini
        $guruId = $user?->guru?->id;
        $suratIzinMasukToday = Notifikasi::where('tipe', 'izin_sakit')
            ->where(function ($q) use ($user, $guruId) {
                if ($user) {
                    $q->where('user_id', $user->id);
                }
                if ($guruId) {
                    $q->orWhere('guru_id', $guruId);
                }
            })
            ->latest()
            ->take(6)
            ->get();

        return view('livewire.dashboard.admin-dashboard', [
            'totalGuru' => $totalGuru,
            'totalSiswa' => $totalSiswa,
            'totalPengumuman' => $totalPengumuman,
            'totalPerkembangan' => $totalPerkembangan,
            'guruAktif' => $guruAktif,
            'siswaAktif' => $siswaAktif,
            'siswaTKA' => $siswaTKA,
            'siswaTKB' => $siswaTKB,
            'recentGurus' => $recentGurus,
            'recentSiswas' => $recentSiswas,
            'recentPerkembangan' => $recentPerkembangan,
            'recentPengumuman' => $recentPengumuman,
            'upcomingJadwal' => $upcomingJadwal,
            'hadirToday' => $hadirToday,
            'izinToday' => $izinToday,
            'alpaToday' => $alpaToday,
            'sakitToday' => $sakitToday,
            'alpaSiswasToday' => $alpaSiswasToday,
            'today' => $today,
            'suratIzinMasukToday' => $suratIzinMasukToday,
        ]);
    }
}
