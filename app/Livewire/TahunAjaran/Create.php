<?php

namespace App\Livewire\TahunAjaran;

use App\Models\TahunAjaran;
use App\Models\AuditLog;
use App\Support\AcademicValidationRules;
use Livewire\Component;

class Create extends Component
{
    public string $nama = '';
    public string $tanggalMulai = '';
    public string $tanggalSelesai = '';
    public string $status = 'mendatang';

    public function mount(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('create', TahunAjaran::class);
    }

    public function save()
    {
        \Illuminate\Support\Facades\Gate::authorize('create', TahunAjaran::class);

        $this->validate(AcademicValidationRules::tahunAjaranRules(null, 'tanggalMulai', 'tanggalSelesai'));

        $dates = AcademicValidationRules::resolveDefaultTahunAjaranDates($this->nama, $this->tanggalMulai, $this->tanggalSelesai);
        $mulai = $dates['tanggal_mulai'];
        $selesai = $dates['tanggal_selesai'];

        $ta = \Illuminate\Support\Facades\DB::transaction(function () use ($mulai, $selesai) {
            if ($this->status === 'aktif') {
                TahunAjaran::lockForUpdate()->where('status', 'aktif')->update(['status' => 'arsip']);
            }

            return TahunAjaran::create([
                'nama' => $this->nama,
                'status' => $this->status,
                'tanggal_mulai' => $mulai ?: null,
                'tanggal_selesai' => $selesai ?: null,
            ]);
        });

        TahunAjaran::flushActiveCache();
        AuditLog::log('create', 'tahun_ajarans', $ta->id, "Menambahkan tahun ajaran baru: {$ta->nama}");

        session()->flash('success', "Tahun ajaran {$ta->nama} berhasil ditambahkan!");
        return redirect()->route('tahun-ajaran.index');
    }

    public function render()
    {
        return view('livewire.tahun-ajaran.create');
    }
}
