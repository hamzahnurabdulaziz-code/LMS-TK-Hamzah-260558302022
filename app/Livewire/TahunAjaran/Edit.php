<?php

namespace App\Livewire\TahunAjaran;

use App\Models\TahunAjaran;
use App\Models\AuditLog;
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

        $this->validate([
            'nama' => 'required|string|max:60|unique:tahun_ajarans,nama,' . $this->tahunAjaran->id,
            'status' => 'required|in:aktif,arsip,mendatang',
            'tanggalMulai' => 'nullable|date',
            'tanggalSelesai' => 'nullable|date|after_or_equal:tanggalMulai',
        ]);

        $deactivatingError = false;
        \Illuminate\Support\Facades\DB::transaction(function () use (&$deactivatingError) {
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
                'tanggal_mulai' => $this->tanggalMulai ?: null,
                'tanggal_selesai' => $this->tanggalSelesai ?: null,
            ]);
            $this->tahunAjaran = $locked;
        });

        if ($deactivatingError) {
            $this->addError('status', 'Tidak dapat menonaktifkan satu-satunya Tahun Ajaran aktif. Aktifkan Tahun Ajaran lain terlebih dahulu.');
            return;
        }

        \Illuminate\Support\Facades\Cache::forget('tahun_ajaran_active');
        AuditLog::log('update', 'tahun_ajarans', $this->tahunAjaran->id, "Memperbarui tahun ajaran: {$this->nama}");

        session()->flash('success', "Tahun ajaran {$this->nama} berhasil diperbarui!");
        return redirect()->route('tahun-ajaran.index');
    }

    public function render()
    {
        return view('livewire.tahun-ajaran.edit');
    }
}
