<?php

namespace App\Livewire\Absensi;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Notifikasi;
use Carbon\Carbon;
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

        $siswas = $query->orderBy('nama_lengkap')->limit(500)->get();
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
                'status' => $status,
                'recorded' => (bool) $record,
                'keterangan' => $record ? ($record->keterangan ?? '') : '',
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
        $rawStatus = strtolower($status);
        $finalStatus = in_array($rawStatus, ['alpa', 'alpha']) ? 'alpa' : $rawStatus;

        if (!in_array($finalStatus, ['hadir', 'sakit', 'izin', 'alpa'])) {
            return;
        }

        $this->authorizeStudentAccess($siswaId);

        $currentUser = Auth::user();
        $guruId = $currentUser?->guru?->id;
        $tanggalStr = $this->safeDateString();
        $rawKeterangan = trim((string) ($this->kehadiran[$siswaId]['keterangan'] ?? ''));
        $keterangan = $rawKeterangan !== '' ? mb_substr($rawKeterangan, 0, 255) : null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($siswaId, $tanggalStr, $finalStatus, $guruId, $keterangan) {
            $sk = \App\Models\SiswaKelas::where('siswa_id', $siswaId)->where('status', 'aktif')->latest()->first();

            $existing = Absensi::where('siswa_id', $siswaId)
                ->where('tanggal', $tanggalStr)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->update([
                    'status_hadir' => $finalStatus,
                    'guru_id' => $guruId ?? $existing->guru_id,
                    'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                ]);
            } else {
                Absensi::updateOrCreate(
                    ['siswa_id' => $siswaId, 'tanggal' => $tanggalStr],
                    [
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $guruId,
                        'status_hadir' => $finalStatus,
                        'keterangan' => $keterangan,
                    ]
                );
            }
        });

        $this->kehadiran[$siswaId]['status'] = $finalStatus;
        $this->kehadiran[$siswaId]['recorded'] = true;
        $this->lastSavedAt = Carbon::now()->format('H:i:s');
        $this->toastMessage = "Presensi santri berhasil disimpan ({$finalStatus})";
    }

    public function saveKeterangan(int $siswaId, ?string $keterangan = null)
    {
        $this->authorizeStudentAccess($siswaId);

        $ket = trim((string) ($keterangan ?? ($this->kehadiran[$siswaId]['keterangan'] ?? '')));
        if (mb_strlen($ket) > 255) {
            $ket = mb_substr($ket, 0, 255);
        }

        $tanggalStr = $this->safeDateString();
        $guruId = Auth::user()?->guru?->id;

        \Illuminate\Support\Facades\DB::transaction(function () use ($siswaId, $tanggalStr, $ket, $guruId) {
            $existing = Absensi::where('siswa_id', $siswaId)
                ->where('tanggal', $tanggalStr)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->update(['keterangan' => $ket]);
            } else {
                $currentStatus = $this->kehadiran[$siswaId]['status'] ?? 'hadir';
                if (!in_array($currentStatus, ['hadir', 'sakit', 'izin', 'alpa'], true)) {
                    $currentStatus = 'hadir';
                }
                $sk = \App\Models\SiswaKelas::where('siswa_id', $siswaId)->where('status', 'aktif')->latest()->first();
                Absensi::updateOrCreate(
                    ['siswa_id' => $siswaId, 'tanggal' => $tanggalStr],
                    [
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $guruId,
                        'status_hadir' => $currentStatus,
                        'keterangan' => $ket,
                    ]
                );
                $this->kehadiran[$siswaId]['status'] = $currentStatus;
                $this->kehadiran[$siswaId]['recorded'] = true;
            }
        });

        $this->kehadiran[$siswaId]['keterangan'] = $ket;
        $this->lastSavedAt = Carbon::now()->format('H:i:s');
        $this->toastMessage = "Catatan santri berhasil disimpan";
    }

    public function setBatchStatus(string $status, bool $preserveSakitIzin = false)
    {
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
                ->all();
            if (count($allowedIds) !== count(array_unique($siswaIds))) {
                abort(403, 'Anda hanya berwenang mengelola presensi santri pada kelas yang Anda ampu.');
            }
            $siswaIds = $allowedIds;
        }

        $tanggal = $this->safeDateString();
        $guruId = $currentUser?->guru?->id;

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $siswaIds,
            $tanggal,
            $guruId,
            $finalStatus,
            $preserveSakitIzin
        ) {
            $activeSk = \App\Models\SiswaKelas::whereIn('siswa_id', $siswaIds)
                ->where('status', 'aktif')
                ->orderByDesc('id')
                ->get()
                ->unique('siswa_id')
                ->keyBy('siswa_id');

            $existingMap = Absensi::whereIn('siswa_id', $siswaIds)
                ->where('tanggal', $tanggal)
                ->lockForUpdate()
                ->get()
                ->keyBy('siswa_id');

            $now = now();
            $toInsert = [];

            foreach ($siswaIds as $siswaId) {
                $existing = $existingMap->get($siswaId);
                if ($preserveSakitIzin && $existing && in_array($existing->status_hadir, ['sakit', 'izin'], true)) {
                    $this->kehadiran[$siswaId]['status'] = $existing->status_hadir;
                    continue;
                }

                $sk = $activeSk->get($siswaId);
                if ($existing) {
                    $existing->update([
                        'status_hadir' => $finalStatus,
                        'guru_id' => $guruId ?? $existing->guru_id,
                        'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                    ]);
                } else {
                    $toInsert[] = [
                        'siswa_id' => $siswaId,
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $guruId,
                        'tanggal' => $tanggal,
                        'status_hadir' => $finalStatus,
                        'keterangan' => $this->kehadiran[$siswaId]['keterangan'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $this->kehadiran[$siswaId]['status'] = $finalStatus;
            }

            if (!empty($toInsert)) {
                Absensi::insert($toInsert);
            }
        });

        $this->lastSavedAt = Carbon::now()->format('H:i:s');
        $this->toastMessage = $preserveSakitIzin
            ? 'Santri yang belum berstatus Sakit/Izin berhasil ditandai ' . ucfirst($finalStatus)
            : 'Seluruh santri ditandai ' . ucfirst($finalStatus);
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
                $allSiswas = $query->orderBy('nama_lengkap')->limit(500)->get();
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
