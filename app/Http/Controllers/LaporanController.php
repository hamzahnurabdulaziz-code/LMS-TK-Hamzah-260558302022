<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Absensi;
use App\Models\LaporanAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class LaporanController extends Controller
{
    public function index()
    {
        $totalGuru = Guru::count();
        $totalSiswa = Siswa::count();
        $totalPerkembangan = PerkembanganSiswa::count();
        $totalAbsensi = Absensi::count();
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $riwayatLaporan = LaporanAktivitas::with('user')->latest()->take(8)->get();
        $recentAuditLogs = \App\Models\AuditLog::with('user')->latest()->take(6)->get();
        $recentBackupLogs = \App\Models\BackupLog::latest()->take(5)->get();

        return view('laporan.index', compact(
            'totalGuru',
            'totalSiswa',
            'totalPerkembangan',
            'totalAbsensi',
            'kelas',
            'riwayatLaporan',
            'recentAuditLogs',
            'recentBackupLogs'
        ));
    }

    public function guru()
    {
        if (Auth::check()) {
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => \App\Models\TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Data Guru',
                'file_laporan' => 'Laporan_Data_Guru_TKIT.pdf',
                'dicetak_pada' => now(),
            ]);

            \App\Models\AuditLog::log('export', 'gurus', null, 'Cetak / Unduh Laporan Rekapitulasi Dewan Guru');
        }

        $gurus = Guru::orderBy('nama_lengkap')->get();
        return view('laporan.guru', compact('gurus'));
    }

    public function siswa(Request $request)
    {
        if (Auth::check()) {
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => \App\Models\TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Data Siswa',
                'file_laporan' => 'Laporan_Data_Siswa_TKIT.pdf',
                'dicetak_pada' => now(),
            ]);

            \App\Models\AuditLog::log('export', 'siswas', null, 'Cetak / Unduh Laporan Buku Induk Siswa');
        }

        $query = Siswa::with('kelasModel');

        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $siswas = $query->orderBy('nama_lengkap')->get();
        $selectedKelas = $request->filled('kelas_id') ? Kelas::find($request->kelas_id) : null;

        return view('laporan.siswa', compact('siswas', 'selectedKelas'));
    }

    public function perkembangan(Request $request)
    {
        if (Auth::check()) {
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => \App\Models\TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Perkembangan Santri',
                'file_laporan' => 'Laporan_Observasi_Perkembangan_TKIT.pdf',
                'dicetak_pada' => now(),
            ]);

            \App\Models\AuditLog::log('export', 'perkembangan_siswas', null, 'Cetak / Unduh Laporan Perkembangan Santri');
        }

        $query = PerkembanganSiswa::with(['siswa.kelasModel', 'guru']);

        if ($request->filled('siswa_id')) {
            $query->where('siswa_id', $request->siswa_id);
        }

        if ($request->filled('kelas_id')) {
            $query->whereHas('siswa', function ($q) use ($request) {
                $q->where('kelas_id', $request->kelas_id);
            });
        }

        if ($request->filled('aspek')) {
            $query->where('aspek_perkembangan', $request->aspek);
        }

        $perkembangans = $query->latest('tanggal')->get();
        $selectedSiswa = $request->filled('siswa_id') ? Siswa::find($request->siswa_id) : null;
        $selectedKelas = $request->filled('kelas_id') ? Kelas::find($request->kelas_id) : null;

        return view('laporan.perkembangan', compact('perkembangans', 'selectedSiswa', 'selectedKelas'));
    }

    public function absensi(Request $request)
    {
        if (Auth::check()) {
            $bulanVal = $request->input('bulan', Carbon::now()->month);
            $tahunVal = $request->input('tahun', Carbon::now()->year);
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => \App\Models\TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Rekapitulasi Presensi',
                'periode_mulai' => Carbon::createFromDate($tahunVal, $bulanVal, 1)->startOfMonth()->toDateString(),
                'periode_selesai' => Carbon::createFromDate($tahunVal, $bulanVal, 1)->endOfMonth()->toDateString(),
                'file_laporan' => 'Laporan_Presensi_TKIT_' . $bulanVal . '_' . $tahunVal . '.pdf',
                'dicetak_pada' => now(),
            ]);

            \App\Models\AuditLog::log('export', 'absensis', null, "Cetak / Unduh Laporan Rekapitulasi Presensi Bulan {$bulanVal}/{$tahunVal}");
        }

        $bulan = $request->input('bulan', Carbon::now()->month);
        $tahun = $request->input('tahun', Carbon::now()->year);
        $kelasId = $request->input('kelas_id');

        $siswasQuery = Siswa::with('kelasModel');
        if ($kelasId) {
            $siswasQuery->where('kelas_id', $kelasId);
        }
        $siswas = $siswasQuery->orderBy('nama_lengkap')->get();

        $absensiData = [];
        foreach ($siswas as $siswa) {
            $hadir = Absensi::where('siswa_id', $siswa->id)
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->where('status_hadir', 'hadir')
                ->count();

            $sakit = Absensi::where('siswa_id', $siswa->id)
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->where('status_hadir', 'sakit')
                ->count();

            $izin = Absensi::where('siswa_id', $siswa->id)
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->where('status_hadir', 'izin')
                ->count();

            $alpa = Absensi::where('siswa_id', $siswa->id)
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->where('status_hadir', 'alpa')
                ->count();

            $total = $hadir + $sakit + $izin + $alpa;
            $persentase = $total > 0 ? round(($hadir / $total) * 100) : 100;

            $absensiData[] = [
                'siswa' => $siswa,
                'hadir' => $hadir,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'persentase' => $persentase,
            ];
        }

        $selectedKelas = $kelasId ? Kelas::find($kelasId) : null;
        $namaBulan = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');

        return view('laporan.absensi', compact('absensiData', 'selectedKelas', 'namaBulan', 'bulan', 'tahun'));
    }
}
