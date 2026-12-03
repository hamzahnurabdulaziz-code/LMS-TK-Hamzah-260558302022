<?php

namespace App\Livewire\Laporan;

use App\Models\PerkembanganSiswa;
use App\Models\Kelas;
use App\Models\LaporanAktivitas;
use App\Models\AuditLog;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class PerkembanganReport extends Component
{
    public ?string $kelas_id = '';
    public ?string $aspek = '';

    public function mount(): void
    {
        $this->kelas_id = request('kelas_id', '');
        $this->aspek = request('aspek', '');

        if (Auth::check()) {
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Rekap Perkembangan Santri',
                'file_laporan' => 'Laporan_Perkembangan_TKIT.pdf',
                'dicetak_pada' => now(),
            ]);

            AuditLog::log('export', 'perkembangan_siswas', null, 'Cetak / Unduh Laporan Rekap Perkembangan');
        }
    }

    public function render()
    {
        $query = PerkembanganSiswa::with(['siswa.kelasModel', 'guru']);

        if (!empty($this->kelas_id)) {
            $query->whereHas('siswa', function ($q) {
                $q->where('kelas_id', $this->kelas_id);
            });
        }

        if (!empty($this->aspek)) {
            $query->where('aspek_perkembangan', $this->aspek);
        }

        $perkembangans = $query->latest('tanggal')->limit(500)->get();
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $selectedKelas = $this->kelas_id ? Kelas::find($this->kelas_id) : null;
        $selectedAspek = $this->aspek;
        $aspek = $this->aspek;

        return view('laporan.perkembangan', compact('perkembangans', 'kelas', 'aspek', 'selectedKelas', 'selectedAspek'));
    }
}
