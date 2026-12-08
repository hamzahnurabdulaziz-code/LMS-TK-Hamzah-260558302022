<?php

namespace App\Livewire\TahunAjaran;

use App\Models\TahunAjaran;
use App\Models\AuditLog;
use App\Support\AcademicValidationRules;
use Livewire\Component;

class Edit extends Component
{
    #[\Livewire\Attributes\Locked]
    public TahunAjaran $tahunAjaran;
    public string $nama = '';
    public string $tanggalMulai = '';
    public string $tanggalSelesai = '';
    public string $status = 'aktif';

    public function mount(TahunAjaran $tahunAjaran): void
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $tahunAjaran);

        $this->tahunAjaran = $tahunAjaran;
        $this->nama = $tahunAjaran->nama;
        $this->tanggalMulai = $tahunAjaran->tanggal_mulai ? $tahunAjaran->tanggal_mulai->format('Y-m-d') : '';
        $this->tanggalSelesai = $tahunAjaran->tanggal_selesai ? $tahunAjaran->tanggal_selesai->format('Y-m-d') : '';
        $this->status = $tahunAjaran->status;
    }

    public function save()
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $this->tahunAjaran);

        $this->validate(AcademicValidationRules::tahunAjaranRules($this->tahunAjaran->id, 'tanggalMulai', 'tanggalSelesai'));

        $dates = AcademicValidationRules::resolveDefaultTahunAjaranDates($this->nama, $this->tanggalMulai, $this->tanggalSelesai);
        $mulai = $dates['tanggal_mulai'];
        $selesai = $dates['tanggal_selesai'];

        $deactivatingError = false;
        \Illuminate\Support\Facades\DB::transaction(function () use (&$deactivatingError, $mulai, $selesai) {
            $locked = TahunAjaran::lockForUpdate()->findOrFail($this->tahunAjaran->id);

            if ($locked->status === 'aktif' && $this->status !== 'aktif') {
                $otherActiveExists = TahunAjaran::where('status', 'aktif')
                    ->where('id', '!=', $locked->id)
                    ->lockForUpdate()
                    ->exists();
                if (!$otherActiveExists) {
                    $deactivatingError = true;
                    return;
                }
            }

            if ($this->status === 'aktif' && $locked->status !== 'aktif') {
                TahunAjaran::where('status', 'aktif')->where('id', '!=', $locked->id)->update(['status' => 'arsip']);
            }

            $locked->update([
                'nama' => $this->nama,
                'status' => $this->status,
                'tanggal_mulai' => $mulai ?: null,
                'tanggal_selesai' => $selesai ?: null,
            ]);
            $this->tahunAjaran = $locked;
        });

        if ($deactivatingError) {
            $this->addError('status', 'Tidak dapat menonaktifkan satu-satunya Tahun Ajaran aktif. Aktifkan Tahun Ajaran lain terlebih dahulu.');
            return;
        }

        TahunAjaran::flushActiveCache();
        AuditLog::log('update', 'tahun_ajarans', $this->tahunAjaran->id, "Memperbarui tahun ajaran: {$this->nama}");

        session()->flash('success', "Tahun ajaran {$this->nama} berhasil diperbarui!");
        return redirect()->route('tahun-ajaran.index');
    }

    public function render()
    {
        return view('livewire.tahun-ajaran.edit');
    }
}
