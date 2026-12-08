<?php

namespace App\Livewire\Penilaian;

use App\Models\PenilaianSiswa;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Index extends Component
{
    public string $selectedKelasId = '';
    public string $selectedKegiatanId = '';
    public string $selectedTanggal = '';
    public string $status = 'final';

    // Array form: [siswa_id => ['skala' => 'BSH', 'catatan' => '...']]
    public array $penilaianData = [];

    public function mount()
    {
        $this->selectedTanggal = Carbon::today()->toDateString();

        $user = Auth::user();
        $allowedKelasIds = Kelas::authorizedIdsFor($user);
        $kelasQuery = Kelas::where('status', 'aktif')->orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }
        $firstKelas = $kelasQuery->first();

        if ($firstKelas) {
            $this->selectedKelasId = (string) $firstKelas->id;
        }
        $this->loadPenilaian();
    }

    public function updatedSelectedKelasId()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && $this->selectedKelasId !== '' && !in_array((int) $this->selectedKelasId, $allowedKelasIds, true)) {
            abort(403, 'Anda hanya berwenang menilai santri pada kelas yang Anda ampu.');
        }
        $this->selectedKegiatanId = '';
        $this->loadPenilaian();
    }

    public function updatedSelectedKegiatanId()
    {
        $this->loadPenilaian();
    }

    public function updatedSelectedTanggal()
    {
        $this->loadPenilaian();
    }

    public function loadPenilaian()
    {
        $this->penilaianData = [];

        if (empty($this->selectedKelasId)) {
            $this->cachedSiswas = collect();
            return;
        }

        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        if ($allowedKelasIds !== null && !in_array((int) $this->selectedKelasId, $allowedKelasIds, true)) {
            $this->cachedSiswas = collect();
            return;
        }

        $siswas = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
            ->where('kelas_id', $this->selectedKelasId)
            ->orderBy('nama_lengkap')
            ->get();
        $this->cachedSiswas = $siswas;
        try {
            $tanggalStr = trim($this->selectedTanggal) !== ''
                ? Carbon::parse($this->selectedTanggal)->toDateString()
                : Carbon::today()->toDateString();
            $this->resetErrorBag('selectedTanggal');
        } catch (\Throwable) {
            $this->addError('selectedTanggal', 'Format tanggal penilaian tidak valid. Gunakan format YYYY-MM-DD.');
            $tanggalStr = Carbon::today()->toDateString();
            $this->selectedTanggal = $tanggalStr;
        }

        $existing = collect();
        if (!empty($this->selectedKegiatanId)) {
            $existing = PenilaianSiswa::where('kegiatan_id', $this->selectedKegiatanId)
                ->where('tanggal_penilaian', $tanggalStr)
                ->get()
                ->keyBy('siswa_id');
        }

        foreach ($siswas as $siswa) {
            $prev = $existing->get($siswa->id);
            $this->penilaianData[$siswa->id] = [
                'skala' => $prev?->skala_capaian ?? '',
                'catatan' => $prev?->catatan_guru ?? '',
            ];
        }
    }

    protected ?\Illuminate\Support\Collection $cachedSiswas = null;

    public function save()
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru() || !$user->guru) {
            session()->flash('error', 'Hanya Tenaga Pendidik / Guru yang berwenang memberikan penilaian.');
            return;
        }

        if (empty($this->selectedKegiatanId)) {
            session()->flash('error', 'Pilih kegiatan / pelajaran terlebih dahulu.');
            return;
        }

        $this->validate([
            'selectedTanggal' => 'required|date',
            'status' => 'required|in:draft,final',
            'penilaianData' => 'array',
            'penilaianData.*.skala' => 'nullable|in:BB,MB,BSH,BSB',
            'penilaianData.*.catatan' => 'nullable|string|max:1000',
        ]);

        $kegiatan = Kegiatan::with('kelas')->findOrFail($this->selectedKegiatanId);
        $guru = $user->guru;

        if ($kegiatan->kelas && (int) $kegiatan->kelas->wali_kelas_id !== (int) $guru->id && (int) $kegiatan->guru_id !== (int) $guru->id) {
            session()->flash('error', 'Anda tidak memiliki kewenangan menilai siswa pada kelas ini.');
            return;
        }

        $savedCount = 0;
        $tanggal = \Carbon\Carbon::parse($this->selectedTanggal)->toDateString();
        $status = $this->status;

        $validSiswaIds = Siswa::where('kelas_id', $kegiatan->kelas_id)
            ->orWhereHas('siswaKelas', fn ($q) => $q->where('kelas_id', $kegiatan->kelas_id))
            ->pluck('id')
            ->flip();

        $requestedIds = array_values(array_filter(
            array_map('intval', array_keys($this->penilaianData)),
            fn (int $id) => $validSiswaIds->has($id)
        ));

        DB::transaction(function () use ($kegiatan, $guru, $tanggal, $status, $requestedIds, &$savedCount) {
            $skMap = empty($requestedIds)
                ? collect()
                : SiswaKelas::whereIn('siswa_id', $requestedIds)
                    ->where('status', 'aktif')
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('siswa_id')
                    ->map(fn ($rows) => $rows->firstWhere('kelas_id', $kegiatan->kelas_id) ?? $rows->first());

            $existingMap = empty($requestedIds)
                ? collect()
                : PenilaianSiswa::whereIn('siswa_id', $requestedIds)
                    ->where('kegiatan_id', $kegiatan->id)
                    ->where('tanggal_penilaian', $tanggal)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('siswa_id');

            foreach ($requestedIds as $siswaId) {
                $data = $this->penilaianData[$siswaId] ?? [];
                $skala = $data['skala'] ?? '';
                $catatan = !empty($data['catatan']) ? trim($data['catatan']) : null;

                if (empty($skala)) {
                    continue;
                }

                $sk = $skMap->get($siswaId);
                $existing = $existingMap->get($siswaId);

                if ($existing) {
                    $existing->update([
                        'guru_id' => $guru->id,
                        'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                        'skala_capaian' => $skala,
                        'catatan_guru' => $catatan,
                        'status' => $status,
                    ]);
                } else {
                    PenilaianSiswa::create([
                        'siswa_id' => $siswaId,
                        'kegiatan_id' => $kegiatan->id,
                        'guru_id' => $guru->id,
                        'siswa_kelas_id' => $sk?->id,
                        'tanggal_penilaian' => $tanggal,
                        'skala_capaian' => $skala,
                        'catatan_guru' => $catatan,
                        'status' => $status,
                    ]);
                }
                $savedCount++;
            }
        });

        AuditLog::log('update', 'penilaian_siswas', $kegiatan->id, "Guru {$guru->nama_lengkap} menyimpan penilaian {$kegiatan->nama_kegiatan} ({$savedCount} dinilai)");
        session()->flash('success', "Alhamdulillah, berhasil menyimpan penilaian untuk {$savedCount} santri!");
    }

    public function render()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(Auth::user());
        $activeTa = \App\Models\TahunAjaran::active();
        $kelasQuery = Kelas::select(['id', 'nama_kelas', 'tahun_ajaran_id', 'tahun_ajaran', 'status'])
            ->where('status', 'aktif');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }
        if ($activeTa) {
            $kelasQuery->where(function ($q) use ($activeTa) {
                $q->where('tahun_ajaran_id', $activeTa->id)
                  ->orWhere('tahun_ajaran', $activeTa->nama);
            });
        }
        $kelasList = $kelasQuery->orderBy('nama_kelas')->get();
        if ($kelasList->isEmpty()) {
            $fallbackQuery = Kelas::select(['id', 'nama_kelas', 'tahun_ajaran_id', 'tahun_ajaran', 'status'])
                ->where('status', 'aktif');
            if ($allowedKelasIds !== null) {
                $fallbackQuery->whereIn('id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
            }
            $kelasList = $fallbackQuery->orderBy('nama_kelas')->get();
        }

        $kegiatanQuery = Kegiatan::select(['id', 'nama_kegiatan', 'kelas_id', 'kategori_kegiatan_id', 'status'])
            ->where('status', 'aktif');
        if ($allowedKelasIds !== null) {
            $kegiatanQuery->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }
        if (!empty($this->selectedKelasId)) {
            if ($allowedKelasIds === null || in_array((int) $this->selectedKelasId, $allowedKelasIds, true)) {
                $kegiatanQuery->where('kelas_id', (int) $this->selectedKelasId);
            } else {
                $kegiatanQuery->whereRaw('1 = 0');
            }
        }
        $kegiatans = $kegiatanQuery->orderBy('nama_kegiatan')->get();

        $siswas = collect();
        if (!empty($this->selectedKelasId) && ($allowedKelasIds === null || in_array((int) $this->selectedKelasId, $allowedKelasIds, true))) {
            $siswas = $this->cachedSiswas ?? Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
                ->where('kelas_id', (int) $this->selectedKelasId)
                ->orderBy('nama_lengkap')
                ->get();
        }

        $selectedKegiatan = !empty($this->selectedKegiatanId) ? Kegiatan::with('kategori')->find($this->selectedKegiatanId) : null;

        return view('livewire.penilaian.index', [
            'kelasList' => $kelasList,
            'kegiatans' => $kegiatans,
            'siswas' => $siswas,
            'selectedKegiatan' => $selectedKegiatan,
        ]);
    }
}
