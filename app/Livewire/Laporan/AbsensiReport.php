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
        $query = Absensi::with('siswa.kelasModel')
            ->whereMonth('tanggal', $this->bulan)
            ->whereYear('tanggal', $this->tahun);

        if (!empty($this->kelas_id)) {
            $query->whereHas('siswa', function ($q) {
                $q->where('kelas_id', $this->kelas_id);
            });
        }

        $absensiData = $query->orderBy('tanggal')->get();
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $selectedKelas = $this->kelas_id ? Kelas::find($this->kelas_id) : null;
        $bulan = $this->bulan;
        $tahun = $this->tahun;

        return view('laporan.absensi', compact('absensiData', 'kelas', 'bulan', 'tahun', 'selectedKelas'));
    }
}
