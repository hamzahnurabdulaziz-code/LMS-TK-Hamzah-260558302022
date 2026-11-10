<?php

namespace App\Livewire;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\Notifikasi;
use App\Services\GeminiAiService;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

class PerkembanganRealtime extends Component
{
    use WithPagination;

    public string $search = '';
    public string $siswa_id = '';
    public string $aspek = '';
    public string $kelas_id = '';

    // Modal state for recording new observation
    public bool $showModal = false;
    public string $modal_siswa_id = '';
    public string $modal_aspek = 'Nilai Agama & Moral';
    public string $modal_tanggal = '';
    public string $modal_catatan = '';
    public string $modal_rekomendasi = '';
    public string $modal_tone = 'islami';
    public bool $isAiWorking = false;

    // Toast message
    public string $toastMessage = '';

    protected $rules = [
        'modal_siswa_id' => 'required|exists:siswas,id',
        'modal_aspek' => 'required|string',
        'modal_tanggal' => 'required|date',
        'modal_catatan' => 'required|string|min:4',
        'modal_rekomendasi' => 'nullable|string',
    ];

    public function mount()
    {
        $this->modal_tanggal = Carbon::now()->toDateString();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingSiswaId()
    {
        $this->resetPage();
    }

    public function updatingAspek()
    {
        $this->resetPage();
    }

    public function updatingKelasId()
    {
        $this->resetPage();
    }

    public function openModal()
    {
        $this->resetErrorBag();
        $this->modal_tanggal = Carbon::now()->toDateString();
        $this->modal_catatan = '';
        $this->modal_rekomendasi = '';
        if (empty($this->modal_siswa_id) && !empty($this->siswa_id)) {
            $this->modal_siswa_id = $this->siswa_id;
        }
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
    }

    /**
     * Rapikan catatan langsung di dalam modal menggunakan Gemini AI.
     */
    public function rapikanDenganAi()
    {
        if (empty($this->modal_siswa_id)) {
            $this->addError('modal_siswa_id', 'Pilih santri terlebih dahulu.');
            return;
        }
        if (strlen(trim($this->modal_catatan)) < 3) {
            $this->addError('modal_catatan', 'Tuliskan poin pengamatan minimal beberapa kata.');
            return;
        }

        $siswa = Siswa::find($this->modal_siswa_id);
        if (!$siswa) {
            return;
        }

        $service = app(GeminiAiService::class);
        $result = $service->rapikanCatatan(
            $siswa->nama_lengkap,
            $this->modal_aspek,
            $this->modal_catatan,
            $this->modal_tone
        );

        if (($result['status'] ?? '') === 'success') {
            $this->modal_catatan = $result['catatan_terapikan'];
            $this->modal_rekomendasi = $result['rekomendasi_ai'];
            $this->toastMessage = "Narasi berhasil dirapikan dengan AI ({$result['source']})";
        }
    }

    public function simpanObservasi()
    {
        $this->validate();

        $siswa = Siswa::find($this->modal_siswa_id);
        if (!$siswa) {
            return;
        }

        $guruId = null;
        if (Auth::user()->isGuru()) {
            $guru = Guru::where('user_id', Auth::id())->first();
            $guruId = $guru?->id;
        }
        if (!$guruId) {
            $guruId = Guru::first()?->id ?? 1;
        }

        PerkembanganSiswa::create([
            'siswa_id' => $siswa->id,
            'guru_id' => $guruId,
            'tanggal' => $this->modal_tanggal,
            'aspek_perkembangan' => $this->modal_aspek,
            'catatan' => $this->modal_catatan,
            'rekomendasi' => $this->modal_rekomendasi,
        ]);

        // Kirim Notifikasi otomatis ke Akun Wali Murid
        if ($siswa->walis->isNotEmpty()) {
            foreach ($siswa->walis as $wali) {
                Notifikasi::create([
                    'user_id' => Auth::id(),
                    'wali_murid_id' => $wali->id,
                    'judul' => "Catatan Observasi Baru: {$siswa->nama_lengkap}",
                    'isi' => "Ustadz/ah telah mendokumentasikan observasi aspek {$this->modal_aspek} untuk ananda {$siswa->nama_lengkap}.",
                    'dibaca_pada' => null,
                ]);
            }
        }

        $this->showModal = false;
        $this->toastMessage = "Alhamdulillah! Observasi untuk ananda {$siswa->nama_lengkap} berhasil disimpan.";
    }

    public function deleteObservasi(int $id)
    {
        $p = PerkembanganSiswa::find($id);
        if ($p) {
            $nama = $p->siswa->nama_lengkap ?? 'Santri';
            $p->delete();
            $this->toastMessage = "Catatan perkembangan santri {$nama} berhasil dihapus.";
        }
    }

    public function resetFilter()
    {
        $this->search = '';
        $this->siswa_id = '';
        $this->aspek = '';
        $this->kelas_id = '';
        $this->resetPage();
    }

    public function render()
    {
        $query = PerkembanganSiswa::with(['siswa.kelasModel', 'guru']);

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('catatan', 'like', '%' . $this->search . '%')
                  ->orWhere('rekomendasi', 'like', '%' . $this->search . '%')
                  ->orWhereHas('siswa', function ($sq) {
                      $sq->where('nama_lengkap', 'like', '%' . $this->search . '%')
                        ->orWhere('nis', 'like', '%' . $this->search . '%');
                  });
            });
        }

        if (!empty($this->siswa_id)) {
            $query->where('siswa_id', $this->siswa_id);
        }

        if (!empty($this->aspek)) {
            $query->where('aspek_perkembangan', $this->aspek);
        }

        if (!empty($this->kelas_id)) {
            $query->whereHas('siswa', function ($sq) {
                $sq->where('kelas_id', $this->kelas_id);
            });
        }

        $perkembangans = $query->orderBy('tanggal', 'desc')->paginate(10);
        $siswas = Siswa::orderBy('nama_lengkap')->get();
        $kelasList = Kelas::orderBy('nama_kelas')->get();

        $aspekList = [
            'Nilai Agama & Moral',
            'Fisik & Motorik',
            'Kognitif & Logika',
            'Bahasa & Literasi',
            'Sosial Emosional & Kemandirian',
            'Seni & Kreativitas',
        ];

        return view('livewire.perkembangan-realtime', [
            'perkembangans' => $perkembangans,
            'siswas' => $siswas,
            'kelasList' => $kelasList,
            'aspekList' => $aspekList,
        ]);
    }
}
