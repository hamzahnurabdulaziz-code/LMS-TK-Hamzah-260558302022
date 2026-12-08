<?php

namespace App\Livewire\Kelas;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\SiswaService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Promosi extends Component
{
    public string $sourceKelasId = '';
    public string $mode = 'naik_kelas';
    public string $targetKelasId = '';
    public array $selectedSiswaIds = [];
    public bool $selectAll = false;

    public function mount(): void
    {
        $this->authorizeAdmin();

        $firstActiveClass = Kelas::where('status', 'aktif')->orderBy('nama_kelas')->first();
        if ($firstActiveClass) {
            $this->sourceKelasId = (string) $firstActiveClass->id;
        }
    }

    protected function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->isAdmin() && $user->isAccountActive(),
            403,
            'Promosi kenaikan kelas dan kelulusan massal hanya dapat dijalankan oleh Administrator.'
        );
    }

    public function updatedSourceKelasId(): void
    {
        $this->selectedSiswaIds = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll(bool $value): void
    {
        if (!$value) {
            $this->selectedSiswaIds = [];

            return;
        }

        $this->selectedSiswaIds = $this->eligibleStudentsQuery()
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id)
            ->all();
    }

    protected function eligibleStudentsQuery()
    {
        return Siswa::query()
            ->where('status', 'aktif')
            ->when($this->sourceKelasId !== '' && is_numeric($this->sourceKelasId), function ($q) {
                $q->where('kelas_id', (int) $this->sourceKelasId);
            })
            ->orderBy('nama_lengkap');
    }

    public function executePromotion(SiswaService $siswaService): void
    {
        $this->authorizeAdmin();

        $rules = [
            'mode' => ['required', 'in:naik_kelas,lulus'],
            'selectedSiswaIds' => ['required', 'array', 'min:1'],
            'selectedSiswaIds.*' => ['integer', 'exists:siswas,id'],
        ];

        if ($this->mode === 'naik_kelas') {
            $rules['targetKelasId'] = ['required', 'exists:kelas,id'];
        }

        $this->validate($rules, [
            'selectedSiswaIds.required' => 'Pilih minimal satu santri yang akan diproses.',
            'selectedSiswaIds.min' => 'Pilih minimal satu santri yang akan diproses.',
            'targetKelasId.required' => 'Pilih rombel/kelas tujuan untuk proses kenaikan kelas.',
        ]);

        if ($this->mode === 'naik_kelas' && $this->sourceKelasId !== '' && (int) $this->targetKelasId === (int) $this->sourceKelasId) {
            $this->addError('targetKelasId', 'Kelas tujuan kenaikan kelas harus berbeda dari kelas asal.');

            return;
        }

        $sourceKelas = $this->sourceKelasId !== '' ? Kelas::with('tahunAjaran')->find((int) $this->sourceKelasId) : null;
        $targetKelas = $this->mode === 'naik_kelas' ? Kelas::with('tahunAjaran')->findOrFail((int) $this->targetKelasId) : null;
        $sourceTa = $sourceKelas?->tahunAjaran ?? TahunAjaran::active();
        $targetTa = $targetKelas?->tahunAjaran ?? TahunAjaran::active();

        try {
            $result = $siswaService->promoteStudents(
                $this->selectedSiswaIds,
                $this->mode,
                $targetKelas,
                $sourceTa,
                $targetTa,
                Auth::user()
            );

            $this->selectedSiswaIds = [];
            $this->selectAll = false;

            $actionLabel = $this->mode === 'lulus'
                ? 'diluluskan'
                : "dipindahkan ke {$result['target_label']}";

            session()->flash(
                'success',
                "Proses berhasil! {$result['processed']} santri {$actionLabel} (dilewati: {$result['skipped']}). Riwayat kelas dan rapor semester sebelumnya tetap tersimpan utuh."
            );
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $this->authorizeAdmin();

        $allClasses = Kelas::with('tahunAjaran')
            ->orderByDesc('status')
            ->orderBy('nama_kelas')
            ->get();

        $activeTargetClasses = $allClasses->where('status', 'aktif');
        $students = $this->eligibleStudentsQuery()->with('kelasModel.tahunAjaran')->get();

        return view('livewire.kelas.promosi', [
            'allClasses' => $allClasses,
            'activeTargetClasses' => $activeTargetClasses,
            'students' => $students,
        ]);
    }
}
