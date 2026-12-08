<?php

namespace App\Livewire\Pengumuman;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\TahunAjaran;
use App\Services\GeminiAiService;
use App\Services\PengumumanService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    public string $judul = '';
    public string $kategori = 'Umum';
    public string $target = 'Semua';
    public ?int $kelas_id = null;
    public array $selected_kelas_ids = [];
    public ?int $tahun_ajaran_id = null;
    public string $tanggalPublish = '';
    public ?string $tanggal_kegiatan = null;
    public ?string $waktu_kegiatan = null;
    public ?string $tempat_kegiatan = null;
    public string $isi = '';
    public $lampiran = null;
    public bool $isActive = true;

    // AI Modal State
    public bool $showAiModal = false;
    public string $aiTopik = '';
    public string $aiDetail = '';
    public bool $aiLoading = false;

    // Preview Modal State
    public bool $showPreviewModal = false;

    // Modal Tambah Kelas Baru State
    public bool $showTambahKelasModal = false;
    public string $newKelasNama = '';
    public string $newKelasTingkat = 'TK-A';
    public ?int $newKelasWaliId = null;
    public int $newKelasKapasitas = 20;
    public string $newKelasStatus = 'aktif';
    public string $newKelasDeskripsi = '';

    // Modal Gunakan Kelas Lama State
    public bool $showGunakanKelasLamaModal = false;
    public ?int $selectedOldKelasId = null;
    public ?int $oldKelasNewWaliId = null;

    public function mount(PengumumanService $service): void
    {
        $user = Auth::user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Hanya dewan guru dan admin yang berwenang membuat pengumuman.');
        }

        $this->tanggalPublish = date('Y-m-d');

        // Default ke tahun ajaran aktif
        $activeTahunAjaran = TahunAjaran::active();
        if ($activeTahunAjaran) {
            $this->tahun_ajaran_id = $activeTahunAjaran->id;
        }

        // Pre-select teacher's primary class if available
        $authorizedClasses = $service->getAuthorizedClasses($user, $this->tahun_ajaran_id);
        if ($authorizedClasses->isNotEmpty() && !$user->isAdmin()) {
            $firstClassId = $authorizedClasses->first()->id;
            $this->kelas_id = $firstClassId;
            $this->selected_kelas_ids = [$firstClassId];
            $this->target = 'Kelas';
        }
    }

    public function openAiModal(): void
    {
        $this->aiTopik = $this->judul;
        $this->aiDetail = $this->isi;
        $this->showAiModal = true;
    }

    public function closeAiModal(): void
    {
        $this->showAiModal = false;
    }

    public function generateWithAi(?GeminiAiService $gemini = null): void
    {
        $gemini = $gemini ?? app(GeminiAiService::class);
        $this->validate([
            'aiTopik' => 'required|string|min:3',
        ], [
            'aiTopik.required' => 'Mohon masukkan topik kegiatan atau pengumuman.',
            'aiTopik.min' => 'Topik minimal 3 karakter.',
        ]);

        $this->aiLoading = true;

        try {
            $result = $gemini->susunPengumuman(
                $this->kategori,
                $this->aiTopik,
                $this->aiDetail,
                $this->target
            );

            if (!empty($result['judul'])) {
                $this->judul = $result['judul'];
            }
            if (!empty($result['isi'])) {
                $this->isi = $result['isi'];
            }

            $this->showAiModal = false;
            session()->flash('ai_success', 'Draf pengumuman berhasil disusun oleh Asisten AI!');
        } catch (\Throwable $e) {
            $this->addError('aiTopik', 'Gagal menyusun pengumuman dengan AI: ' . $e->getMessage());
        } finally {
            $this->aiLoading = false;
        }
    }

    public function openPreview(): void
    {
        $this->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
        ], [
            'judul.required' => 'Mohon isi judul pengumuman sebelum melihat pratinjau.',
            'isi.required' => 'Mohon tulis isi pengumuman sebelum melihat pratinjau.',
        ]);

        $this->showPreviewModal = true;
    }

    public function closePreview(): void
    {
        $this->showPreviewModal = false;
    }

    // --- FITUR GURU / ADMIN MEMBUAT KELAS BARU DARI MODUL PENGUMUMAN ---
    public function openTambahKelasModal(): void
    {
        $user = Auth::user();
        $this->newKelasNama = '';
        $this->newKelasTingkat = 'TK-A';
        $this->newKelasWaliId = ($user && $user->isGuru() && $user->guru) ? $user->guru->id : null;
        $this->newKelasKapasitas = 20;
        $this->newKelasStatus = 'aktif';
        $this->newKelasDeskripsi = '';
        $this->showTambahKelasModal = true;
    }

    public function closeTambahKelasModal(): void
    {
        $this->showTambahKelasModal = false;
    }

    public function saveNewKelas(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('create', Kelas::class);

        $this->validate([
            'newKelasNama' => 'required|string|max:100',
            'newKelasTingkat' => ['required', 'string', Rule::in(Kelas::allowedLevels())],
            'newKelasKapasitas' => 'required|integer|min:1|max:100',
            'newKelasStatus' => 'required|string|in:aktif,nonaktif',
            'newKelasDeskripsi' => 'nullable|string',
            'newKelasWaliId' => 'nullable|exists:gurus,id',
        ], [
            'newKelasNama.required' => 'Nama rombel/kelas wajib diisi.',
            'newKelasNama.max' => 'Nama kelas maksimal 100 karakter.',
        ]);

        $ta = TahunAjaran::find($this->tahun_ajaran_id) ?? TahunAjaran::active() ?? TahunAjaran::latest()->first();

        $waliId = $this->newKelasWaliId;
        if (!$waliId && Auth::user()->isGuru() && Auth::user()->guru) {
            $waliId = Auth::user()->guru->id;
        }

        $kelas = Kelas::create([
            'nama_kelas' => $this->newKelasNama,
            'tingkat' => $this->newKelasTingkat,
            'tahun_ajaran_id' => $ta?->id,
            'tahun_ajaran' => $ta?->nama ?? '2026/2027',
            'wali_kelas_id' => $waliId,
            'kapasitas' => $this->newKelasKapasitas,
            'status' => $this->newKelasStatus,
            'deskripsi' => $this->newKelasDeskripsi ?: null,
        ]);

        AuditLog::log('create', 'kelas', $kelas->id, "Guru/Admin " . Auth::user()->name . " membuat kelas baru: {$kelas->nama_kelas}");

        if (!in_array($kelas->id, $this->selected_kelas_ids)) {
            $this->selected_kelas_ids[] = $kelas->id;
        }
        $this->kelas_id = $kelas->id;
        $this->target = 'Kelas';

        $this->showTambahKelasModal = false;
        session()->flash('class_created_success', "Alhamdulillah, rombel {$kelas->nama_kelas} berhasil dibuat dan otomatis ditambahkan ke sasaran pengumuman!");
    }

    // --- FITUR MENGGUNAKAN KEMBALI KELAS LAMA UNTUK TAHUN AJARAN INI ---
    public function openGunakanKelasLamaModal(): void
    {
        $user = Auth::user();
        $this->selectedOldKelasId = null;
        $this->oldKelasNewWaliId = ($user && $user->isGuru() && $user->guru) ? $user->guru->id : null;
        $this->showGunakanKelasLamaModal = true;
    }

    public function closeGunakanKelasLamaModal(): void
    {
        $this->showGunakanKelasLamaModal = false;
    }

    public function useOldKelas(int $oldKelasId): void
    {
        \Illuminate\Support\Facades\Gate::authorize('create', Kelas::class);

        $oldKelas = Kelas::findOrFail($oldKelasId);
        $currentTa = TahunAjaran::find($this->tahun_ajaran_id) ?? TahunAjaran::active();

        // Cek apakah kelas dengan nama ini sudah ada di tahun ajaran aktif
        $existingInCurrent = Kelas::where('tahun_ajaran_id', $currentTa?->id)
            ->where('nama_kelas', $oldKelas->nama_kelas)
            ->first();

        if ($existingInCurrent) {
            if (!in_array($existingInCurrent->id, $this->selected_kelas_ids)) {
                $this->selected_kelas_ids[] = $existingInCurrent->id;
            }
            $this->kelas_id = $existingInCurrent->id;
            $this->target = 'Kelas';
            $this->showGunakanKelasLamaModal = false;
            session()->flash('class_created_success', "Rombel {$oldKelas->nama_kelas} sudah tersedia pada tahun ajaran ini dan telah dipilih!");
            return;
        }

        $waliId = $this->oldKelasNewWaliId ?: $oldKelas->wali_kelas_id;
        if (!$waliId && Auth::user()->isGuru() && Auth::user()->guru) {
            $waliId = Auth::user()->guru->id;
        }

        // Buat kelas baru untuk tahun ajaran aktif dengan data historis tetap aman
        $newRombel = Kelas::create([
            'nama_kelas' => $oldKelas->nama_kelas,
            'tingkat' => $oldKelas->tingkat ?: (str_contains($oldKelas->nama_kelas, 'TK-B') ? 'TK-B' : 'TK-A'),
            'tahun_ajaran_id' => $currentTa?->id,
            'tahun_ajaran' => $currentTa?->nama ?? '2026/2027',
            'wali_kelas_id' => $waliId,
            'kapasitas' => $oldKelas->kapasitas ?: 20,
            'status' => 'aktif',
            'deskripsi' => $oldKelas->deskripsi,
        ]);

        AuditLog::log('create', 'kelas', $newRombel->id, "Mengaktifkan kembali rombel historis {$oldKelas->nama_kelas} untuk tahun ajaran {$currentTa?->nama}");

        if (!in_array($newRombel->id, $this->selected_kelas_ids)) {
            $this->selected_kelas_ids[] = $newRombel->id;
        }
        $this->kelas_id = $newRombel->id;
        $this->target = 'Kelas';

        $this->showGunakanKelasLamaModal = false;
        session()->flash('class_created_success', "Rombel {$newRombel->nama_kelas} berhasil diaktifkan kembali untuk tahun ajaran ini tanpa mengubah data historis!");
    }

    protected function getValidationRules(): array
    {
        return [
            'judul' => 'required|string|max:255',
            'kategori' => 'required|string|in:Parenting,Kegiatan,Akademik,Umum',
            'target' => 'required|string|in:Semua,Semua Kelas,Wali Murid,Kelas',
            'tahun_ajaran_id' => 'nullable|integer|exists:tahun_ajarans,id',
            'kelas_id' => 'nullable|integer|exists:kelas,id',
            'selected_kelas_ids' => 'nullable|array',
            'selected_kelas_ids.*' => 'integer|exists:kelas,id',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ];
    }

    public function saveDraft(?PengumumanService $service = null)
    {
        $service = $service ?? app(PengumumanService::class);
        $this->validate($this->getValidationRules(), [
            'judul.required' => 'Judul pengumuman wajib diisi untuk menyimpan draf.',
            'lampiran.max' => 'Ukuran berkas lampiran maksimal 5MB.',
        ]);

        $this->validateClassAuthorization($service);

        $lampiranPath = null;
        if ($this->lampiran) {
            $lampiranPath = $this->lampiran->store('pengumuman', 'public');
        }

        $primaryKelasId = !empty($this->selected_kelas_ids) ? (int) $this->selected_kelas_ids[0] : $this->kelas_id;

        try {
            DB::transaction(function () use ($lampiranPath, $primaryKelasId) {
                $pengumuman = Pengumuman::create([
                    'user_id' => Auth::id(),
                    'judul' => $this->judul,
                    'kategori' => $this->kategori,
                    'target' => $this->target,
                    'kelas_id' => $this->target === 'Kelas' ? $primaryKelasId : null,
                    'tahun_ajaran_id' => in_array($this->target, ['Semua Kelas', 'Kelas']) ? $this->tahun_ajaran_id : null,
                    'tanggal_publish' => !empty($this->tanggalPublish) ? $this->tanggalPublish : null,
                    'tanggal_kegiatan' => !empty($this->tanggal_kegiatan) ? $this->tanggal_kegiatan : null,
                    'waktu_kegiatan' => $this->waktu_kegiatan,
                    'tempat_kegiatan' => $this->tempat_kegiatan,
                    'isi' => $this->isi ?: '-',
                    'lampiran' => $lampiranPath,
                    'status' => 'draft',
                    'is_active' => false,
                ]);

                if ($this->target === 'Semua Kelas') {
                    $allClassIds = Kelas::where('tahun_ajaran_id', $this->tahun_ajaran_id)->pluck('id')->toArray();
                    if (!empty($allClassIds)) {
                        $pengumuman->kelasTargets()->sync($allClassIds);
                    }
                } elseif ($this->target === 'Kelas' && !empty($this->selected_kelas_ids)) {
                    $pengumuman->kelasTargets()->sync($this->selected_kelas_ids);
                }

                AuditLog::log('create', 'pengumumans', $pengumuman->id, "Menyimpan draf pengumuman: {$pengumuman->judul}");

                return $pengumuman;
            });
        } catch (\Throwable $e) {
            if ($lampiranPath && Storage::disk('public')->exists($lampiranPath)) {
                Storage::disk('public')->delete($lampiranPath);
            }
            throw $e;
        }

        session()->flash('success', 'Draf pengumuman berhasil disimpan tanpa mengirimkan notifikasi.');
        return redirect()->route('pengumuman.index');
    }

    public function publish(?PengumumanService $service = null)
    {
        $service = $service ?? app(PengumumanService::class);
        $rules = $this->getValidationRules();
        $rules['selected_kelas_ids'] = 'required_if:target,Kelas|array';
        $rules['tanggalPublish'] = 'required|date';
        $rules['tanggal_kegiatan'] = 'nullable|date';
        $rules['waktu_kegiatan'] = 'nullable|string|max:50';
        $rules['tempat_kegiatan'] = 'nullable|string|max:255';
        $rules['isi'] = 'required|string|min:10';

        $this->validate($rules, [
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
            'isi.min' => 'Isi pengumuman minimal 10 karakter.',
            'selected_kelas_ids.required_if' => 'Mohon pilih minimal satu rombongan belajar / kelas tujuan.',
            'lampiran.max' => 'Ukuran berkas lampiran maksimal 5MB.',
        ]);

        $this->validateClassAuthorization($service);

        $lampiranPath = null;
        if ($this->lampiran) {
            $lampiranPath = $this->lampiran->store('pengumuman', 'public');
        }

        $primaryKelasId = !empty($this->selected_kelas_ids) ? (int) $this->selected_kelas_ids[0] : $this->kelas_id;

        try {
            DB::transaction(function () use ($service, $lampiranPath, $primaryKelasId) {
                $pengumuman = Pengumuman::create([
                    'user_id' => Auth::id(),
                    'judul' => $this->judul,
                    'kategori' => $this->kategori,
                    'target' => $this->target,
                    'kelas_id' => $this->target === 'Kelas' ? $primaryKelasId : null,
                    'tahun_ajaran_id' => in_array($this->target, ['Semua Kelas', 'Kelas']) ? $this->tahun_ajaran_id : null,
                    'tanggal_publish' => $this->tanggalPublish,
                    'tanggal_kegiatan' => !empty($this->tanggal_kegiatan) ? $this->tanggal_kegiatan : null,
                    'waktu_kegiatan' => $this->waktu_kegiatan,
                    'tempat_kegiatan' => $this->tempat_kegiatan,
                    'isi' => $this->isi,
                    'lampiran' => $lampiranPath,
                    'status' => 'published',
                    'is_active' => true,
                ]);

                if ($this->target === 'Semua Kelas') {
                    $allClassIds = Kelas::where('tahun_ajaran_id', $this->tahun_ajaran_id)->pluck('id')->toArray();
                    if (!empty($allClassIds)) {
                        $pengumuman->kelasTargets()->sync($allClassIds);
                    }
                } elseif ($this->target === 'Kelas' && !empty($this->selected_kelas_ids)) {
                    $pengumuman->kelasTargets()->sync($this->selected_kelas_ids);
                }

                // Call service to broadcast notifications with deduplication & retry-safety
                $service->publishAndNotify($pengumuman);
            });
        } catch (\Throwable $e) {
            if ($lampiranPath && Storage::disk('public')->exists($lampiranPath)) {
                Storage::disk('public')->delete($lampiranPath);
            }
            throw $e;
        }

        session()->flash('success', 'Pengumuman sekolah berhasil dipublikasikan dan dinotifikasikan kepada wali murid!');
        return redirect()->route('pengumuman.index');
    }

    protected function validateClassAuthorization(PengumumanService $service): void
    {
        $user = Auth::user();
        if ($user->isAdmin()) {
            return;
        }

        if ($this->target === 'Kelas') {
            if (empty($this->selected_kelas_ids)) {
                throw ValidationException::withMessages([
                    'selected_kelas_ids' => 'Pilih minimal satu kelas tujuan yang Anda ampu.',
                ]);
            }

            foreach ($this->selected_kelas_ids as $cId) {
                if (!$service->canTargetClass((int) $cId, $user)) {
                    throw ValidationException::withMessages([
                        'selected_kelas_ids' => 'Anda tidak memiliki wewenang untuk mengirim pengumuman ke kelas yang dipilih.',
                    ]);
                }
            }
        }
    }

    public function render(PengumumanService $service)
    {
        $user = Auth::user();
        $authorizedClasses = $service->getAuthorizedClasses($user, $this->tahun_ajaran_id);
        $tahunAjaranList = TahunAjaran::orderBy('tanggal_mulai', 'desc')->get();

        // Data pendukung modal tambah kelas & gunakan kelas lama (hanya dimuat saat modal dibuka)
        $historicalClasses = $this->showGunakanKelasLamaModal
            ? Kelas::with('waliKelas')
                ->where(function ($q) {
                    $q->where('tahun_ajaran_id', '!=', $this->tahun_ajaran_id)
                        ->orWhereNull('tahun_ajaran_id');
                })
                ->orderBy('nama_kelas')
                ->get()
            : collect();

        $activeGurus = ($this->showTambahKelasModal || $this->showGunakanKelasLamaModal)
            ? Guru::where('is_active', true)
                ->where('status', 'aktif')
                ->orderBy('nama_lengkap')
                ->get()
            : collect();

        return view('livewire.pengumuman.create', [
            'authorizedClasses' => $authorizedClasses,
            'isAdmin' => $user->isAdmin(),
            'tahunAjaranList' => $tahunAjaranList,
            'historicalClasses' => $historicalClasses,
            'activeGurus' => $activeGurus,
        ]);
    }
}
