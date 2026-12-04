<?php

namespace App\Livewire\Laporan;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\LaporanAktivitas;
use App\Models\AuditLog;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SiswaReport extends Component
{
    public ?string $kelas_id = '';

    public function mount(): void
    {
        $this->kelas_id = request('kelas_id', '');

        if (Auth::check()) {
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Rekapitulasi Santri',
                'file_laporan' => 'Laporan_Santri_TKIT.pdf',
                'dicetak_pada' => now(),
            ]);

            AuditLog::log('export', 'siswas', null, 'Cetak / Unduh Laporan Rekapitulasi Santri');
        }
    }

    public function render()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && !empty($this->kelas_id) && !in_array((int) $this->kelas_id, $allowedKelasIds, true)) {
            abort(403, 'Anda hanya dapat melihat laporan santri pada kelas yang Anda ampu.');
        }

        $query = Siswa::with('kelasModel')->orderBy('nama_lengkap');
        if ($allowedKelasIds !== null) {
            $query->whereIn('kelas_id', $allowedKelasIds);
        }
        if (!empty($this->kelas_id)) {
            $query->where('kelas_id', $this->kelas_id);
        }

        $siswas = $query->limit(500)->get();
        $kelasQuery = Kelas::orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }
        $kelas = $kelasQuery->get();
        $selectedKelas = $this->kelas_id ? Kelas::find($this->kelas_id) : null;

        return view('laporan.siswa', compact('siswas', 'kelas', 'selectedKelas'));
    }
}
