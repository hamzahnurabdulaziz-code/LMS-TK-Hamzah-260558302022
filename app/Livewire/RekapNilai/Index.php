<?php

namespace App\Livewire\RekapNilai;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Kegiatan;
use App\Models\KategoriKegiatan;
use App\Models\Siswa;
use App\Models\PenilaianSiswa;
use Livewire\Component;

class Index extends Component
{
    public ?string $selectedKelasId = '';
    public ?string $selectedTahunAjaranId = '';
    public ?string $selectedSemester = '1';
    public ?string $selectedKategoriId = '';
    public ?string $searchSiswa = '';

    protected $queryString = [
        'selectedKelasId' => ['except' => ''],
        'selectedTahunAjaranId' => ['except' => ''],
        'selectedSemester' => ['except' => '1'],
        'selectedKategoriId' => ['except' => ''],
        'searchSiswa' => ['except' => ''],
    ];

    public function mount($selectedKelasId = null, $selectedTahunAjaranId = null, $selectedSemester = null, $searchSiswa = '')
    {
        $allowedKelasIds = Kelas::authorizedIdsFor(\Illuminate\Support\Facades\Auth::user());
        $requestedKelas = $selectedKelasId ?? request('kelas_id');

        if ($requestedKelas !== null && $requestedKelas !== '') {
            $reqId = (int) $requestedKelas;
            if ($allowedKelasIds !== null && !in_array($reqId, $allowedKelasIds, true)) {
                abort(403, 'Anda hanya berwenang melihat rekap nilai pada kelas yang Anda ampu.');
            }
            $this->selectedKelasId = (string) $reqId;
        } else {
            $firstQuery = Kelas::orderBy('nama_kelas');
            if ($allowedKelasIds !== null) {
                $firstQuery->whereIn('id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
            }
            $this->selectedKelasId = (string) ($firstQuery->first()?->id ?? '');
        }

        $this->selectedTahunAjaranId = (string) ($selectedTahunAjaranId ?? request('tahun_ajaran_id') ?? TahunAjaran::active()?->id ?? TahunAjaran::latest()->first()?->id ?? '');
        $this->selectedSemester = (string) ($selectedSemester ?? request('semester', '1'));
        $this->selectedKategoriId = (string) request('kategori_id', '');
        $this->searchSiswa = (string) ($searchSiswa ?? request('q', ''));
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
        $kategoris = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get();

        $siswas = collect();
        $kegiatans = collect();
        $matrix = [];

        $kelasIdInt = !empty($this->selectedKelasId) ? (int) $this->selectedKelasId : null;
        if ($kelasIdInt !== null && $allowedKelasIds !== null && !in_array($kelasIdInt, $allowedKelasIds, true)) {
            $kelasIdInt = null;
        }

        if ($kelasIdInt !== null && !empty($this->selectedTahunAjaranId)) {
            $taIdInt = (int) $this->selectedTahunAjaranId;

            $siswaQuery = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
                ->where(function ($q) use ($kelasIdInt, $taIdInt) {
                    $q->where('kelas_id', $kelasIdInt)
                        ->orWhereHas('siswaKelas', function ($sk) use ($kelasIdInt, $taIdInt) {
                            $sk->where('kelas_id', $kelasIdInt)
                                ->where('tahun_ajaran_id', $taIdInt)
                                ->whereIn('status', ['aktif', 'selesai', 'lulus']);
                        });
                });
            if (!empty($this->searchSiswa)) {
                $siswaQuery->where('nama_lengkap', 'like', "%{$this->searchSiswa}%");
            }
            $siswas = $siswaQuery->orderBy('nama_lengkap')->get();

            $semesterVariants = match ((string) $this->selectedSemester) {
                '1', 'ganjil', 'Ganjil' => ['1', 'ganjil', 'Ganjil'],
                '2', 'genap', 'Genap' => ['2', 'genap', 'Genap'],
                default => [(string) $this->selectedSemester],
            };

            $kegiatanQuery = Kegiatan::with('kategori')
                ->where('kelas_id', $this->selectedKelasId)
                ->where('tahun_ajaran_id', $this->selectedTahunAjaranId)
                ->whereIn('semester', $semesterVariants)
                ->where('status', 'aktif');

            if (!empty($this->selectedKategoriId)) {
                $kegiatanQuery->where('kategori_kegiatan_id', $this->selectedKategoriId);
            }

            $kegiatans = $kegiatanQuery->orderBy('nama_kegiatan')->get();

            if ($siswas->isNotEmpty() && $kegiatans->isNotEmpty()) {
                $siswaIds = $siswas->pluck('id')->toArray();
                $kegiatanIds = $kegiatans->pluck('id')->toArray();

                $penilaians = PenilaianSiswa::whereIn('siswa_id', $siswaIds)
                    ->whereIn('kegiatan_id', $kegiatanIds)
                    ->where('status', 'final')
                    ->orderByDesc('tanggal_penilaian')
                    ->orderByDesc('id')
                    ->get();

                // Pre-index O(1) per (siswa_id, kegiatan_id) — hindari loop O(S*K*P)
                $indexedPenilaians = [];
                foreach ($penilaians as $p) {
                    $key = $p->siswa_id . '_' . $p->kegiatan_id;
                    if (!isset($indexedPenilaians[$key])) {
                        $indexedPenilaians[$key] = $p;
                    }
                }

                foreach ($siswas as $siswa) {
                    $matrix[$siswa->id] = [];
                    foreach ($kegiatans as $kegiatan) {
                        $matrix[$siswa->id][$kegiatan->id] = $indexedPenilaians[$siswa->id . '_' . $kegiatan->id] ?? 'Belum Dinilai';
                    }
                }
            }
        }

        return view('livewire.rekap-nilai.index', [
            'kelasList' => $kelasList,
            'tahunAjarans' => $tahunAjarans,
            'kategoris' => $kategoris,
            'siswas' => $siswas,
            'kegiatans' => $kegiatans,
            'matrix' => $matrix,
        ]);
    }
}
