<?php

namespace App\Livewire\Kelas;

use App\Models\Kelas;
use App\Models\Guru;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Create extends Component
{
    public string $nama_kelas = '';
    public string $tingkat = 'TK-A';
    public int $kapasitas = 20;
    public ?string $tahun_ajaran_id = '';
    public ?string $wali_kelas_id = '';
    public string $deskripsi = '';

    public function mount(): void
    {
        Gate::authorize('create', Kelas::class);

        $ta = TahunAjaran::active() ?? TahunAjaran::latest()->first();
        $this->tahun_ajaran_id = (string) ($ta?->id ?? '');
    }

    public function save()
    {
        Gate::authorize('create', Kelas::class);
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
        } else {
            $ta = TahunAjaran::active() ?? TahunAjaran::latest()->first();
        }

        $kelas = Kelas::create([
            'nama_kelas' => $this->nama_kelas,
            'tingkat' => $this->tingkat ?: 'TK-A',
            'kapasitas' => $this->kapasitas ?: 20,
            'tahun_ajaran_id' => $ta?->id,
            'tahun_ajaran' => $ta?->nama ?? '2026/2027',
            'wali_kelas_id' => $this->wali_kelas_id ?: null,
            'deskripsi' => $this->deskripsi ?: null,
        ]);

        AuditLog::log('create', 'kelas', $kelas->id, "Menambahkan kelas baru: {$kelas->nama_kelas}");

        session()->flash('success', 'Rombongan belajar/kelas berhasil ditambahkan!');
        return redirect()->route('kelas.index');
    }

    public function render()
    {
        $gurus = Guru::where('is_active', true)->orderBy('nama_lengkap')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();

        return view('livewire.kelas.create', [
            'gurus' => $gurus,
            'tahunAjarans' => $tahunAjarans,
        ]);
    }
}
