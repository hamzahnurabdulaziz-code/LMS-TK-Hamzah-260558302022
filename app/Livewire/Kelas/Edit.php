<?php

namespace App\Livewire\Kelas;

use App\Models\Kelas;
use App\Models\Guru;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Edit extends Component
{
    #[Locked]
    public Kelas $kelas;
    public string $nama_kelas = '';
    public string $tingkat = 'TK-A';
    public int $kapasitas = 20;
    public ?string $tahun_ajaran_id = '';
    public ?string $wali_kelas_id = '';
    public string $deskripsi = '';

    public function mount($kelas = null, $kela = null): void
    {
        $target = $kelas ?? $kela ?? request()->route('kelas') ?? request()->route('kela');
        if (!$target instanceof Kelas) {
            $target = Kelas::findOrFail($target);
        }

        Gate::authorize('update', $target);

        $this->kelas = $target;
        $this->nama_kelas = $target->nama_kelas;
        $this->tingkat = (string) ($target->tingkat ?: 'TK-A');
        $this->kapasitas = (int) ($target->kapasitas ?: 20);
        $this->tahun_ajaran_id = $target->tahun_ajaran_id ? (string) $target->tahun_ajaran_id : '';
        $this->wali_kelas_id = $target->wali_kelas_id ? (string) $target->wali_kelas_id : '';
        $this->deskripsi = (string) ($target->deskripsi ?? '');
    }

    public function update()
    {
        Gate::authorize('update', $this->kelas);
        $this->validate([
            'nama_kelas' => 'required|string|max:100',
            'tingkat' => ['nullable', 'string', 'max:30', \Illuminate\Validation\Rule::in(Kelas::allowedLevels())],
            'kapasitas' => 'nullable|integer|min:1|max:100',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
            'wali_kelas_id' => ['nullable', \Illuminate\Validation\Rule::exists('gurus', 'id')->where('is_active', true)],
            'deskripsi' => 'nullable|string',
        ]);

        $ta = null;
        if (!empty($this->tahun_ajaran_id)) {
            $ta = TahunAjaran::find($this->tahun_ajaran_id);
        }

        $this->kelas->update([
            'nama_kelas' => $this->nama_kelas,
            'tingkat' => $this->tingkat ?: ($this->kelas->tingkat ?: 'TK-A'),
            'kapasitas' => $this->kapasitas ?: ($this->kelas->kapasitas ?: 20),
            'tahun_ajaran_id' => $ta?->id ?? $this->kelas->tahun_ajaran_id,
            'tahun_ajaran' => $ta?->nama ?? $this->kelas->tahun_ajaran,
            'wali_kelas_id' => $this->wali_kelas_id ?: null,
            'deskripsi' => $this->deskripsi ?: null,
        ]);

        AuditLog::log('update', 'kelas', $this->kelas->id, "Memperbarui data rombel/kelas: {$this->kelas->nama_kelas}");

        session()->flash('success', 'Rombongan belajar/kelas berhasil diperbarui!');
        return redirect()->route('kelas.index');
    }

    public function render()
    {
        $gurus = Guru::where('is_active', true)->orderBy('nama_lengkap')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();

        return view('livewire.kelas.edit', [
            'gurus' => $gurus,
            'tahunAjarans' => $tahunAjarans,
        ]);
    }
}
