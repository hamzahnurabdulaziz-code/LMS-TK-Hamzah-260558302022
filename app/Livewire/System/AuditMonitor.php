<?php

namespace App\Livewire\System;

use App\Models\AuditLog;
use App\Models\BackupLog;
use App\Support\PathSanitizer;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AuditMonitor extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterAksi = '';
    public string $filterTabel = '';

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    protected function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->isAdmin() && $user->isAccountActive(),
            403,
            'Pemantauan jejak audit dan cadangan sistem hanya dapat diakses oleh Administrator.'
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterAksi(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTabel(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filterAksi = '';
        $this->filterTabel = '';
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeAdmin();

        $auditQuery = AuditLog::with('user:id,name,role')
            ->when(trim($this->search) !== '', function ($q) {
                $kw = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($kw) {
                    $sub->where('keterangan', 'like', $kw)
                        ->orWhere('aksi', 'like', $kw)
                        ->orWhere('nama_tabel', 'like', $kw)
                        ->orWhereHas('user', static fn ($uq) => $uq->where('name', 'like', $kw)->orWhere('email', 'like', $kw));
                });
            })
            ->when($this->filterAksi !== '', fn ($q) => $q->where('aksi', $this->filterAksi))
            ->when($this->filterTabel !== '', fn ($q) => $q->where('nama_tabel', $this->filterTabel))
            ->orderByDesc('id');

        $availableActions = AuditLog::query()
            ->select('aksi')
            ->whereNotNull('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->limit(40)
            ->pluck('aksi');

        $availableTables = AuditLog::query()
            ->select('nama_tabel')
            ->whereNotNull('nama_tabel')
            ->distinct()
            ->orderBy('nama_tabel')
            ->limit(40)
            ->pluck('nama_tabel');

        $auditLogs = $auditQuery->paginate(15);
        $auditLogs->getCollection()->transform(static function (AuditLog $log) {
            $log->setAttribute('keterangan', PathSanitizer::redactSensitivePaths($log->keterangan));

            return $log;
        });

        $backupLogs = BackupLog::query()
            ->select(['id', 'jenis', 'status', 'started_at', 'completed_at', 'file_path', 'file_size', 'created_at'])
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('livewire.system.audit-monitor', [
            'auditLogs' => $auditLogs,
            'availableActions' => $availableActions,
            'availableTables' => $availableTables,
            'backupLogs' => $backupLogs,
        ]);
    }
}
