<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use App\Services\GuruExcelService;
use App\Services\GuruManagementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Import extends Component
{
    use WithFileUploads;

    public $file;
    public bool $sendInvitations = false;

    #[Locked]
    public ?array $previewResult = null;

    #[Locked]
    public ?array $importSummary = null;
    public string $errorMessage = '';

    public function mount(): void
    {
        Gate::authorize('import', Guru::class);
    }

    public function previewUpload(): void
    {
        Gate::authorize('import', Guru::class);
        $this->errorMessage = '';
        $this->importSummary = null;

        $this->validate([
            'file' => ['required', 'file', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
            'file.max' => 'Ukuran file import maksimal 5 MB.',
        ]);

        try {
            $parsed = app(GuruExcelService::class)->parseAndValidateUpload($this->file);
            if (!$parsed['header_valid']) {
                $this->errorMessage = (string) ($parsed['error'] ?? 'Struktur kolom file tidak valid.');
                $this->previewResult = null;
                return;
            }
            $this->previewResult = $parsed;
        } catch (\Throwable $e) {
            $this->previewResult = null;
            $this->errorMessage = $e->getMessage();
        }
    }

    public function confirmImport(): void
    {
        Gate::authorize('import', Guru::class);

        if (!$this->previewResult || empty($this->previewResult['valid_rows'])) {
            $this->errorMessage = 'Tidak ada baris data guru yang valid untuk disimpan.';
            return;
        }

        if (!empty($this->previewResult['invalid_rows'])) {
            $this->errorMessage = 'Terdapat baris yang belum valid/duplikat pada preview. Perbaiki file Excel lalu upload ulang agar proses import berlangsung bersih (all-or-nothing).';
            return;
        }

        try {
            $summary = app(GuruExcelService::class)->commitImport(
                $this->previewResult['valid_rows'],
                $this->sendInvitations,
                app(GuruManagementService::class),
                Auth::user()
            );

            $this->importSummary = $summary;
            $this->previewResult = null;
            $this->file = null;
            session()->flash('success', "Berhasil mengimport {$summary['created']} data tenaga pendidik ke MySQL.");
        } catch (\Throwable $e) {
            $this->errorMessage = 'Import dibatalkan secara aman (rollback transaksi): ' . $e->getMessage();
        }
    }

    public function resetUpload(): void
    {
        $this->file = null;
        $this->previewResult = null;
        $this->importSummary = null;
        $this->errorMessage = '';
    }

    public function render()
    {
        return view('livewire.guru.import');
    }
}
