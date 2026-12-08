<?php

namespace App\Livewire\Rapor;

use App\Models\Kelas;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\ReportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Index extends Component
{
    public string $kelasId = '';
    public string $tahunAjaranId = '';
    public string $semester = '1';
    public string $search = '';

    public function mount()
    {
        $taAktif = TahunAjaran::active() ?? TahunAjaran::latest()->first();
        $this->tahunAjaranId = (string) ($taAktif?->id ?? '');

        $allowedKelasIds = Kelas::authorizedIdsFor(\Illuminate\Support\Facades\Auth::user());
        $kelasQuery = Kelas::orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }
        $firstKelas = $kelasQuery->first();
        $this->kelasId = (string) ($firstKelas?->id ?? '');
    }

    public function generateBatchKelas(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);
        Gate::authorize('create', RaporSiswa::class);

        if (empty($this->kelasId) || empty($this->tahunAjaranId)) {
            session()->flash('error', 'Pilih Rombel Kelas dan Tahun Ajaran terlebih dahulu.');
            return;
        }

        $result = app(ReportService::class)->batchGenerateDraftsForKelas(
            (int) $this->kelasId,
            (int) $this->tahunAjaranId,
            $this->semester,
            $user
        );

        $msg = "Generate draf rapor kelas selesai: {$result['created']} draf baru dibuat, {$result['existing']} rapor sudah tersedia.";
        if (!empty($result['incomplete_students'])) {
            $sample = implode(', ', array_slice($result['incomplete_students'], 0, 3));
            $msg .= ' Catatan: ' . count($result['incomplete_students'])
                . " santri masih memiliki kegiatan aktif yang belum dinilai final ({$sample}).";
        }

        session()->flash('success', $msg);
    }

    public function publishBatchKelas(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        if (empty($this->kelasId) || empty($this->tahunAjaranId)) {
            session()->flash('error', 'Pilih Rombel Kelas dan Tahun Ajaran terlebih dahulu.');
            return;
        }

        $result = app(ReportService::class)->batchPublishForKelas(
            (int) $this->kelasId,
            (int) $this->tahunAjaranId,
            $this->semester,
            $user
        );

        if ($result['published'] === 0 && !empty($result['skipped_incomplete'])) {
            session()->flash(
                'error',
                'Belum ada draf rapor yang diterbitkan karena nilai final kegiatan aktif belum lengkap untuk: '
                . implode(', ', array_slice($result['skipped_incomplete'], 0, 5))
            );
            return;
        }

        $msg = "Berhasil menerbitkan {$result['published']} rapor santri secara resmi.";
        if (!empty($result['skipped_incomplete'])) {
            $msg .= ' Dilewati karena nilai belum lengkap: ' . count($result['skipped_incomplete']) . ' santri.';
        }

        session()->flash('success', $msg);
    }

    public function render()
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(\Illuminate\Support\Facades\Auth::user());
        $kelasQuery = Kelas::orderBy('nama_kelas');
        if ($allowedKelasIds !== null) {
            $kelasQuery->whereIn('id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }
        $kelasList = $kelasQuery->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();

        $siswas = collect();
        $rapors = collect();

        $kelasIdInt = !empty($this->kelasId) ? (int) $this->kelasId : null;
        if ($kelasIdInt !== null && $allowedKelasIds !== null && !in_array($kelasIdInt, $allowedKelasIds, true)) {
            $kelasIdInt = null;
        }

        if ($kelasIdInt !== null) {
            $taIdInt = !empty($this->tahunAjaranId) ? (int) $this->tahunAjaranId : null;

            $query = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])->where(function ($q) use ($kelasIdInt, $taIdInt) {
                $q->where('kelas_id', $kelasIdInt)
                    ->orWhereHas('siswaKelas', function ($sk) use ($kelasIdInt, $taIdInt) {
                        $sk->where('kelas_id', $kelasIdInt)
                            ->whereIn('status', ['aktif', 'selesai', 'lulus'])
                            ->when($taIdInt, fn ($t) => $t->where('tahun_ajaran_id', $taIdInt));
                    });
            });

            if (!empty($this->search)) {
                $query->where('nama_lengkap', 'like', '%' . $this->search . '%');
            }

            $siswas = $query->orderBy('nama_lengkap')->get();

            if (!empty($this->tahunAjaranId)) {
                $semesterVariants = match ((string) $this->semester) {
                    '1', 'ganjil', 'Ganjil' => ['1', 'ganjil', 'Ganjil'],
                    '2', 'genap', 'Genap' => ['2', 'genap', 'Genap'],
                    default => [(string) $this->semester],
                };

                $rapors = RaporSiswa::where('kelas_id', (int) $this->kelasId)
                    ->where('tahun_ajaran_id', (int) $this->tahunAjaranId)
                    ->whereIn('semester', $semesterVariants)
                    ->get()
                    ->keyBy('siswa_id');
            }
        }

        return view('livewire.rapor.index', [
            'kelasList' => $kelasList,
            'tahunAjarans' => $tahunAjarans,
            'siswas' => $siswas,
            'rapors' => $rapors,
        ]);
    }
}
