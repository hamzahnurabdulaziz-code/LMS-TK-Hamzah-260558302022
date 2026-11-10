<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Pengumuman;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // JIKA USER ADALAH WALI MURID: Arahkan ke Dashboard Wali Murid
        if ($user->isWaliMurid()) {
            return $this->dashboardWaliMurid($user);
        }

        // UNTUK ADMIN & GURU: Tampilkan Dashboard Utama TKIT (Sesuai Gambar 2 di Jurnal)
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
        $alpaSiswasToday = Absensi::where('tanggal', $today)->whereIn('status_hadir', ['alpa', 'alpha'])->with('siswa.kelasModel')->get();

        // Surat Izin & Sakit Santri Terkini (Masuk dari Wali Murid via AI)
        $guruId = $user->guru?->id;
        $suratIzinMasukToday = Notifikasi::where('tipe', 'izin_sakit')
            ->where(function ($q) use ($user, $guruId) {
                $q->where('user_id', $user->id);
                if ($guruId) {
                    $q->orWhere('guru_id', $guruId);
                }
            })
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard', compact(
            'totalGuru',
            'totalSiswa',
            'totalPengumuman',
            'totalPerkembangan',
            'guruAktif',
            'siswaAktif',
            'siswaTKA',
            'siswaTKB',
            'recentGurus',
            'recentSiswas',
            'recentPerkembangan',
            'recentPengumuman',
            'upcomingJadwal',
            'hadirToday',
            'izinToday',
            'alpaToday',
            'sakitToday',
            'alpaSiswasToday',
            'today',
            'suratIzinMasukToday'
        ));
    }

    private function dashboardWaliMurid($user)
    {
        $wali = $user->wali;
        $anakList = $wali ? $wali->siswas()->with(['kelasModel', 'perkembangans.guru', 'absensis'])->get() : collect();

        // Ambil anak pertama secara default
        $selectedAnak = $anakList->first();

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

        $pengumumans = Pengumuman::latest('tanggal_publish')->take(5)->get();
        $jadwals = Jadwal::orderBy('tanggal')->take(5)->get();
        $notifikasis = $wali ? $wali->notifikasis()->latest()->take(5)->get() : collect();
        $unreadNotifCount = $wali ? $wali->notifikasis()->whereNull('dibaca_pada')->count() : 0;

        return view('wali.dashboard', compact(
            'wali',
            'anakList',
            'selectedAnak',
            'recentPerkembangan',
            'recentAbsensi',
            'statsAbsensi',
            'todayAbsensi',
            'pengumumans',
            'jadwals',
            'notifikasis',
            'unreadNotifCount'
        ));
    }
}
