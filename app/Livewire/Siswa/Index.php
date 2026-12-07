<?php

namespace App\Livewire\Siswa;

use App\Models\Siswa;
use App\Models\Kelas;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $kelasId = '';
    public string $statusFilter = '';
    public int $perPage = 10;
    public array $selectedSiswaIds = [];
    public string $bulkTargetKelasId = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'kelasId' => ['except' => ''],
        'statusFilter' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingKelasId()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function delete(int $siswaId)
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Hanya Administrator yang dapat menghapus data santri.');

        $siswa = Siswa::findOrFail($siswaId);
        $safety = $siswa->checkSafeDeletion();
        if (!$safety['can_delete']) {
            session()->flash('error', $safety['reason']);
            return;
        }

        $nama = $siswa->nama_lengkap;
        $nis = $siswa->nis;
        $fotoPath = $siswa->foto_profil ?: $siswa->foto;

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($siswa) {
                $siswa->siswaKelas()->delete();
                $siswa->allWaliLinks()->detach();
                $siswa->delete();
            });
        } catch (\Throwable $e) {
            session()->flash('error', "Data santri {$nama} tidak dapat dihapus karena masih terhubung dengan data akademik.");
            return;
        }

        if ($fotoPath && !\Illuminate\Support\Str::startsWith($fotoPath, ['http://', 'https://']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoPath)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($fotoPath);
        }

        \App\Models\AuditLog::log('delete', 'siswas', $siswaId, "Menghapus data santri: {$nama} (NIS: {$nis})");
        session()->flash('success', "Data santri {$nama} berhasil dihapus.");
    }

    public function assignSelectedToKelas(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Hanya Administrator yang dapat melakukan penempatan massal santri.');

        $this->validate([
            'selectedSiswaIds' => 'required|array|min:1',
            'selectedSiswaIds.*' => 'integer|exists:siswas,id',
            'bulkTargetKelasId' => 'required|integer|exists:kelas,id',
        ], [
            'selectedSiswaIds.required' => 'Pilih minimal satu santri untuk ditempatkan ke kelas.',
            'bulkTargetKelasId.required' => 'Pilih kelas tujuan terlebih dahulu.',
        ]);

        $targetKelas = Kelas::findOrFail((int) $this->bulkTargetKelasId);
        if ($targetKelas->status !== 'aktif') {
            $this->addError('bulkTargetKelasId', 'Penempatan massal hanya diizinkan ke kelas berstatus aktif.');
            return;
        }

        $ids = array_slice(
            array_values(array_unique(array_map('intval', $this->selectedSiswaIds))),
            0,
            200
        );
        sort($ids);
        $defaultTaId = $targetKelas->tahun_ajaran_id
            ?? (\App\Models\TahunAjaran::active() ?? \App\Models\TahunAjaran::latest()->first())?->id;

        \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $targetKelas, $defaultTaId) {
            foreach ($ids as $sid) {
                $siswa = Siswa::lockForUpdate()->find($sid);
                if (!$siswa) {
                    continue;
                }

                if ($defaultTaId) {
                    \App\Models\SiswaKelas::where('siswa_id', $siswa->id)
                        ->where('status', 'aktif')
                        ->where('kelas_id', '!=', $targetKelas->id)
                        ->where('tahun_ajaran_id', $defaultTaId)
                        ->update(['status' => 'pindah']);

                    \App\Models\SiswaKelas::updateOrCreate([
                        'siswa_id' => $siswa->id,
                        'kelas_id' => $targetKelas->id,
                        'tahun_ajaran_id' => $defaultTaId,
                    ], [
                        'status' => $siswa->status === 'aktif' ? 'aktif' : ($siswa->status === 'lulus' ? 'lulus' : 'pindah'),
                    ]);
                }

                $siswa->update([
                    'kelas_id' => $targetKelas->id,
                    'kelas' => $targetKelas->nama_kelas,
                    'tahun_ajaran' => $targetKelas->tahun_ajaran ?: $siswa->tahun_ajaran,
                ]);
            }
        });

        \App\Models\AuditLog::log(
            'update',
            'siswas',
            null,
            'Penempatan massal ' . count($ids) . " santri ke kelas {$targetKelas->nama_kelas}"
        );

        $this->selectedSiswaIds = [];
        $this->bulkTargetKelasId = '';
        session()->flash('success', count($ids) . " santri berhasil ditempatkan ke kelas {$targetKelas->nama_kelas}.");
    }

    public function render()
    {
        $user = auth()->user();
        $allowedKelasIds = Kelas::authorizedIdsFor($user);
        $hasNoAssignedClass = $user && !$user->isAdmin() && empty($allowedKelasIds);

        $query = Siswa::with('kelasModel');
        if ($allowedKelasIds !== null) {
            $query->whereIn('siswas.kelas_id', $allowedKelasIds);
        }

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('nama_lengkap', 'like', '%' . $this->search . '%')
                  ->orWhere('nis', 'like', '%' . $this->search . '%')
                  ->orWhere('nisn', 'like', '%' . $this->search . '%')
                  ->orWhere('nik', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->kelasId === 'unassigned') {
            if ($allowedKelasIds === null) {
                $query->whereNull('kelas_id');
            }
        } elseif (!empty($this->kelasId)) {
            $query->where('kelas_id', $this->kelasId);
        }

        if (!empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        $siswas = $query->orderBy('nama_lengkap')->paginate($this->perPage);
        $kelasQuery = Kelas::orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', $allowedKelasIds);
        }
        $kelasList = $kelasQuery->get();

        $statsQuery = Siswa::leftJoin('kelas', 'siswas.kelas_id', '=', 'kelas.id');
        if ($allowedKelasIds !== null) {
            $statsQuery->whereIn('siswas.kelas_id', $allowedKelasIds);
        }
        if ($this->kelasId === 'unassigned' && $allowedKelasIds === null) {
            $statsQuery->whereNull('siswas.kelas_id');
        } elseif (!empty($this->kelasId)) {
            $statsQuery->where('siswas.kelas_id', (int) $this->kelasId);
        }
        $stats = $statsQuery->selectRaw("
                COUNT(siswas.id) as total_siswa,
                SUM(CASE WHEN siswas.status = 'aktif' THEN 1 ELSE 0 END) as total_aktif,
                SUM(CASE WHEN siswas.kelas_id IS NULL THEN 1 ELSE 0 END) as total_tanpa_kelas,
                SUM(CASE WHEN kelas.tingkat = 'TK-A' OR kelas.nama_kelas LIKE '%TK-A%' OR siswas.kelas LIKE '%TK-A%' THEN 1 ELSE 0 END) as total_tka,
                SUM(CASE WHEN kelas.tingkat = 'TK-B' OR kelas.nama_kelas LIKE '%TK-B%' OR siswas.kelas LIKE '%TK-B%' THEN 1 ELSE 0 END) as total_tkb
            ")
            ->first();

        $totalSiswa = (int) ($stats->total_siswa ?? 0);
        $totalAktif = (int) ($stats->total_aktif ?? 0);
        $totalTanpaKelas = (int) ($stats->total_tanpa_kelas ?? 0);
        $totalTKA = (int) ($stats->total_tka ?? 0);
        $totalTKB = (int) ($stats->total_tkb ?? 0);

        return view('livewire.siswa.index', [
            'siswas' => $siswas,
            'kelasList' => $kelasList,
            'totalSiswa' => $totalSiswa,
            'totalAktif' => $totalAktif,
            'totalTanpaKelas' => $totalTanpaKelas,
            'totalTKA' => $totalTKA,
            'totalTKB' => $totalTKB,
            'hasNoAssignedClass' => $hasNoAssignedClass,
        ]);
    }
}
