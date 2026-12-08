<?php

namespace App\Livewire\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\GuruInvitationService;
use App\Services\GuruManagementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'aktif';
    public string $jabatanFilter = '';
    public string $kelasFilter = '';
    public string $tahunAjaranFilter = '';
    public string $sortBy = 'nama_lengkap';
    public string $sortDir = 'asc';
    public int $perPage = 10;

    // Bulk Selection
    public array $selectedIds = [];
    public ?array $bulkResult = null;

    // Modal Nonaktifkan Guru
    public bool $showDeactivateModal = false;
    #[Locked]
    public ?int $selectedGuruId = null;
    public ?Guru $selectedGuru = null;
    public string $alasanNonaktif = '';
    public ?int $replacementWaliId = null;
    public bool $unassignWaliKelas = false;
    public $activeKelasAmpuan = [];

    // Modal Arsip & Hapus Permanen
    public bool $showDeleteModal = false;
    #[Locked]
    public ?int $deleteGuruId = null;
    public ?Guru $deleteGuru = null;
    public ?array $deleteSafetyCheck = null;

    // Modal Atur Wali Kelas
    public bool $showWaliModal = false;
    #[Locked]
    public ?int $waliGuruId = null;
    public ?Guru $waliGuru = null;
    public ?int $assignKelasId = null;
    public ?int $assignTahunAjaranId = null;
    public string $assignCatatan = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => 'aktif'],
        'jabatanFilter' => ['except' => ''],
        'kelasFilter' => ['except' => ''],
        'tahunAjaranFilter' => ['except' => ''],
        'sortBy' => ['except' => 'nama_lengkap'],
        'sortDir' => ['except' => 'asc'],
    ];

    public function mount(): void
    {
        Gate::authorize('viewAny', Guru::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->selectedIds = [];
        $this->resetPage();
    }

    public function updatingJabatanFilter(): void
    {
        $this->resetPage();
    }

    public function updatingKelasFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTahunAjaranFilter(): void
    {
        $this->resetPage();
    }

    public function filterByStatus(string $status): void
    {
        $this->statusFilter = $status;
        $this->selectedIds = [];
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        $allowed = ['nama_lengkap', 'nip', 'jabatan', 'status', 'tanggal_mulai_mengajar'];
        if (!in_array($column, $allowed, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'asc';
        }
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->jabatanFilter = '';
        $this->kelasFilter = '';
        $this->tahunAjaranFilter = '';
        $this->selectedIds = [];
        $this->resetPage();
    }

    public function confirmDeactivate(int $guruId): void
    {
        $guru = Guru::with('kelasAmpuan')->findOrFail($guruId);
        Gate::authorize('deactivate', $guru);

        $this->selectedGuruId = $guru->id;
        $this->selectedGuru = $guru;
        $this->activeKelasAmpuan = $guru->getActiveKelasAmpuan();
        $this->alasanNonaktif = '';
        $this->replacementWaliId = null;
        $this->unassignWaliKelas = false;
        $this->resetErrorBag();
        $this->showDeactivateModal = true;
    }

    public function closeDeactivateModal(): void
    {
        $this->showDeactivateModal = false;
        $this->selectedGuruId = null;
        $this->selectedGuru = null;
        $this->activeKelasAmpuan = [];
    }

    public function deactivateGuru(): void
    {
        $guru = Guru::findOrFail($this->selectedGuruId);
        Gate::authorize('deactivate', $guru);

        try {
            app(GuruManagementService::class)->deactivateGuru(
                $guru,
                $this->alasanNonaktif,
                $this->replacementWaliId,
                $this->unassignWaliKelas,
                Auth::user()
            );
        } catch (\InvalidArgumentException $e) {
            $this->addError('replacementWaliId', $e->getMessage());
            return;
        }

        $this->closeDeactivateModal();
        session()->flash('success', "Tenaga Pendidik {$guru->nama_lengkap} berhasil dinonaktifkan. Data historis dan akses sesi lama ditangani dengan aman.");
    }

    public function archiveGuru(int $guruId): void
    {
        $guru = Guru::findOrFail($guruId);
        Gate::authorize('archive', $guru);

        try {
            app(GuruManagementService::class)->archiveGuru($guru, Auth::user());
            session()->flash('success', "Data guru {$guru->nama_lengkap} berhasil dipindahkan ke Arsip Guru.");
        } catch (\InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function restoreGuru(int $guruId): void
    {
        $guru = Guru::findOrFail($guruId);
        Gate::authorize('restore', $guru);

        app(GuruManagementService::class)->restoreGuru($guru, Auth::user());
        session()->flash('success', "Alhamdulillah, guru {$guru->nama_lengkap} berhasil diaktifkan kembali.");
    }

    public function confirmDelete(int $guruId): void
    {
        $guru = Guru::findOrFail($guruId);
        Gate::authorize('delete', $guru);

        $this->deleteGuruId = $guru->id;
        $this->deleteGuru = $guru;
        $this->deleteSafetyCheck = $guru->checkSafeDeletion();
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deleteGuruId = null;
        $this->deleteGuru = null;
        $this->deleteSafetyCheck = null;
    }

    public function deletePermanently(?int $guruId = null): void
    {
        $targetId = $guruId ?? $this->deleteGuruId;
        $guru = Guru::findOrFail($targetId);
        Gate::authorize('delete', $guru);

        $result = app(GuruManagementService::class)->deletePermanently($guru, Auth::user());
        $this->closeDeleteModal();

        if (!$result['deleted']) {
            session()->flash('error', "Penghapusan ditolak: {$result['reason']} Silakan gunakan opsi Nonaktifkan atau Arsipkan.");
            return;
        }

        session()->flash('success', $result['reason']);
    }

    public function openWaliModal(int $guruId): void
    {
        $guru = Guru::findOrFail($guruId);
        Gate::authorize('assignWaliKelas', Guru::class);

        $activeTa = TahunAjaran::active() ?? TahunAjaran::latest('id')->first();
        $this->waliGuruId = $guru->id;
        $this->waliGuru = $guru;
        $this->assignTahunAjaranId = $activeTa?->id;
        $this->assignKelasId = $guru->getActiveKelasAmpuan()->first()?->id;
        $this->assignCatatan = '';
        $this->resetErrorBag();
        $this->showWaliModal = true;
    }

    public function closeWaliModal(): void
    {
        $this->showWaliModal = false;
        $this->waliGuruId = null;
        $this->waliGuru = null;
    }

    public function saveWaliAssignment(): void
    {
        Gate::authorize('assignWaliKelas', Guru::class);
        $this->validate([
            'assignKelasId' => ['required', 'integer', 'exists:kelas,id'],
            'assignTahunAjaranId' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'assignCatatan' => ['nullable', 'string', 'max:255'],
        ], [
            'assignKelasId.required' => 'Pilih kelas yang akan ditugaskan.',
            'assignTahunAjaranId.required' => 'Pilih tahun ajaran penugasan.',
        ]);

        $guru = Guru::findOrFail($this->waliGuruId);

        try {
            app(GuruManagementService::class)->assignWaliKelas(
                $guru,
                (int) $this->assignKelasId,
                (int) $this->assignTahunAjaranId,
                $this->assignCatatan,
                Auth::user()
            );
            $this->closeWaliModal();
            session()->flash('success', "Penugasan wali kelas untuk {$guru->nama_lengkap} berhasil disimpan tanpa menimpa histori tahun ajaran lain.");
        } catch (\InvalidArgumentException $e) {
            $this->addError('assignKelasId', $e->getMessage());
        }
    }

    public function sendInvitation(int $guruId): void
    {
        $guru = Guru::with('user')->findOrFail($guruId);
        Gate::authorize('invite', $guru);

        try {
            $res = app(GuruInvitationService::class)->resendInvitation($guru, Auth::user());
            session()->flash($res['sent'] ? 'success' : 'error', $res['message']);
        } catch (\InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function bulkDeactivate(): void
    {
        $user = Auth::user();
        if (!$user || !$user->canManageTeachers()) {
            abort(403);
        }

        if (empty($this->selectedIds)) {
            session()->flash('error', 'Pilih minimal satu Guru terlebih dahulu.');
            return;
        }

        $res = app(GuruManagementService::class)->bulkProcess($this->selectedIds, 'deactivate', $user);
        $this->bulkResult = array_merge($res, ['action' => 'Nonaktifkan']);
        $this->selectedIds = [];
    }

    public function bulkArchive(): void
    {
        $user = Auth::user();
        if (!$user || !$user->canManageTeachers()) {
            abort(403);
        }

        if (empty($this->selectedIds)) {
            session()->flash('error', 'Pilih minimal satu Guru terlebih dahulu.');
            return;
        }

        $res = app(GuruManagementService::class)->bulkProcess($this->selectedIds, 'archive', $user);
        $this->bulkResult = array_merge($res, ['action' => 'Arsipkan']);
        $this->selectedIds = [];
    }

    public function render()
    {
        $query = Guru::with(['user', 'kelasAmpuan', 'latestInvitation']);

        if ($this->search !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('nama_lengkap', 'like', '%' . $term . '%')
                    ->orWhere('nip', 'like', '%' . $term . '%')
                    ->orWhere('jabatan', 'like', '%' . $term . '%')
                    ->orWhere('email', 'like', '%' . $term . '%');
            });
        }

        if ($this->jabatanFilter !== '') {
            $query->where('jabatan', $this->jabatanFilter);
        }

        if ($this->kelasFilter !== '') {
            $kelasId = (int) $this->kelasFilter;
            $query->whereHas('kelasAmpuan', fn ($q) => $q->where('kelas.id', $kelasId));
        }

        if ($this->tahunAjaranFilter !== '') {
            $taId = (int) $this->tahunAjaranFilter;
            $query->whereHas('riwayatMengajars', fn ($q) => $q->where('tahun_ajaran_id', $taId));
        }

        if ($this->statusFilter === 'aktif') {
            $query->where('is_active', true)->where('status', 'aktif');
        } elseif ($this->statusFilter === 'tidak_aktif') {
            $query->where(function ($q) {
                $q->where('is_active', false)->orWhere('status', 'tidak_aktif');
            })->where('status', '!=', 'arsip');
        } elseif ($this->statusFilter === 'arsip') {
            $query->where('status', 'arsip');
        }

        $sortColumn = in_array($this->sortBy, ['nama_lengkap', 'nip', 'jabatan', 'status', 'tanggal_mulai_mengajar'], true)
            ? $this->sortBy
            : 'nama_lengkap';
        $sortDirection = $this->sortDir === 'desc' ? 'desc' : 'asc';

        $gurus = $query->orderBy($sortColumn, $sortDirection)->paginate($this->perPage);

        $guruStats = Guru::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 AND status = 'aktif' THEN 1 ELSE 0 END) as aktif,
            SUM(CASE WHEN status != 'arsip' AND (status = 'tidak_aktif' OR is_active = 0) THEN 1 ELSE 0 END) as tidak_aktif,
            SUM(CASE WHEN status = 'arsip' THEN 1 ELSE 0 END) as arsip
        ")->first();

        $totalGurus = (int) ($guruStats->total ?? 0);
        $totalAktif = (int) ($guruStats->aktif ?? 0);
        $totalTidakAktif = (int) ($guruStats->tidak_aktif ?? 0);
        $totalArsip = (int) ($guruStats->arsip ?? 0);

        $activeTa = TahunAjaran::active();
        $kelasQuery = Kelas::where('status', 'aktif')->whereNotNull('wali_kelas_id');
        if ($activeTa) {
            $kelasQuery->where('tahun_ajaran_id', $activeTa->id);
        }
        $totalWaliKelas = $kelasQuery->distinct('wali_kelas_id')->count('wali_kelas_id');

        $availableReplacementGurus = $this->showDeactivateModal
            ? Guru::where('is_active', true)
                ->where('status', 'aktif')
                ->where('id', '!=', $this->selectedGuruId ?? 0)
                ->orderBy('nama_lengkap')
                ->get()
            : collect();

        $jabatanOptions = Guru::whereNotNull('jabatan')
            ->where('jabatan', '!=', '')
            ->distinct()
            ->orderBy('jabatan')
            ->pluck('jabatan');

        $kelasOptions = Kelas::with('tahunAjaran')->orderBy('nama_kelas')->get();
        $tahunAjaranOptions = TahunAjaran::orderByDesc('status')->orderByDesc('nama')->get();

        $user = Auth::user();
        $canManage = $user ? $user->canManageTeachers() : false;

        return view('livewire.guru.index', [
            'gurus' => $gurus,
            'totalGurus' => $totalGurus,
            'totalAktif' => $totalAktif,
            'totalTidakAktif' => $totalTidakAktif,
            'totalArsip' => $totalArsip,
            'totalWaliKelas' => $totalWaliKelas,
            'availableReplacementGurus' => $availableReplacementGurus,
            'jabatanOptions' => $jabatanOptions,
            'kelasOptions' => $kelasOptions,
            'tahunAjaranOptions' => $tahunAjaranOptions,
            'activeTa' => $activeTa,
            'isAdmin' => $user ? $user->isAdmin() : false,
            'canManage' => $canManage,
        ]);
    }
}
