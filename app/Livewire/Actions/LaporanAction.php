<?php

namespace App\Livewire\Actions;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Absensi;
use App\Models\LaporanAktivitas;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

class LaporanAction
{
    private function logReportActivity(Request $request, string $jenis, string $pdfFilename, string $tabel, string $auditDesc, ?string $periodeMulai = null, ?string $periodeSelesai = null): void
    {
        if (!Auth::check()) {
            return;
        }

        $isPrint = $request->boolean('cetak');

        LaporanAktivitas::create([
            'user_id' => Auth::id(),
            'tahun_ajaran_id' => TahunAjaran::active()?->id,
            'jenis_laporan' => $jenis,
            'tipe_aktivitas' => $isPrint ? 'print_request' : 'preview',
            'periode_mulai' => $periodeMulai,
            'periode_selesai' => $periodeSelesai,
            'file_laporan' => $isPrint ? $pdfFilename : null,
            'dicetak_pada' => $isPrint ? now() : null,
        ]);

        AuditLog::log($isPrint ? 'export' : 'preview_report', $tabel, null, $auditDesc);
    }

    public function guru(Request $request)
    {
        Gate::authorize('export', Guru::class);

        $this->logReportActivity(
            $request,
            'Laporan Data Guru',
            'Laporan_Data_Guru_TKIT.pdf',
            'gurus',
            'Pratinjau / Cetak Laporan Rekapitulasi Dewan Guru'
        );

        $gurus = Guru::select(['id', 'nip', 'nama_lengkap', 'jabatan', 'no_telepon', 'no_hp', 'email', 'status', 'is_active', 'tanggal_mulai_mengajar'])
            ->orderBy('nama_lengkap')
            ->get();
        return view('laporan.guru', compact('gurus'));
    }

    public function siswa(Request $request)
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && $request->filled('kelas_id') && !in_array((int) $request->kelas_id, $allowedKelasIds, true)) {
            abort(403, 'Anda hanya dapat melihat laporan santri pada kelas yang Anda ampu.');
        }

        $this->logReportActivity(
            $request,
            'Laporan Data Siswa',
            'Laporan_Data_Siswa_TKIT.pdf',
            'siswas',
            'Pratinjau / Cetak Laporan Buku Induk Siswa'
        );

        $query = Siswa::with('kelasModel');
        if ($allowedKelasIds !== null) {
            $query->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }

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
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && $request->filled('kelas_id') && !in_array((int) $request->kelas_id, $allowedKelasIds, true)) {
            abort(403, 'Anda hanya dapat melihat laporan perkembangan santri pada kelas yang Anda ampu.');
        }

        if ($allowedKelasIds !== null && $request->filled('siswa_id')) {
            $siswaAllowed = Siswa::where('id', (int) $request->siswa_id)
                ->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds)
                ->exists();
            if (!$siswaAllowed) {
                abort(403, 'Anda tidak berwenang melihat laporan perkembangan santri kelas lain.');
            }
        }

        $this->logReportActivity(
            $request,
            'Laporan Perkembangan Santri',
            'Laporan_Observasi_Perkembangan_TKIT.pdf',
            'perkembangan_siswas',
            'Pratinjau / Cetak Laporan Perkembangan Santri'
        );

        $query = PerkembanganSiswa::with(['siswa.kelasModel', 'guru']);
        if ($allowedKelasIds !== null) {
            $query->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds));
        }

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
        $rawBulan = $request->input('bulan');
        $rawTahun = $request->input('tahun');
        $bulanVal = is_numeric($rawBulan) ? max(1, min(12, (int) $rawBulan)) : Carbon::now()->month;
        $tahunVal = is_numeric($rawTahun) ? max(2000, min(2100, (int) $rawTahun)) : Carbon::now()->year;

        $bulan = $bulanVal;
        $tahun = $tahunVal;
        $kelasId = $request->input('kelas_id');
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && $kelasId && !in_array((int) $kelasId, $allowedKelasIds, true)) {
            abort(403, 'Anda hanya dapat melihat laporan presensi santri pada kelas yang Anda ampu.');
        }

        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $this->logReportActivity(
            $request,
            'Laporan Rekapitulasi Presensi',
            'Laporan_Presensi_TKIT_' . $bulanVal . '_' . $tahunVal . '.pdf',
            'absensis',
            "Pratinjau / Cetak Laporan Rekapitulasi Presensi Bulan {$bulanVal}/{$tahunVal}",
            $startDate,
            $endDate
        );

        $siswasQuery = Siswa::with('kelasModel');
        if ($allowedKelasIds !== null) {
            $siswasQuery->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }
        if ($kelasId) {
            $siswasQuery->where('kelas_id', $kelasId);
        }
        $siswas = $siswasQuery->select(['id', 'nama_lengkap', 'nis', 'kelas_id'])->orderBy('nama_lengkap')->get();

        $rekapBySiswa = $siswas->isEmpty()
            ? collect()
            : Absensi::whereIn('siswa_id', $siswas->pluck('id'))
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->selectRaw(
                    "siswa_id, "
                    . "SUM(CASE WHEN status_hadir = 'hadir' THEN 1 ELSE 0 END) as hadir, "
                    . "SUM(CASE WHEN status_hadir = 'sakit' THEN 1 ELSE 0 END) as sakit, "
                    . "SUM(CASE WHEN status_hadir = 'izin' THEN 1 ELSE 0 END) as izin, "
                    . "SUM(CASE WHEN status_hadir IN ('alpa', 'alpha') THEN 1 ELSE 0 END) as alpa"
                )
                ->groupBy('siswa_id')
                ->get()
                ->keyBy('siswa_id');

        $absensiData = [];
        foreach ($siswas as $siswa) {
            $row = $rekapBySiswa->get($siswa->id);
            $hadir = (int) ($row->hadir ?? 0);
            $sakit = (int) ($row->sakit ?? 0);
            $izin = (int) ($row->izin ?? 0);
            $alpa = (int) ($row->alpa ?? 0);

            $total = $hadir + $sakit + $izin + $alpa;
            $persentase = $total > 0 ? round(($hadir / $total) * 100) : 0;

            $absensiData[] = [
                'siswa' => $siswa,
                'hadir' => $hadir,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'total' => $total,
                'persentase' => $persentase,
                'belum_ada_data' => $total === 0,
            ];
        }

        $selectedKelas = $kelasId ? Kelas::find($kelasId) : null;
        $namaBulan = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');

        return view('laporan.absensi', compact('absensiData', 'selectedKelas', 'namaBulan', 'bulan', 'tahun'));
    }
}
