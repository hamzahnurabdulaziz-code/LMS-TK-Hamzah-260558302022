<?php

namespace App\Livewire\Laporan;

use App\Models\Guru;
use App\Models\LaporanAktivitas;
use App\Models\AuditLog;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class GuruReport extends Component
{
    public function mount(): void
    {
        if (Auth::check()) {
            LaporanAktivitas::create([
                'user_id' => Auth::id(),
                'tahun_ajaran_id' => TahunAjaran::active()?->id,
                'jenis_laporan' => 'Laporan Data Guru',
                'file_laporan' => 'Laporan_Data_Guru_TKIT.pdf',
                'dicetak_pada' => now(),
            ]);

            AuditLog::log('export', 'gurus', null, 'Cetak / Unduh Laporan Rekapitulasi Dewan Guru');
        }
    }

    public function render()
    {
        $gurus = Guru::orderBy('nama_lengkap')->get();
        return view('laporan.guru', compact('gurus'));
    }
}
