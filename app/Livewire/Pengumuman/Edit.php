<?php

namespace App\Livewire\Pengumuman;

use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\TahunAjaran;
use App\Services\GeminiAiService;
use App\Services\PengumumanService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    #[Locked]
    public Pengumuman $pengumuman;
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
    #[Locked]
    public ?string $existingLampiran = null;
    #[Locked]
    public ?string $existingLampiranUrl = null;
    public bool $isActive = true;
    public string $status = 'published';

    // AI Modal State
    public bool $showAiModal = false;
    public string $aiTopik = '';
    public string $aiDetail = '';
    public bool $aiLoading = false;

    // Preview Modal State
    public bool $showPreviewModal = false;

    public function mount(Pengumuman $pengumuman, PengumumanService $service): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        // Only Admin or the creator teacher can edit
        if (!$user->isAdmin() && $pengumuman->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak untuk mengedit pengumuman yang dibuat oleh pengguna lain.');
        }

        $this->pengumuman = $pengumuman;
        $this->judul = $pengumuman->judul;
        $this->kategori = $pengumuman->kategori ?: 'Umum';
        $this->target = $pengumuman->target ?: 'Semua';
        $this->kelas_id = $pengumuman->kelas_id;
        $this->tahun_ajaran_id = $pengumuman->tahun_ajaran_id ?? optional(TahunAjaran::active())->id;
        $this->tanggalPublish = $pengumuman->tanggal_publish ? $pengumuman->tanggal_publish->format('Y-m-d') : date('Y-m-d');
        $this->tanggal_kegiatan = $pengumuman->tanggal_kegiatan ? $pengumuman->tanggal_kegiatan->format('Y-m-d') : null;
        $this->waktu_kegiatan = $pengumuman->waktu_kegiatan;
        $this->tempat_kegiatan = $pengumuman->tempat_kegiatan;
        $this->isi = $pengumuman->isi;
        $this->existingLampiran = $pengumuman->lampiran;
        $this->existingLampiranUrl = $pengumuman->lampiran_url;
        $this->isActive = (bool) $pengumuman->is_active;
        $this->status = $pengumuman->status ?: 'published';

        $pivotClassIds = $pengumuman->kelasTargets()->pluck('kelas.id')->toArray();
        if ($this->kelas_id && !in_array($this->kelas_id, $pivotClassIds)) {
            $pivotClassIds[] = $this->kelas_id;
        }
        $this->selected_kelas_ids = $pivotClassIds;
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
            session()->flash('ai_success', 'Pengumuman berhasil disempurnakan oleh Asisten AI!');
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
        ]);

        $this->showPreviewModal = true;
    }

    public function closePreview(): void
    {
        $this->showPreviewModal = false;
    }

    public function removeExistingLampiran(): void
    {
        $this->existingLampiran = null;
        $this->existingLampiranUrl = null;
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
        $this->validate($this->getValidationRules());

        $this->validateClassAuthorization($service);

        $oldLampiran = $this->pengumuman->lampiran;
        $newLampiran = null;
        $lampiranPath = $this->existingLampiran;
        if ($this->lampiran) {
            $newLampiran = $this->lampiran->store('pengumuman', 'public');
            $lampiranPath = $newLampiran;
        }

        $primaryKelasId = !empty($this->selected_kelas_ids) ? (int) $this->selected_kelas_ids[0] : $this->kelas_id;

        try {
            DB::transaction(function () use ($service, $oldLampiran, $lampiranPath, $primaryKelasId) {
                $this->pengumuman->update([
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
                    $this->pengumuman->kelasTargets()->sync($allClassIds);
                } elseif ($this->target === 'Kelas' && !empty($this->selected_kelas_ids)) {
                    $this->pengumuman->kelasTargets()->sync($this->selected_kelas_ids);
                } else {
                    $this->pengumuman->kelasTargets()->detach();
                }

                AuditLog::log('update', 'pengumumans', $this->pengumuman->id, "Menyimpan draf pengumuman: {$this->pengumuman->judul}");

                if ($oldLampiran && $oldLampiran !== $lampiranPath) {
                    $service->deleteAttachmentAfterCommit($oldLampiran, $this->pengumuman->id);
                }
            });
        } catch (\Throwable $e) {
            if ($newLampiran && Storage::disk('public')->exists($newLampiran)) {
                Storage::disk('public')->delete($newLampiran);
            }
            throw $e;
        }

        session()->flash('success', 'Draf pengumuman berhasil diperbarui.');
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

        $this->validate($rules);

        $this->validateClassAuthorization($service);

        $oldLampiran = $this->pengumuman->lampiran;
        $newLampiran = null;
        $lampiranPath = $this->existingLampiran;
        if ($this->lampiran) {
            $newLampiran = $this->lampiran->store('pengumuman', 'public');
            $lampiranPath = $newLampiran;
        }

        $primaryKelasId = !empty($this->selected_kelas_ids) ? (int) $this->selected_kelas_ids[0] : $this->kelas_id;

        $wasDraft = $this->pengumuman->isDraft();

        try {
            DB::transaction(function () use ($service, $oldLampiran, $lampiranPath, $primaryKelasId, $wasDraft) {
                $this->pengumuman->update([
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
                    $this->pengumuman->kelasTargets()->sync($allClassIds);
                } elseif ($this->target === 'Kelas' && !empty($this->selected_kelas_ids)) {
                    $this->pengumuman->kelasTargets()->sync($this->selected_kelas_ids);
                } else {
                    $this->pengumuman->kelasTargets()->detach();
                }

                AuditLog::log('update', 'pengumumans', $this->pengumuman->id, "Memperbarui pengumuman: {$this->pengumuman->judul}");

                if ($wasDraft) {
                    $service->publishAndNotify($this->pengumuman);
                }

                if ($oldLampiran && $oldLampiran !== $lampiranPath) {
                    $service->deleteAttachmentAfterCommit($oldLampiran, $this->pengumuman->id);
                }
            });
        } catch (\Throwable $e) {
            if ($newLampiran && Storage::disk('public')->exists($newLampiran)) {
                Storage::disk('public')->delete($newLampiran);
            }
            throw $e;
        }

        if ($wasDraft) {
            session()->flash('success', 'Pengumuman berhasil diterbitkan dan notifikasi telah dikirimkan ke wali murid!');
        } else {
            session()->flash('success', 'Perubahan pengumuman sekolah berhasil disimpan!');
        }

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
                    'selected_kelas_ids' => 'Pilih minimal satu rombel / kelas tujuan.',
                ]);
            }

            foreach ($this->selected_kelas_ids as $cId) {
                if (!$service->canTargetClass((int) $cId, $user)) {
                    throw ValidationException::withMessages([
                        'selected_kelas_ids' => 'Anda tidak memiliki wewenang untuk memilih kelas di luar rombel binaan Anda.',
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

        return view('livewire.pengumuman.edit', [
            'authorizedClasses' => $authorizedClasses,
            'isAdmin' => $user->isAdmin(),
            'tahunAjaranList' => $tahunAjaranList,
        ]);
    }
}
