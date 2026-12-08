<?php

namespace App\Livewire\Absensi;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\AttendanceService;
use App\Services\SuratIzinService;
use Carbon\Carbon;
use DomainException;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Index extends Component
{
    public string $tanggal = '';
    public string $kelas_id = '';
    public string $status_filter = '';
    public string $search = '';

    // Status map: [siswa_id => ['status' => 'hadir', 'keterangan' => '...']]
    public array $kehadiran = [];

    // Real-time flash toast
    public string $toastMessage = '';
    public string $errorMessage = '';
    public string $lastSavedAt = '';

    public function mount()
    {
        $this->tanggal = (string) request('tanggal', Carbon::now()->toDateString());
        $this->tanggal = $this->safeDateString();
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());

        if (request('kelas_id')) {
            $reqKelasId = (int) request('kelas_id');
            if ($allowedKelasIds !== null && !in_array($reqKelasId, $allowedKelasIds, true)) {
                abort(403, 'Anda hanya berwenang mengelola presensi pada kelas yang Anda ampu.');
            }
            $this->kelas_id = (string) $reqKelasId;
        } elseif ($allowedKelasIds !== null) {
            $this->kelas_id = !empty($allowedKelasIds) ? (string) $allowedKelasIds[0] : '';
        }
        $this->loadData();
    }

    public function updatedTanggal()
    {
        $this->tanggal = $this->safeDateString();
        $this->loadData();
    }

    public function updatedKelasId()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && $this->kelas_id !== '' && !in_array((int) $this->kelas_id, $allowedKelasIds, true)) {
            $this->kelas_id = !empty($allowedKelasIds) ? (string) $allowedKelasIds[0] : '';
        }
        $this->loadData();
    }

    public function updatedStatusFilter()
    {
        $this->loadData();
    }

    protected ?\Illuminate\Support\Collection $cachedSiswas = null;

    public function loadData()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && empty($allowedKelasIds)) {
            $this->cachedSiswas = collect();
            $this->kehadiran = [];
            return;
        }

        $query = Siswa::with('kelasModel')->where('status', 'aktif');

        if ($allowedKelasIds !== null) {
            $query->whereIn('kelas_id', $allowedKelasIds);
        }

        if (!empty($this->kelas_id)) {
            $query->where('kelas_id', (int) $this->kelas_id);
        }

        $siswas = $query->orderBy('nama_lengkap')->get();
        $this->cachedSiswas = $siswas;
        $tanggalStr = $this->safeDateString();

        $absensiMap = $siswas->isEmpty()
            ? collect()
            : Absensi::where('tanggal', $tanggalStr)
                ->whereIn('siswa_id', $siswas->pluck('id'))
                ->get()
                ->keyBy('siswa_id');

        $this->kehadiran = [];
        foreach ($siswas as $s) {
            $record = $absensiMap->get($s->id);
            $rawStatus = $record ? strtolower($record->status_hadir) : 'belum_diabsen';
            $status = in_array($rawStatus, ['alpa', 'alpha']) ? 'alpa' : $rawStatus;

            $this->kehadiran[$s->id] = [
                'id' => $record?->id,
                'status' => $status,
                'recorded' => (bool) $record,
                'keterangan' => $record ? ($record->keterangan ?? '') : '',
                'approval_status' => $record?->approval_status,
                'catatan_persetujuan' => $record?->catatan_persetujuan,
            ];
        }
    }

    private function authorizeStudentAccess(int $siswaId): Siswa
    {
        $siswa = Siswa::with('kelasModel')->findOrFail($siswaId);
        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            if (!$user->guru || (int) ($siswa->kelasModel?->wali_kelas_id ?? 0) !== (int) $user->guru->id) {
                abort(403, 'Anda hanya berwenang mengelola presensi santri pada kelas yang Anda ampu.');
            }
        }

        return $siswa;
    }

    private function safeDateString(): string
    {
        try {
            if (trim($this->tanggal) === '') {
                return Carbon::today()->toDateString();
            }

            return Carbon::parse($this->tanggal)
                ->timezone(config('app.timezone', 'Asia/Jakarta'))
                ->toDateString();
        } catch (\Throwable) {
            return Carbon::today()->toDateString();
        }
    }

    public function setStatus(int $siswaId, string $status)
    {
        $this->errorMessage = '';
        $rawStatus = strtolower($status);
        $finalStatus = in_array($rawStatus, ['alpa', 'alpha'], true) ? 'alpa' : $rawStatus;

        if (!in_array($finalStatus, ['hadir', 'sakit', 'izin', 'alpa'], true)) {
            return;
        }

        $this->authorizeStudentAccess($siswaId);

        $currentUser = Auth::user();
        $guruId = $currentUser?->guru?->id;
        $tanggalStr = $this->safeDateString();
        $rawKeterangan = trim((string) ($this->kehadiran[$siswaId]['keterangan'] ?? ''));
        $keterangan = $rawKeterangan !== '' ? mb_substr($rawKeterangan, 0, 255) : null;

        try {
            $record = app(AttendanceService::class)->recordSingleStatus(
                $siswaId,
                $tanggalStr,
                $finalStatus,
                $guruId,
                $keterangan,
                true
            );
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->kehadiran[$siswaId]['id'] = $record->id;
        $this->kehadiran[$siswaId]['status'] = $finalStatus;
        $this->kehadiran[$siswaId]['recorded'] = true;
        $this->kehadiran[$siswaId]['approval_status'] = $record->approval_status;
        $this->lastSavedAt = Carbon::now()->format('H:i:s');
        $this->toastMessage = "Presensi santri berhasil disimpan ({$finalStatus})";
    }

    public function saveKeterangan(int $siswaId, ?string $keterangan = null)
    {
        $this->errorMessage = '';
        $this->authorizeStudentAccess($siswaId);

        $ket = trim((string) ($keterangan ?? ($this->kehadiran[$siswaId]['keterangan'] ?? '')));
        if (mb_strlen($ket) > 255) {
            $ket = mb_substr($ket, 0, 255);
        }

        $tanggalStr = $this->safeDateString();
        $guruId = Auth::user()?->guru?->id;
        $currentStatus = $this->kehadiran[$siswaId]['status'] ?? 'hadir';

        try {
            $record = app(AttendanceService::class)->saveSingleKeterangan(
                $siswaId,
                $tanggalStr,
                $ket,
                $guruId,
                $currentStatus
            );
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->kehadiran[$siswaId]['id'] = $record->id;
        $this->kehadiran[$siswaId]['status'] = strtolower($record->status_hadir);
        $this->kehadiran[$siswaId]['recorded'] = true;
        $this->kehadiran[$siswaId]['keterangan'] = $ket;
        $this->lastSavedAt = Carbon::now()->format('H:i:s');
        $this->toastMessage = 'Catatan santri berhasil disimpan';
    }

    public function setBatchStatus(string $status, bool $preserveSakitIzin = false)
    {
        $this->errorMessage = '';
        $rawStatus = strtolower($status);
        $finalStatus = in_array($rawStatus, ['alpa', 'alpha'], true) ? 'alpa' : $rawStatus;

        if (!in_array($finalStatus, ['hadir', 'sakit', 'izin', 'alpa'], true)) {
            return;
        }

        $siswaIds = array_map('intval', array_keys($this->kehadiran));
        if (empty($siswaIds)) {
            return;
        }

        // Batasi pembaruan massal agar sesuai dengan kelas dan pencarian aktif
        $scopedQuery = Siswa::whereIn('id', $siswaIds)->where('status', 'aktif');
        if (!empty($this->kelas_id)) {
            $scopedQuery->where('kelas_id', (int) $this->kelas_id);
        }
        $search = trim($this->search);
        if ($search !== '') {
            $scopedQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', '%' . $search . '%')
                    ->orWhere('nis', 'like', '%' . $search . '%');
            });
        }
        $siswaIds = $scopedQuery->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($siswaIds)) {
            return;
        }

        $currentUser = Auth::user();
        if ($currentUser && !$currentUser->isAdmin()) {
            if (!$currentUser->guru) {
                abort(403, 'Akun Anda belum terhubung dengan profil Guru yang aktif.');
            }
            $allowedIds = Siswa::whereIn('id', $siswaIds)
                ->whereHas('kelasModel', fn ($q) => $q->where('wali_kelas_id', $currentUser->guru->id))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (count($allowedIds) !== count(array_unique($siswaIds))) {
                abort(403, 'Anda hanya berwenang mengelola presensi santri pada kelas yang Anda ampu.');
            }
            $siswaIds = $allowedIds;
        }

        $tanggal = $this->safeDateString();
        $guruId = $currentUser?->guru?->id;
        $ketMap = [];
        foreach ($siswaIds as $sid) {
            $ketMap[$sid] = $this->kehadiran[$sid]['keterangan'] ?? null;
        }

        try {
            $applied = app(AttendanceService::class)->recordMassStatus(
                $siswaIds,
                $tanggal,
                $finalStatus,
                $guruId,
                $ketMap,
                $preserveSakitIzin
            );
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();
            session()->flash('error', $e->getMessage());
            return;
        }

        foreach ($applied as $sid => $st) {
            $this->kehadiran[$sid]['status'] = $st;
            $this->kehadiran[$sid]['recorded'] = true;
        }

        $this->lastSavedAt = Carbon::now()->format('H:i:s');
        $this->toastMessage = $preserveSakitIzin
            ? 'Santri yang belum berstatus Sakit/Izin berhasil ditandai ' . ucfirst($finalStatus)
            : 'Seluruh santri ditandai ' . ucfirst($finalStatus);
    }

    public function approveIzin(int $siswaId, ?string $catatan = null): void
    {
        $this->reviewStudentLeave($siswaId, true, $catatan);
    }

    public function rejectIzin(int $siswaId, ?string $catatan = null): void
    {
        $this->reviewStudentLeave($siswaId, false, $catatan);
    }

    private function reviewStudentLeave(int $siswaId, bool $approve, ?string $catatan = null): void
    {
        $this->errorMessage = '';
        $this->authorizeStudentAccess($siswaId);
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $tanggalStr = $this->safeDateString();
        $absensi = Absensi::where('siswa_id', $siswaId)->where('tanggal', $tanggalStr)->first();
        if (!$absensi) {
            $this->errorMessage = 'Data pengajuan izin tidak ditemukan pada tanggal ini.';
            return;
        }

        try {
            $service = app(SuratIzinService::class);
            $updated = $approve
                ? $service->approveLeave($absensi->id, $user, $catatan)
                : $service->rejectLeave($absensi->id, $user, $catatan);

            $this->kehadiran[$siswaId]['id'] = $updated->id;
            $this->kehadiran[$siswaId]['status'] = strtolower($updated->status_hadir);
            $this->kehadiran[$siswaId]['approval_status'] = $updated->approval_status;
            $this->kehadiran[$siswaId]['catatan_persetujuan'] = $updated->catatan_persetujuan;
            $this->lastSavedAt = Carbon::now()->format('H:i:s');
            $this->toastMessage = $approve
                ? 'Pengajuan izin/sakit wali santri berhasil disetujui.'
                : 'Pengajuan izin/sakit ditolak dan status diperbarui.';
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();
            session()->flash('error', $e->getMessage());
        }
    }

    public function setAllHadir()
    {
        // Pertahankan catatan Sakit/Izin yang sudah masuk dari wali/guru
        $this->setBatchStatus('hadir', true);
    }

    public function render()
    {
        $user = Auth::user();
        $allowedKelasIds = Kelas::authorizedIdsFor($user);

        $kelasQuery = Kelas::where('status', 'aktif')->orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }
        $kelasList = $kelasQuery->get();

        $tanggalStr = $this->safeDateString();
        $search = trim($this->search);

        if ($allowedKelasIds !== null && empty($allowedKelasIds)) {
            $allSiswas = collect();
        } else {
            $query = Siswa::with(['kelasModel', 'absensis' => function ($q) use ($tanggalStr) {
                $q->where('tanggal', $tanggalStr);
            }])->where('status', 'aktif');

            if ($allowedKelasIds !== null) {
                $query->whereIn('kelas_id', $allowedKelasIds);
            }

            if (!empty($this->kelas_id)) {
                $query->where('kelas_id', (int) $this->kelas_id);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%');
                });
            }

            if ($this->cachedSiswas !== null && $search === '') {
                $allSiswas = $this->cachedSiswas;
            } else {
                $allSiswas = $query->orderBy('nama_lengkap')->get();
            }
        }

        // Hitung statistik tepat pada scope santri aktif yang sesuai filter kelas + pencarian (konsisten 100%)
        $scopedStatuses = $allSiswas->map(function ($s) {
            $st = $this->kehadiran[$s->id]['status'] ?? 'belum_diabsen';
            return in_array($st, ['hadir', 'sakit', 'izin', 'alpa'], true) ? $st : 'belum_diabsen';
        });

        $totalCount = $allSiswas->count();
        $hadirCount = $scopedStatuses->filter(fn ($st) => $st === 'hadir')->count();
        $sakitCount = $scopedStatuses->filter(fn ($st) => $st === 'sakit')->count();
        $izinCount = $scopedStatuses->filter(fn ($st) => $st === 'izin')->count();
        $alpaCount = $scopedStatuses->filter(fn ($st) => $st === 'alpa')->count();
        $belumCount = $scopedStatuses->filter(fn ($st) => $st === 'belum_diabsen')->count();

        if (!empty($this->status_filter)) {
            $siswas = $allSiswas->filter(function ($s) {
                $st = $this->kehadiran[$s->id]['status'] ?? 'belum_diabsen';
                return $st === $this->status_filter;
            });
        } else {
            $siswas = $allSiswas;
        }

        return view('livewire.absensi.index', [
            'kelasList' => $kelasList,
            'siswas' => $siswas,
            'totalCount' => $totalCount,
            'hadirCount' => $hadirCount,
            'sakitCount' => $sakitCount,
            'izinCount' => $izinCount,
            'alpaCount' => $alpaCount,
            'belumCount' => $belumCount,
            'hasNoAssignedClass' => $allowedKelasIds !== null && empty($allowedKelasIds),
        ]);
    }
}
