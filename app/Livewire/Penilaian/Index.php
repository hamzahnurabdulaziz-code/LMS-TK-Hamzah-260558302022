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
        $firstKelas = null;
        if ($user && $user->isGuru() && $user->guru) {
            $firstKelas = $user->guru->kelasAmpuan()->where('status', 'aktif')->first();
        }

        if (!$firstKelas) {
            $firstKelas = Kelas::where('status', 'aktif')->orderBy('nama_kelas')->first();
        }

        if ($firstKelas) {
            $this->selectedKelasId = (string) $firstKelas->id;
        }
        $this->loadPenilaian();
    }

    public function updatedSelectedKelasId()
    {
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
            return;
        }

        $siswas = Siswa::where('kelas_id', $this->selectedKelasId)->get();

        $existing = collect();
        if (!empty($this->selectedKegiatanId)) {
            $existing = PenilaianSiswa::where('kegiatan_id', $this->selectedKegiatanId)
                ->whereDate('tanggal_penilaian', $this->selectedTanggal)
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

        $kegiatan = Kegiatan::with('kelas')->findOrFail($this->selectedKegiatanId);
        $guru = $user->guru;

        if ($kegiatan->kelas && $kegiatan->kelas->wali_kelas_id !== $guru->id && $kegiatan->guru_id !== $guru->id) {
            session()->flash('error', 'Anda tidak memiliki kewenangan menilai siswa pada kelas ini.');
            return;
        }

        $savedCount = 0;
        $tanggal = $this->selectedTanggal;
        $status = $this->status;

        DB::transaction(function () use ($kegiatan, $guru, $tanggal, $status, &$savedCount) {
            foreach ($this->penilaianData as $siswaId => $data) {
                $skala = $data['skala'] ?? '';
                $catatan = !empty($data['catatan']) ? trim($data['catatan']) : null;

                if (empty($skala)) {
                    continue;
                }

                $sk = SiswaKelas::where('siswa_id', $siswaId)->where('status', 'aktif')->latest()->first();

                $existing = PenilaianSiswa::where('siswa_id', $siswaId)
                    ->where('kegiatan_id', $kegiatan->id)
                    ->whereDate('tanggal_penilaian', $tanggal)
                    ->first();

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
        $activeTa = \App\Models\TahunAjaran::where('status', 'aktif')->first();
        $kelasQuery = Kelas::where('status', 'aktif');
        if ($activeTa) {
            $kelasQuery->where(function ($q) use ($activeTa) {
                $q->where('tahun_ajaran_id', $activeTa->id)
                  ->orWhere('tahun_ajaran', $activeTa->nama);
            });
        }
        $kelasList = $kelasQuery->orderBy('nama_kelas')->get();
        if ($kelasList->isEmpty()) {
            $kelasList = Kelas::where('status', 'aktif')->orderBy('nama_kelas')->get();
        }

        $kegiatanQuery = Kegiatan::where('status', 'aktif');
        if (!empty($this->selectedKelasId)) {
            $kegiatanQuery->where('kelas_id', $this->selectedKelasId);
        }
        $kegiatans = $kegiatanQuery->orderBy('nama_kegiatan')->get();

        $siswas = collect();
        if (!empty($this->selectedKelasId)) {
            $siswas = Siswa::where('kelas_id', $this->selectedKelasId)->orderBy('nama_lengkap')->get();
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
