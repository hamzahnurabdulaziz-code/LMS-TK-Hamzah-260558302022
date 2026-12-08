<?php

namespace App\Livewire\Kelas;

use App\Models\Kelas;
use App\Models\Guru;
use App\Models\TahunAjaran;
use App\Models\AuditLog;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    // Modal state for Tambah Kelas Baru
    public bool $showTambahModal = false;
    public string $newKelasNama = '';
    public string $newKelasTingkat = 'TK-A';
    public string $newKelasWaliId = '';
    public int $newKelasKapasitas = 20;
    public string $newKelasStatus = 'aktif';
    public string $newKelasDeskripsi = '';

    // Modal state for Gunakan Kelas Lama
    public bool $showGunakanKelasLamaModal = false;
    public string $selectedOldKelasId = '';
    public string $reuseWaliKelasId = '';

    public function openTambahModal(): void
    {
        $this->reset(['newKelasNama', 'newKelasWaliId', 'newKelasDeskripsi']);
        $this->newKelasTingkat = 'TK-A';
        $this->newKelasKapasitas = 20;
        $this->newKelasStatus = 'aktif';
        $this->showTambahModal = true;
    }

    public function closeTambahModal(): void
    {
        $this->showTambahModal = false;
    }

    public function saveKelas(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('create', Kelas::class);

        $this->validate([
            'newKelasNama' => 'required|string|max:100',
            'newKelasTingkat' => ['nullable', 'string', 'max:30', \Illuminate\Validation\Rule::in(Kelas::allowedLevels())],
            'newKelasWaliId' => 'nullable|exists:gurus,id',
            'newKelasKapasitas' => 'required|integer|min:1|max:100',
            'newKelasStatus' => 'required|in:aktif,nonaktif',
            'newKelasDeskripsi' => 'nullable|string|max:500',
        ]);

        if (!empty($this->newKelasWaliId)) {
            $guru = \App\Models\Guru::find($this->newKelasWaliId);
            if (!$guru || !$guru->isActive()) {
                $this->addError('newKelasWaliId', 'Wali kelas harus guru berstatus Aktif.');
                return;
            }
        }

        $activeTa = TahunAjaran::where('status', 'aktif')->first() ?? TahunAjaran::latest()->first();

        $kelas = Kelas::create([
            'nama_kelas' => trim($this->newKelasNama),
            'tingkat' => trim($this->newKelasTingkat) ?: 'Umum',
            'kapasitas' => $this->newKelasKapasitas,
            'status' => $this->newKelasStatus,
            'tahun_ajaran' => $activeTa?->nama ?? '2026/2027',
            'tahun_ajaran_id' => $activeTa?->id,
            'wali_kelas_id' => $this->newKelasWaliId ?: null,
            'deskripsi' => $this->newKelasDeskripsi ?: null,
        ]);

        AuditLog::log('create', 'kelas', $kelas->id, "Menambahkan rombel/kelas baru: {$kelas->nama_kelas}");

        $this->closeTambahModal();
        session()->flash('success', "Rombel/Kelas {$kelas->nama_kelas} berhasil ditambahkan!");
    }

    public function seedInitialClassesABCD(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('create', Kelas::class);

        $activeTa = TahunAjaran::where('status', 'aktif')->first() ?? TahunAjaran::latest()->first();
        $created = [];

        foreach (['Kelas A', 'Kelas B', 'Kelas C', 'Kelas D'] as $nama) {
            $k = Kelas::firstOrCreate(
                [
                    'nama_kelas' => $nama,
                    'tahun_ajaran_id' => $activeTa?->id,
                ],
                [
                    'tingkat' => in_array($nama, ['Kelas A', 'Kelas B'], true) ? 'TK-A' : 'TK-B',
                    'kapasitas' => 20,
                    'status' => 'aktif',
                    'tahun_ajaran' => $activeTa?->nama ?? '2026/2027',
                ]
            );
            if ($k->wasRecentlyCreated) {
                $created[] = $nama;
            }
        }

        if (!empty($created)) {
            AuditLog::log('create', 'kelas', null, 'Menambahkan kelas awal: ' . implode(', ', $created));
            session()->flash('success', 'Berhasil menambahkan kelas awal: ' . implode(', ', $created) . '.');
        } else {
            session()->flash('success', 'Seluruh kelas awal (Kelas A, B, C, D) sudah tersedia pada tahun ajaran aktif.');
        }
    }

    public function openGunakanKelasLamaModal(): void
    {
        $this->reset(['selectedOldKelasId', 'reuseWaliKelasId']);
        $this->showGunakanKelasLamaModal = true;
    }

    public function closeGunakanKelasLamaModal(): void
    {
        $this->showGunakanKelasLamaModal = false;
    }

    public function useOldKelas(int $oldKelasId, ?int $waliKelasId = null): void
    {
        \Illuminate\Support\Facades\Gate::authorize('create', Kelas::class);

        $oldKelas = Kelas::findOrFail($oldKelasId);
        $effectiveWaliId = $waliKelasId ?: $oldKelas->wali_kelas_id;
        if (!empty($effectiveWaliId)) {
            $guru = \App\Models\Guru::find($effectiveWaliId);
            if (!$guru || !$guru->isActive()) {
                if ($waliKelasId !== null) {
                    $this->addError('reuseWaliKelasId', 'Wali kelas harus guru berstatus Aktif.');
                    return;
                }
                $effectiveWaliId = null;
            }
        }

        $activeTa = TahunAjaran::where('status', 'aktif')->first() ?? TahunAjaran::latest()->first();

        // Cek apakah kelas dengan nama yang sama sudah ada di tahun ajaran aktif
        $existsInCurrentYear = Kelas::where('nama_kelas', $oldKelas->nama_kelas)
            ->where('tahun_ajaran_id', $activeTa?->id)
            ->exists();

        if ($existsInCurrentYear) {
            session()->flash('error', "Kelas {$oldKelas->nama_kelas} sudah terdaftar pada tahun ajaran aktif ({$activeTa?->nama}).");
            $this->closeGunakanKelasLamaModal();
            return;
        }

        $newKelas = Kelas::create([
            'nama_kelas' => $oldKelas->nama_kelas,
            'tingkat' => $oldKelas->tingkat ?? (str_starts_with($oldKelas->nama_kelas, 'TK-B') ? 'TK-B' : 'TK-A'),
            'kapasitas' => $oldKelas->kapasitas ?: 20,
            'status' => 'aktif',
            'tahun_ajaran' => $activeTa?->nama ?? '2026/2027',
            'tahun_ajaran_id' => $activeTa?->id,
            'wali_kelas_id' => $effectiveWaliId,
            'deskripsi' => $oldKelas->deskripsi,
        ]);

        AuditLog::log('create', 'kelas', $newKelas->id, "Mengaktifkan kembali nama kelas {$newKelas->nama_kelas} untuk periode {$newKelas->tahun_ajaran}");

        $this->closeGunakanKelasLamaModal();
        session()->flash('success', "Alhamdulillah, kelas {$newKelas->nama_kelas} berhasil diaktifkan untuk tahun ajaran {$newKelas->tahun_ajaran}!");
    }

    public function delete(int $id)
    {
        $kelas = Kelas::findOrFail($id);
        \Illuminate\Support\Facades\Gate::authorize('delete', $kelas);

        $safetyCheck = $kelas->checkSafeDeletion();

        if (!$safetyCheck['can_delete']) {
            $reasonText = implode(' ', $safetyCheck['reasons']);
            session()->flash('error', "Gagal menghapus kelas {$kelas->nama_kelas}. {$reasonText}");
            return;
        }

        try {
            $nama = $kelas->nama_kelas;
            \Illuminate\Support\Facades\DB::transaction(function () use ($kelas, $id, $nama) {
                $kelas->delete();
                AuditLog::log('delete', 'kelas', $id, "Menghapus rombel/kelas: {$nama}");
            });
            session()->flash('success', "Kelas {$nama} berhasil dihapus.");
        } catch (\Throwable $e) {
            session()->flash('error', "Gagal menghapus kelas {$kelas->nama_kelas} karena masih terhubung dengan data riwayat.");
        }
    }

    public function render()
    {
        $query = Kelas::with(['waliKelas', 'tahunAjaran'])
            ->withCount(['siswas', 'kegiatans']);

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('nama_kelas', 'like', '%' . $this->search . '%')
                  ->orWhere('tahun_ajaran', 'like', '%' . $this->search . '%')
                  ->orWhere('tingkat', 'like', '%' . $this->search . '%');
            });
        }

        $kelasList = $query->orderBy('nama_kelas')->get();
        $gurus = Guru::where('is_active', true)->where('status', 'aktif')->orderBy('nama_lengkap')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();

        $activeTa = TahunAjaran::where('status', 'aktif')->first();
        $historicalClasses = Kelas::query()
            ->when($activeTa, fn($q) => $q->where('tahun_ajaran_id', '!=', $activeTa->id))
            ->orderBy('nama_kelas')
            ->get()
            ->unique('nama_kelas');

        return view('livewire.kelas.index', [
            'kelasList' => $kelasList,
            'gurus' => $gurus,
            'tahunAjarans' => $tahunAjarans,
            'historicalClasses' => $historicalClasses,
            'activeTa' => $activeTa,
        ]);
    }
}
