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

        $totalGuru = Guru::count();
        $totalSiswa = Siswa::count();
        $totalPengumuman = Pengumuman::count();
        $totalPerkembangan = PerkembanganSiswa::count();

        $guruAktif = Guru::where('is_active', true)->count();
        $siswaAktif = Siswa::where('status', 'aktif')->count();
        $siswaTKA = Siswa::where(function ($q) {
            $q->where('kelas', 'like', '%TK-A%')
              ->orWhereHas('kelasModel', function ($qk) {
                  $qk->where('nama_kelas', 'like', '%TK-A%');
              });
        })->count();
        $siswaTKB = Siswa::where(function ($q) {
            $q->where('kelas', 'like', '%TK-B%')
              ->orWhereHas('kelasModel', function ($qk) {
                  $qk->where('nama_kelas', 'like', '%TK-B%');
              });
        })->count();

        $recentGurus = Guru::latest()->take(5)->get();
        $recentSiswas = Siswa::with('kelasModel')->latest()->take(5)->get();
        $recentPerkembangan = PerkembanganSiswa::with(['siswa', 'guru'])->latest()->take(4)->get();
        $recentPengumuman = Pengumuman::latest('tanggal_publish')->take(3)->get();
        $upcomingJadwal = Jadwal::where('tanggal', '>=', now()->toDateString())->orderBy('tanggal')->take(3)->get();

        // Statistik Kehadiran Hari Ini
        $today = Carbon::today()->toDateString();
        $hadirToday = Absensi::where('tanggal', $today)->where('status_hadir', 'hadir')->count();
        $izinToday = Absensi::where('tanggal', $today)->where('status_hadir', 'izin')->count();
        $alpaToday = Absensi::where('tanggal', $today)->whereIn('status_hadir', ['alpa', 'alpha'])->count();
        $sakitToday = Absensi::where('tanggal', $today)->where('status_hadir', 'sakit')->count();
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
