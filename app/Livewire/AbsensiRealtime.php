<?php

namespace App\Livewire;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\AttendanceService;
use Carbon\Carbon;
use DomainException;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class AbsensiRealtime extends Component
{
    public string $tanggal = '';
    public string $kelas_id = '';
    public string $status_filter = '';
    public string $search = '';

    // Status map: [siswa_id => ['status' => 'hadir', 'keterangan' => '...']]
    #[\Livewire\Attributes\Locked]
    public array $kehadiran = [];

    // Real-time flash toast
    public string $toastMessage = '';
    public string $lastSavedAt = '';

    protected ?\Illuminate\Support\Collection $cachedSiswas = null;

    public function mount()
    {
        $this->tanggal = app(AttendanceService::class)->parseSafeDate((string) request('tanggal', Carbon::now()->toDateString()));
        if (request('kelas_id')) {
            $this->kelas_id = (string) request('kelas_id');
        }
        $this->loadData();
    }

    public function updatedTanggal()
    {
        $this->tanggal = app(AttendanceService::class)->parseSafeDate($this->tanggal);
        $this->loadData();
    }

    public function updatedKelasId()
    {
        $this->loadData();
    }

    public function updatedStatusFilter()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        $query = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id', 'kelas', 'status'])
            ->with('kelasModel:id,nama_kelas')
            ->where('status', 'aktif');

        if ($allowedKelasIds !== null) {
            $query->whereIn('kelas_id', $allowedKelasIds);
        }

        if (!empty($this->kelas_id)) {
            $query->where('kelas_id', $this->kelas_id);
        }

        $this->tanggal = app(AttendanceService::class)->parseSafeDate($this->tanggal);
        $siswas = $query->orderBy('nama_lengkap')->get();
        if (empty($this->search)) {
            $this->cachedSiswas = $siswas;
        }

        $absensiMap = Absensi::where('tanggal', $this->tanggal)
            ->whereIn('siswa_id', $siswas->pluck('id'))
            ->get()
            ->keyBy('siswa_id');

        $this->kehadiran = [];
        foreach ($siswas as $s) {
            $record = $absensiMap->get($s->id);
            $rawStatus = $record ? strtolower($record->status_hadir) : 'hadir';
            $status = in_array($rawStatus, ['alpa', 'alpha']) ? 'alpa' : $rawStatus;

            $this->kehadiran[$s->id] = [
                'status' => $status,
                'keterangan' => $record ? ($record->keterangan ?? '') : '',
            ];
        }
    }

    /**
     * Ubah status kehadiran siswa secara real-time dan simpan langsung ke database.
     */
    private function authorizeStudentAccess(int $siswaId): Siswa
    {
        $siswa = Siswa::with(['kelasModel', 'walis'])->findOrFail($siswaId);
        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            if (!$user->guru || (int) ($siswa->kelasModel?->wali_kelas_id ?? 0) !== (int) $user->guru->id) {
                abort(403, 'Anda hanya berwenang mengelola presensi santri pada kelas yang Anda ampu.');
            }
        }

        return $siswa;
    }

    public function setStatus(int $siswaId, string $status)
    {
        $validStatuses = ['hadir', 'izin', 'sakit', 'alpa'];
        if (!in_array($status, $validStatuses, true)) {
            return;
        }

        $siswa = $this->authorizeStudentAccess($siswaId);
        $guruId = Auth::user()?->guru?->id;
        $ket = trim((string) ($this->kehadiran[$siswaId]['keterangan'] ?? ''));
        $service = app(AttendanceService::class);
        $tanggalStr = $service->parseSafeDate($this->tanggal);

        try {
            $service->recordSingleStatus($siswaId, $tanggalStr, $status, $guruId, $ket, true);
        } catch (DomainException $e) {
            $this->toastMessage = $e->getMessage();
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->kehadiran[$siswaId]['status'] = $status;

        if (in_array($status, ['alpa', 'sakit'], true)) {
            $service->notifyParentsForSingleAttendance($siswa, $tanggalStr, $status, $ket ?: null);
        }

        $this->lastSavedAt = now()->format('H:i:s');
        $this->toastMessage = 'Presensi tersimpan otomatis (Real-time)';
    }

    /**
     * Simpan keterangan saat kehilangan fokus (wire:model.blur).
     */
    public function saveKeterangan(int $siswaId, ?string $keterangan = null)
    {
        $this->authorizeStudentAccess($siswaId);
        $status = $this->kehadiran[$siswaId]['status'] ?? 'hadir';
        $ket = mb_substr(trim((string) ($keterangan ?? ($this->kehadiran[$siswaId]['keterangan'] ?? ''))), 0, 255);
        $guruId = Auth::user()?->guru?->id;
        $service = app(AttendanceService::class);

        try {
            $service->saveSingleKeterangan($siswaId, $this->tanggal, $ket, $guruId, $status);
        } catch (DomainException $e) {
            $this->toastMessage = $e->getMessage();
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->kehadiran[$siswaId]['keterangan'] = $ket;
        $this->lastSavedAt = now()->format('H:i:s');
        $this->toastMessage = 'Keterangan diperbarui.';
    }

    /**
     * Aksi cepat: Tandai semua santri hadir dalam satu klik real-time.
     */
    public function setAllHadir()
    {
        $user = Auth::user();
        $query = Siswa::query()->where('status', 'aktif');
        if ($user && !$user->isAdmin()) {
            if (!$user->guru) {
                abort(403, 'Akun Anda belum terhubung dengan profil Guru yang aktif.');
            }
            $query->whereHas('kelasModel', fn ($q) => $q->where('wali_kelas_id', $user->guru->id));
        }
        if (!empty($this->kelas_id)) {
            $query->where('kelas_id', $this->kelas_id);
        }

        $siswaIds = $query->pluck('id')->map(fn ($id) => (int) $id)->all();
        $service = app(AttendanceService::class);
        $tanggalStr = $service->parseSafeDate($this->tanggal);
        $guruId = $user?->guru?->id;

        try {
            $applied = $service->recordMassStatus(
                $siswaIds,
                $tanggalStr,
                'hadir',
                $guruId,
                [],
                true,
                'Hadir mengikuti kegiatan pembelajaran dan sholat dhuha.'
            );
        } catch (DomainException $e) {
            $this->toastMessage = $e->getMessage();
            session()->flash('error', $e->getMessage());
            return;
        }

        foreach ($applied as $sid => $st) {
            $this->kehadiran[$sid]['status'] = $st;
        }

        $this->lastSavedAt = now()->format('H:i:s');
        $this->toastMessage = 'Alhamdulillah! Seluruh santri berhasil ditandai Hadir.';
    }

    public function render()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        $kelasQuery = Kelas::select(['id', 'nama_kelas'])->orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }
        $kelasList = $kelasQuery->get();

        if ($this->cachedSiswas !== null && empty($this->search)) {
            $allSiswas = $this->cachedSiswas;
        } else {
            $query = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id', 'kelas', 'status'])
                ->with('kelasModel:id,nama_kelas')
                ->where('status', 'aktif');
            if ($allowedKelasIds !== null) {
                $query->whereIn('kelas_id', $allowedKelasIds);
            }
            if (!empty($this->kelas_id)) {
                $query->where('kelas_id', $this->kelas_id);
            }
            if (!empty($this->search)) {
                $query->where(function ($q) {
                    $q->where('nama_lengkap', 'like', '%' . $this->search . '%')
                      ->orWhere('nis', 'like', '%' . $this->search . '%');
                });
            }

            $allSiswas = $query->orderBy('nama_lengkap')->limit(500)->get();
        }

        // Pastikan setiap santri terdaftar di array kehadiran agar tidak memicu uninitialized key
        foreach ($allSiswas as $s) {
            if (!isset($this->kehadiran[$s->id])) {
                $this->kehadiran[$s->id] = [
                    'status' => 'hadir',
                    'keterangan' => '',
                ];
            }
        }

        // Hitung statistik real-time dari array $this->kehadiran
        $totalCount = $allSiswas->count();
        $hadirCount = 0;
        $izinCount = 0;
        $sakitCount = 0;
        $alpaCount = 0;

        foreach ($allSiswas as $s) {
            $st = $this->kehadiran[$s->id]['status'] ?? 'hadir';
            if ($st === 'hadir') {
                $hadirCount++;
            } elseif ($st === 'izin') {
                $izinCount++;
            } elseif ($st === 'sakit') {
                $sakitCount++;
            } elseif ($st === 'alpa') {
                $alpaCount++;
            }
        }

        // Filter berdasarkan pill status jika dipilih
        $filteredSiswas = $allSiswas;
        if (!empty($this->status_filter)) {
            $filteredSiswas = $allSiswas->filter(function ($s) {
                $st = $this->kehadiran[$s->id]['status'] ?? 'hadir';
                return $st === $this->status_filter;
            });
        }

        return view('livewire.absensi-realtime', [
            'kelasList' => $kelasList,
            'siswas' => $filteredSiswas,
            'totalCount' => $totalCount,
            'hadirCount' => $hadirCount,
            'izinCount' => $izinCount,
            'sakitCount' => $sakitCount,
            'alpaCount' => $alpaCount,
        ]);
    }
}
