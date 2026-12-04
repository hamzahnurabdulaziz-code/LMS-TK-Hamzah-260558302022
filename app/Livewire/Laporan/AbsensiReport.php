<?php

namespace App\Livewire\Laporan;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\LaporanAktivitas;
use App\Models\AuditLog;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AbsensiReport extends Component
{
    public ?string $kelas_id = '';
    public string $bulan = '';
    public string $tahun = '';

    public function mount(): void
    {
        $this->kelas_id = request('kelas_id', '');
        $this->bulan = request('bulan', Carbon::now()->format('m'));
        $this->tahun = request('tahun', Carbon::now()->format('Y'));

        if (Auth::check()) {
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Rekap Presensi Siswa',
                'file_laporan' => 'Laporan_Presensi_TKIT.pdf',
                'dicetak_pada' => now(),
            ]);

            AuditLog::log('export', 'absensis', null, 'Cetak / Unduh Laporan Rekapitulasi Presensi');
        }
    }

    public function render()
    {
        $bulan = max(1, min(12, (int) $this->bulan));
        $tahun = max(2000, min(2100, (int) $this->tahun));
        $startDate = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $endDate = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();
        $namaBulan = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F');

        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && !empty($this->kelas_id) && !in_array((int) $this->kelas_id, $allowedKelasIds, true)) {
            abort(403, 'Anda hanya dapat melihat laporan presensi pada kelas yang Anda ampu.');
        }

        $siswasQuery = \App\Models\Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])->with('kelasModel:id,nama_kelas');
        if ($allowedKelasIds !== null) {
            $siswasQuery->whereIn('kelas_id', $allowedKelasIds);
        }
        if (!empty($this->kelas_id)) {
            $siswasQuery->where('kelas_id', $this->kelas_id);
        }
        $siswas = $siswasQuery->orderBy('nama_lengkap')->limit(500)->get();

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
            $persentase = $total > 0 ? (int) round(($hadir / $total) * 100) : 0;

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

        $kelasQuery = Kelas::orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }
        $kelas = $kelasQuery->get();
        $selectedKelas = $this->kelas_id ? Kelas::find($this->kelas_id) : null;

        return view('laporan.absensi', compact('absensiData', 'kelas', 'bulan', 'tahun', 'namaBulan', 'selectedKelas'));
    }
}
