<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\User;
use App\Services\GeminiAiService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AiAsistenRealtime extends Component
{
    // ==========================================
    // TAB 1: ASISTEN GURU (RAPIKAN CATATAN)
    // ==========================================
    public string $siswa_id = '';
    public string $aspek = '';
    public string $catatan_kasar = '';
    public string $tone = 'islami';
    public string $selectedStudentName = '';

    // Output State Catatan
    public string $outCatatan = '';
    public string $outRekomendasi = '';
    public string $activeSource = '';
    public string $activeModel = '';

    // ==========================================
    // TAB 2: ASISTEN PENGUMUMAN SEKOLAH
    // ==========================================
    public string $pengumumanKategori = 'Kegiatan';
    public string $pengumumanTopik = '';
    public string $pengumumanDetail = '';
    public string $pengumumanTarget = 'Semua';
    public string $outPengumumanJudul = '';
    public string $outPengumumanIsi = '';
    public string $pengumumanSource = '';
    public string $pengumumanModel = '';

    // ==========================================
    // TAB 3: INFORMASI SEKOLAH & FAQ TKIT
    // ==========================================
    public string $pertanyaanFaq = '';
    public string $jawabanFaq = '';
    public string $faqSource = '';
    public string $faqModel = '';

    // ==========================================
    // TAB 4: PENGATURAN API KEY
    // ==========================================
    public string $custom_api_key = '';
    public ?array $connectionResult = null;

    // Concurrency & Duplicate Request Guard
    public bool $isGenerating = false;

    // Navigation & Alerts
    public string $activeTab = 'rapikan'; // 'rapikan' | 'pengumuman' | 'faq' | 'pengaturan'
    public string $successAlert = '';
    public string $errorMessage = '';
    public array $recentGenerations = [];

    protected function rules(): array
    {
        if ($this->activeTab === 'rapikan') {
            return [
                'siswa_id' => 'required|exists:siswas,id',
                'aspek' => 'required|string',
                'catatan_kasar' => 'required|string|min:4',
                'tone' => 'required|in:islami,formal,ringkas',
            ];
        }

        if ($this->activeTab === 'pengumuman') {
            return [
                'pengumumanTopik' => 'required|string|min:4',
                'pengumumanDetail' => 'required|string|min:5',
                'pengumumanKategori' => 'required|string',
                'pengumumanTarget' => 'required|in:Semua,Wali Murid,Guru',
            ];
        }

        return [];
    }

    protected array $messages = [
        'siswa_id.required' => 'Pilih santri terlebih dahulu.',
        'aspek.required' => 'Pilih aspek perkembangan anak.',
        'catatan_kasar.required' => 'Tuliskan poin kasar pengamatan guru di kelas.',
        'catatan_kasar.min' => 'Catatan kasar minimal 4 karakter.',
        'pengumumanTopik.required' => 'Tuliskan topik atau agenda pengumuman.',
        'pengumumanDetail.required' => 'Tuliskan rincian pokok kegiatan pengumuman.',
    ];

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user || (!$user->isGuru() && !$user->isAdmin())) {
            abort(403, 'Akses AI Asisten terbatas untuk Tenaga Pendidik dan Administrator.');
        }

        // Jangan pernah memuat secret API key server ke properti publik Livewire (mencegah kebocoran ke snapshot HTML)
        $this->custom_api_key = '';
        $this->aspek = 'Nilai Agama & Moral';
    }

    public function updatedSiswaId($value): void
    {
        if (!empty($value)) {
            $siswa = Siswa::with('kelasModel')->find($value);
            if ($siswa) {
                PerkembanganSiswa::authorizeClassAccess(Auth::user(), $siswa);
            }
            $this->selectedStudentName = $siswa ? $siswa->nama_lengkap : '';
        } else {
            $this->selectedStudentName = '';
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->successAlert = '';
        $this->errorMessage = '';
    }

    // -------------------------------------------------------------
    // FUNGSI TAB 1: ASISTEN GURU RAPIKAN CATATAN
    // -------------------------------------------------------------
    public function isiContoh(string $pilihanAspek = ''): void
    {
        if ($pilihanAspek) {
            $this->aspek = $pilihanAspek;
        }

        $contohMap = [
            'Nilai Agama & Moral' => 'hafal surat an-nas dan al-falaq dengan makhraj fasih, tertib ikut sholat dhuha berjamaah dan senang berbagi kurma dengan teman',
            'Fisik & Motorik' => 'sudah bisa menggunting pola lingkaran dengan rapi, memegang krayon dengan benar, dan melompat satu kaki di halaman',
            'Kognitif & Logika' => 'senang berhitung 1-10 memakai kancing warna, cepat menyusun puzzle 12 keping, dan mengenal nama-nama hari',
            'Bahasa & Literasi' => 'sangat komunikatif, berani maju ke depan kelas untuk menceritakan kembali kisah Nabi Yunus dengan ekspresi ceria',
            'Sosial Emosional & Kemandirian' => 'bisa memakai sepatu dan merapikan tas sendiri tanpa bantuan ustadzah, mau antri cuci tangan dengan sabar',
            'Seni & Kreativitas' => 'kreatif mencampur warna cat air di atas kertas gambar, bernyanyi nasyid rukun iman dengan riang gembira',
        ];

        $this->catatan_kasar = $contohMap[$this->aspek] ?? 'alhamdulillah ananda aktif mengikuti kegiatan belajar dan interaktif bersama ustadzah';
        $this->errorMessage = '';
    }

    public function generate(): void
    {
        if ($this->isGenerating) {
            return;
        }

        $this->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'aspek' => 'required|string',
            'catatan_kasar' => 'required|string|min:4',
            'tone' => 'required|in:islami,formal,ringkas',
        ]);

        $this->isGenerating = true;
        $this->successAlert = '';
        $this->errorMessage = '';

        try {
            $siswa = Siswa::with('kelasModel')->find($this->siswa_id);
            if (!$siswa) {
                $this->errorMessage = 'Santri tidak ditemukan.';
                return;
            }
            PerkembanganSiswa::authorizeClassAccess(Auth::user(), $siswa);

            /** @var GeminiAiService $service */
            $service = app(GeminiAiService::class);
            $result = $service->rapikanCatatan(
                $siswa->nama_lengkap,
                $this->aspek,
                $this->catatan_kasar,
                $this->tone,
                $this->custom_api_key
            );

            if (($result['status'] ?? '') === 'success') {
                $this->outCatatan = $result['catatan_terapikan'];
                $this->outRekomendasi = $result['rekomendasi_ai'];
                $this->activeSource = $result['source'] ?? 'pedagogical-engine';
                $this->activeModel = $result['model'] ?? 'standar';
            } else {
                $this->errorMessage = 'Gagal memproses catatan. Silakan coba kembali.';
            }
        } finally {
            $this->isGenerating = false;
        }
    }

    public function tolakCatatan(): void
    {
        $this->outCatatan = '';
        $this->outRekomendasi = '';
        $this->activeSource = '';
        $this->activeModel = '';
        $this->successAlert = 'Hasil draf observasi AI telah ditolak/direset.';
    }

    public function simpanKeDatabase(): void
    {
        $this->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'aspek' => 'required|string|max:120',
            'outCatatan' => 'required|string|max:5000',
            'outRekomendasi' => 'nullable|string|max:5000',
        ]);

        $siswa = Siswa::with(['kelasModel', 'walis'])->find($this->siswa_id);
        if (!$siswa) {
            $this->errorMessage = 'Santri tidak valid.';
            return;
        }

        /** @var User|null $user */
        $user = Auth::user();
        PerkembanganSiswa::authorizeClassAccess($user, $siswa);

        $guruId = $user?->guru?->id ?? $siswa->kelasModel?->wali_kelas_id;

        $actorUserId = Auth::id() ?? User::where('role', 'admin')->value('id');

        $perkembangan = PerkembanganSiswa::create([
            'siswa_id' => $siswa->id,
            'guru_id' => $guruId,
            'tanggal' => now()->toDateString(),
            'aspek_perkembangan' => $this->aspek,
            'catatan' => $this->outCatatan,
            'rekomendasi' => $this->outRekomendasi,
            'status_bagikan' => 'sudah_dibagikan',
        ]);

        if ($siswa->walis->isNotEmpty()) {
            foreach ($siswa->walis as $wali) {
                Notifikasi::create([
                    'user_id' => $wali->user_id ?? $actorUserId,
                    'wali_murid_id' => $wali->id,
                    'judul' => "Observasi Baru: Ananda {$siswa->nama_lengkap}",
                    'isi' => "Ustadz/ah telah menambahkan catatan perkembangan aspek {$this->aspek} untuk {$siswa->nama_lengkap}. Silakan lihat di portal Perkembangan Anak.",
                    'tipe' => 'perkembangan',
                    'link_url' => route('wali.perkembangan', ['id' => $siswa->id]),
                    'dibaca_pada' => null,
                ]);
            }
        }

        $this->recentGenerations[] = [
            'id' => $perkembangan->id,
            'siswa' => $siswa->nama_lengkap,
            'aspek' => $this->aspek,
            'waktu' => now()->format('H:i:s'),
        ];

        $this->successAlert = "Alhamdulillah! Catatan observasi ananda {$siswa->nama_lengkap} berhasil disimpan ke buku penghubung dan notifikasi telah terkirim ke wali murid.";
    }

    // -------------------------------------------------------------
    // FUNGSI TAB 2: ASISTEN PENGUMUMAN SEKOLAH
    // -------------------------------------------------------------
    public function isiContohPengumuman(): void
    {
        $this->pengumumanKategori = 'Kegiatan';
        $this->pengumumanTopik = 'Tadabbur Alam & Outing Class Kebun Raya';
        $this->pengumumanDetail = 'Dilaksanakan pada hari Kamis pekan depan. Seluruh santri mengenakan seragam olahraga, membawa botol minum, topi, dan bekal makanan sehat. Kumpul di sekolah pukul 07.30 WIB.';
        $this->pengumumanTarget = 'Wali Murid';
        $this->errorMessage = '';
    }

    public function susunPengumuman(): void
    {
        if ($this->isGenerating) {
            return;
        }

        $this->validate([
            'pengumumanTopik' => 'required|string|min:4',
            'pengumumanDetail' => 'required|string|min:5',
            'pengumumanKategori' => 'required|string',
            'pengumumanTarget' => 'required|in:Semua,Wali Murid,Guru',
        ]);

        $this->isGenerating = true;
        $this->successAlert = '';
        $this->errorMessage = '';

        try {
            /** @var GeminiAiService $service */
            $service = app(GeminiAiService::class);
            $result = $service->susunPengumuman(
                $this->pengumumanKategori,
                $this->pengumumanTopik,
                $this->pengumumanDetail,
                $this->pengumumanTarget,
                $this->custom_api_key
            );

            if (($result['status'] ?? '') === 'success') {
                $this->outPengumumanJudul = $result['judul'];
                $this->outPengumumanIsi = $result['isi'];
                $this->pengumumanSource = $result['source'] ?? 'gemini-ai';
                $this->pengumumanModel = $result['model'] ?? 'gemini';
            } else {
                $this->errorMessage = 'Gagal menyusun pengumuman. Silakan coba kembali.';
            }
        } finally {
            $this->isGenerating = false;
        }
    }

    public function tolakPengumuman(): void
    {
        $this->outPengumumanJudul = '';
        $this->outPengumumanIsi = '';
        $this->pengumumanSource = '';
        $this->pengumumanModel = '';
        $this->successAlert = 'Draf pengumuman AI telah dibatalkan.';
    }

    public function simpanPengumuman(): void
    {
        if (empty($this->outPengumumanJudul) || empty($this->outPengumumanIsi)) {
            $this->errorMessage = 'Belum ada draf pengumuman untuk disimpan.';
            return;
        }

        $this->validate([
            'outPengumumanJudul' => 'required|string|max:255',
            'outPengumumanIsi' => 'required|string|max:10000',
            'pengumumanKategori' => 'required|string|max:60',
            'pengumumanTarget' => 'required|in:Semua,Wali Murid,Guru',
        ]);

        $actorUserId = Auth::id() ?? User::where('role', 'admin')->value('id');
        if (!$actorUserId) {
            $this->errorMessage = 'Akun pengguna tidak teridentifikasi.';
            return;
        }

        $pengumuman = Pengumuman::create([
            'user_id' => $actorUserId,
            'judul' => $this->outPengumumanJudul,
            'isi' => $this->outPengumumanIsi,
            'kategori' => $this->pengumumanKategori,
            'target' => $this->pengumumanTarget,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        app(\App\Services\PengumumanService::class)->publishAndNotify($pengumuman);
        AuditLog::log('create', 'pengumumans', $pengumuman->id, "Penerbitan pengumuman via AI Asisten: {$pengumuman->judul}");

        $this->successAlert = "Alhamdulillah! Pengumuman '{$pengumuman->judul}' berhasil diterbitkan dan siap dibaca oleh sasaran penerima ({$this->pengumumanTarget}).";
    }

    // -------------------------------------------------------------
    // FUNGSI TAB 3: INFORMASI SEKOLAH & FAQ
    // -------------------------------------------------------------
    public function isiContohFaq(string $pertanyaan): void
    {
        $this->pertanyaanFaq = $pertanyaan;
        $this->errorMessage = '';
    }

    public function tanyaFaq(): void
    {
        if ($this->isGenerating) {
            return;
        }

        if (empty(trim($this->pertanyaanFaq))) {
            $this->errorMessage = 'Tuliskan pertanyaan seputar layanan atau informasi TKIT Al-Kautsar.';
            return;
        }

        $this->isGenerating = true;
        $this->errorMessage = '';
        $this->successAlert = '';

        try {
            /** @var GeminiAiService $service */
            $service = app(GeminiAiService::class);
            $result = $service->tanyaFaqSekolah($this->pertanyaanFaq, $this->custom_api_key);

            $this->jawabanFaq = $result['jawaban'] ?? '';
            $this->faqSource = $result['source'] ?? 'faq-engine';
            $this->faqModel = $result['model'] ?? 'gemini';
        } finally {
            $this->isGenerating = false;
        }
    }

    public function resetFaq(): void
    {
        $this->pertanyaanFaq = '';
        $this->jawabanFaq = '';
        $this->faqSource = '';
        $this->faqModel = '';
    }

    // -------------------------------------------------------------
    // FUNGSI TAB 4: UJI KONEKSI & PENGATURAN API KEY
    // -------------------------------------------------------------
    public function testConnection(): void
    {
        /** @var GeminiAiService $service */
        $service = app(GeminiAiService::class);
        $this->connectionResult = $service->testConnection($this->custom_api_key);

        if ($this->connectionResult['success']) {
            if (!empty($this->custom_api_key)) {
                session(['gemini_api_key' => trim($this->custom_api_key)]);
            }
            $this->successAlert = $this->connectionResult['message'];
            $this->errorMessage = '';
        } else {
            $this->errorMessage = $this->connectionResult['message'];
            $this->successAlert = '';
        }
    }

    public function saveApiKeyToSession(): void
    {
        if (empty(trim($this->custom_api_key))) {
            session()->forget('gemini_api_key');
            $this->successAlert = 'API Key sesi telah dikosongkan. Sistem akan menggunakan konfigurasi environment default atau mesin offline pedagogis.';
            return;
        }

        session(['gemini_api_key' => trim($this->custom_api_key)]);
        $this->successAlert = 'API Key Google Gemini berhasil disimpan di sesi Anda!';
        $this->testConnection();
    }

    public function render()
    {
        $siswas = Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
            ->with('kelasModel:id,nama_kelas')
            ->orderBy('nama_lengkap')
            ->get();
        $aspekList = PerkembanganSiswa::ASPEK_LIST;

        $hasGemini = !empty(GeminiAiService::getActiveKey($this->custom_api_key));

        return view('livewire.ai-asisten-realtime', [
            'siswas' => $siswas,
            'aspekList' => $aspekList,
            'hasGemini' => $hasGemini,
        ]);
    }
}
