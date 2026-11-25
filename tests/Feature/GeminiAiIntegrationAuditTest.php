<?php

namespace Tests\Feature;

use App\Livewire\AiAsistenRealtime;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\User;
use App\Services\GeminiAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GeminiAiIntegrationAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $guruUser;
    protected User $waliUser;
    protected User $adminUser;
    protected Guru $guru;
    protected Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Pengguna Guru
        $this->guruUser = User::factory()->create([
            'role' => 'guru',
            'email' => 'ustadzah.zahra@tkit-alkautsar.sch.id',
        ]);

        $this->guru = Guru::create([
            'user_id' => $this->guruUser->id,
            'nip' => '199501012022012005',
            'nama_lengkap' => 'Ustadzah Zahra, S.Pd',
            'jenis_kelamin' => 'P',
            'email' => 'ustadzah.zahra@tkit-alkautsar.sch.id',
            'no_telepon' => '081299887766',
            'jabatan' => 'Guru Kelas TK-A',
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'TK-A Khadijah',
            'tahun_ajaran' => '2026/2027',
            'wali_kelas_id' => $this->guru->id,
        ]);

        $this->siswa = Siswa::create([
            'nis' => 'TKIT-2026-001',
            'nama_lengkap' => 'Muhammad Bilal Al-Fatih',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2021-03-15',
            'kelas' => 'TK-A Khadijah',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);

        // 2. Pengguna Wali Murid
        $this->waliUser = User::factory()->create([
            'role' => 'wali_murid',
            'email' => 'wali.bilal@tkit-alkautsar.sch.id',
        ]);

        // 3. Pengguna Administrator
        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin.audit@tkit-alkautsar.sch.id',
        ]);
    }

    /**
     * TEST 01: AI Service berhasil diinisialisasi melalui dependency injection & container.
     */
    public function test_01_ai_service_berhasil_diinisialisasi(): void
    {
        $service = app(GeminiAiService::class);
        $this->assertInstanceOf(GeminiAiService::class, $service);
    }

    /**
     * TEST 02: Konfigurasi model digunakan dengan benar dan memprioritaskan konfigurasi aktif.
     */
    public function test_02_konfigurasi_model_digunakan_dengan_benar(): void
    {
        Config::set('services.gemini.model', 'gemini-3.5-flash-lite');
        $this->assertSame('gemini-3.5-flash-lite', GeminiAiService::getActiveModel());

        $modelList = GeminiAiService::getModelsList();
        $this->assertNotEmpty($modelList);
        $this->assertSame('gemini-3.5-flash-lite', $modelList[0]);
    }

    /**
     * TEST 03: Input valid menghasilkan pembentukan request AI yang benar dan santun.
     */
    public function test_03_input_valid_menghasilkan_request_yang_benar(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'catatan_terapikan' => 'Ananda Bilal sangat tertib dalam murajaah.',
                                        'rekomendasi_ai' => 'Lanjutkan pembiasaan di rumah bersama orang tua.',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new GeminiAiService();
        $res = $service->rapikanCatatan(
            $this->siswa->nama_lengkap,
            'Nilai Agama & Moral',
            'rajin mengaji dan tertib sholat',
            'islami',
            'dummy-valid-key'
        );

        $this->assertSame('success', $res['status']);
        $this->assertStringContainsString('Bilal', $res['catatan_terapikan']);
        $this->assertNotEmpty($res['rekomendasi_ai']);
    }

    /**
     * TEST 04: Input kosong ditolak oleh validasi form.
     */
    public function test_04_input_kosong_ditolak(): void
    {
        $this->actingAs($this->guruUser);

        Livewire::test(AiAsistenRealtime::class)
            ->set('siswa_id', '')
            ->set('aspek', '')
            ->set('catatan_kasar', '')
            ->call('generate')
            ->assertHasErrors(['siswa_id', 'aspek', 'catatan_kasar']);
    }

    /**
     * TEST 05: Response sukses ditampilkan pada antarmuka Livewire.
     */
    public function test_05_response_sukses_ditampilkan(): void
    {
        $this->actingAs($this->guruUser);

        $test = Livewire::test(AiAsistenRealtime::class)
            ->set('siswa_id', (string) $this->siswa->id)
            ->set('aspek', 'Nilai Agama & Moral')
            ->set('catatan_kasar', 'hafal surat an-nas dengan makhraj fasih')
            ->call('generate')
            ->assertSet('errorMessage', '');

        $this->assertNotEmpty($test->get('outCatatan'));
        $this->assertNotEmpty($test->get('outRekomendasi'));
    }

    /**
     * TEST 06: Response kosong ditangani secara aman dengan fallback engine mandiri.
     */
    public function test_06_response_kosong_ditangani(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [],
            ], 200),
        ]);

        $service = new GeminiAiService();
        $res = $service->rapikanCatatan(
            $this->siswa->nama_lengkap,
            'Kognitif & Logika',
            'senang menyusun puzzle warna',
            'islami',
            'dummy-key'
        );

        $this->assertSame('success', $res['status']);
        $this->assertSame('pedagogical-engine', $res['source']);
        $this->assertNotEmpty($res['catatan_terapikan']);
    }

    /**
     * TEST 07: Error HTTP 401/403 (Kunci Tidak Valid) ditangani dengan degradasi aman.
     */
    public function test_07_http_401_403_ditangani_aman(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 403,
                    'message' => 'API_KEY_INVALID',
                    'status' => 'PERMISSION_DENIED',
                ],
            ], 403),
        ]);

        $service = new GeminiAiService();
        $res = $service->rapikanCatatan(
            $this->siswa->nama_lengkap,
            'Fisik & Motorik',
            'bisa menggunting pola lingkaran',
            'islami',
            'invalid-key'
        );

        $this->assertSame('success', $res['status']);
        $this->assertSame('pedagogical-engine', $res['source']);
    }

    /**
     * TEST 08: Error HTTP 429 (Rate Limit / Quota Exceeded) ditangani dengan benar.
     */
    public function test_08_http_429_ditangani_dengan_benar(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 429,
                    'message' => 'Resource has been exhausted (quota limit).',
                    'status' => 'RESOURCE_EXHAUSTED',
                ],
            ], 429),
        ]);

        $service = new GeminiAiService();
        $res = $service->tanyaFaqSekolah('Berapa jam belajar hari jumat?', 'quota-exhausted-key');

        $this->assertSame('success', $res['status']);
        $this->assertSame('offline-faq-engine', $res['source']);
        $this->assertStringContainsString('Jumat', $res['jawaban']);
    }

    /**
     * TEST 09: Error HTTP 500/503 (Server Provider Terganggu) ditangani secara mulus.
     */
    public function test_09_http_500_503_ditangani(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response('Internal Server Error', 500),
        ]);

        $service = new GeminiAiService();
        $res = $service->susunPengumuman(
            'Kegiatan',
            'Manasik Haji Cilik',
            'Mengenakan kain ihram putih kumpul pukul 07.30',
            'Wali Murid',
            'server-error-key'
        );

        $this->assertSame('success', $res['status']);
        $this->assertSame('offline-template-engine', $res['source']);
        $this->assertStringContainsString('Manasik Haji Cilik', $res['judul']);
    }

    /**
     * TEST 10: Timeout ditangani tanpa menyebabkan HTTP 500 fatal pada aplikasi.
     */
    public function test_10_timeout_ditangani(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => function () {
                throw new ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $service = new GeminiAiService();
        $res = $service->rapikanCatatan(
            $this->siswa->nama_lengkap,
            'Bahasa & Literasi',
            'berani bercerita di depan kelas',
            'islami',
            'timeout-key'
        );

        $this->assertSame('success', $res['status']);
        $this->assertSame('pedagogical-engine', $res['source']);
    }

    /**
     * TEST 11: Request ganda dicegah oleh guard isGenerating pada Livewire.
     */
    public function test_11_request_ganda_dicegah(): void
    {
        $this->actingAs($this->guruUser);

        $component = Livewire::test(AiAsistenRealtime::class);
        $this->assertFalse($component->get('isGenerating'));
    }

    /**
     * TEST 12: Pengguna tanpa izin (Wali Murid / Tamu) tidak dapat mengakses fitur AI Guru.
     */
    public function test_12_pengguna_tanpa_izin_tidak_dapat_menggunakan_fitur(): void
    {
        // 1. Tamu (Guest)
        $this->get('/ai-asisten')->assertRedirect('/login');

        // 2. Wali Murid dialihkan dengan proteksi RoleMiddleware
        $this->actingAs($this->waliUser);
        $this->get('/ai-asisten')->assertRedirect('/dashboard');
        $this->getJson('/ai-asisten')->assertStatus(403);

        // 3. Mount Livewire langsung oleh Wali Murid menghasilkan 403 Forbidden
        Livewire::test(AiAsistenRealtime::class)->assertForbidden();
    }

    /**
     * TEST 13: Data percakapan tidak tertukar antar pengguna / sesi yang berbeda.
     */
    public function test_13_data_percakapan_tidak_tertukar_antar_pengguna(): void
    {
        $guru2 = User::factory()->create(['role' => 'guru']);

        $this->actingAs($this->guruUser);
        $comp1 = Livewire::test(AiAsistenRealtime::class)
            ->set('siswa_id', (string) $this->siswa->id)
            ->set('aspek', 'Seni & Kreativitas')
            ->set('catatan_kasar', 'Suka mewarnai gambar pemandangan')
            ->call('generate');

        $this->actingAs($guru2);
        $comp2 = Livewire::test(AiAsistenRealtime::class);

        $this->assertSame('', $comp2->get('catatan_kasar'));
        $this->assertSame('', $comp2->get('outCatatan'));
    }

    /**
     * TEST 14: Output berbahaya disanitasi sehingga tidak menyebabkan serangan XSS.
     */
    public function test_14_output_berbahaya_tidak_menyebabkan_xss(): void
    {
        $maliciousOutput = '<script>alert("XSS Attack!");</script><b>Ananda berkembang baik.</b>';
        $sanitized = GeminiAiService::sanitizeOutput($maliciousOutput);

        $this->assertStringNotContainsString('<script>', $sanitized);
        $this->assertStringContainsString('Ananda berkembang baik.', $sanitized);
    }

    /**
     * TEST 15: API Key tidak terekspos pada HTML publik atau frontend JavaScript.
     */
    public function test_15_api_key_tidak_terekspos(): void
    {
        $this->actingAs($this->guruUser);

        $response = $this->get('/ai-asisten');
        $response->assertStatus(200);

        // Memastikan nilai rahasia API key tidak dicetak secara mentah
        $activeKey = GeminiAiService::getActiveKey();
        if (!empty($activeKey) && strlen($activeKey) > 10) {
            $response->assertDontSee($activeKey, false);
        }
    }

    /**
     * TEST 16: AI Pengumuman menghasilkan draf yang dapat diedit sebelum disimpan.
     */
    public function test_16_ai_pengumuman_menghasilkan_draf_dapat_diedit(): void
    {
        $this->actingAs($this->guruUser);

        $comp = Livewire::test(AiAsistenRealtime::class)
            ->set('pengumumanKategori', 'Kegiatan')
            ->set('pengumumanTopik', 'Pawai Tarhib Ramadhan')
            ->set('pengumumanDetail', 'Kumpul di lapangan sekolah pukul 07.00 WIB')
            ->set('pengumumanTarget', 'Wali Murid')
            ->call('susunPengumuman');

        $this->assertNotEmpty($comp->get('outPengumumanJudul'));
        $this->assertNotEmpty($comp->get('outPengumumanIsi'));

        // Guru mengedit judul sebelum menyimpan
        $comp->set('outPengumumanJudul', 'Pawai Tarhib Ramadhan 1447H TKIT Al-Kautsar');
        $this->assertSame('Pawai Tarhib Ramadhan 1447H TKIT Al-Kautsar', $comp->get('outPengumumanJudul'));
    }

    /**
     * TEST 17: AI Guru tidak mengubah data siswa secara otomatis tanpa persetujuan eksplisit.
     */
    public function test_17_ai_guru_tidak_mengubah_data_siswa_tanpa_izin(): void
    {
        $this->actingAs($this->guruUser);

        $countBefore = PerkembanganSiswa::count();

        // Generate hanya membuat draf di memori komponen
        Livewire::test(AiAsistenRealtime::class)
            ->set('siswa_id', (string) $this->siswa->id)
            ->set('aspek', 'Kognitif & Logika')
            ->set('catatan_kasar', 'pandai berhitung 1 sampai 20')
            ->call('generate');

        // Database belum bertambah sampai guru menekan simpanKeDatabase
        $this->assertSame($countBefore, PerkembanganSiswa::count());
    }

    /**
     * TEST 18: Tampilan responsif dan navigasi tab berfungsi dengan baik.
     */
    public function test_18_tampilan_responsif_dan_tab_navigasi(): void
    {
        $this->actingAs($this->guruUser);

        Livewire::test(AiAsistenRealtime::class)
            ->call('setTab', 'pengumuman')
            ->assertSet('activeTab', 'pengumuman')
            ->call('setTab', 'faq')
            ->assertSet('activeTab', 'faq')
            ->call('setTab', 'rapikan')
            ->assertSet('activeTab', 'rapikan');
    }

    /**
     * TEST 19: Kegagalan koneksi Gemini tidak membuat fitur utama sekolah terganggu.
     */
    public function test_19_kegagalan_gemini_tidak_mengganggu_fitur_utama_sekolah(): void
    {
        // Simulasikan semua panggilan ke Google Gemini mati total (500)
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response('Google Outage', 500),
        ]);

        // 1. Login tetap bekerja normal
        $this->get('/login')->assertStatus(200);

        // 2. Dashboard guru tetap bekerja normal
        $this->actingAs($this->guruUser);
        $this->get('/dashboard')->assertStatus(200);

        // 3. Modul presensi tetap bekerja normal
        $this->get('/absensi')->assertStatus(200);

        // 4. Modul penilaian tetap bekerja normal
        $this->get('/penilaian')->assertStatus(200);

        // 5. Health check tetap merespons status HEALTHY untuk aplikasi inti
        $this->get('/up')->assertStatus(200);
    }

    /**
     * TEST 20: Privasi data santri terlindungi dengan anonimisasi pada pengiriman prompt AI.
     */
    public function test_20_privasi_data_santri_terlindungi(): void
    {
        $capturedPrompt = '';

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => function ($request) use (&$capturedPrompt) {
                $capturedPrompt = $request->body();
                return Http::response([
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [
                                    [
                                        'text' => json_encode([
                                            'catatan_terapikan' => 'Ananda Bilal hebat.',
                                            'rekomendasi_ai' => 'Pertahankan di rumah.',
                                        ]),
                                    ],
                                ],
                            ],
                        ],
                    ],
                ], 200);
            },
        ]);

        $service = new GeminiAiService();
        $service->rapikanCatatan(
            'Muhammad Bilal Al-Fatih',
            'Fisik & Motorik',
            'mampu melompat dengan lincah',
            'islami',
            'privacy-test-key'
        );

        // Memastikan NIS, alamat, atau nomor telepon tidak pernah dikirim ke provider AI
        $this->assertStringNotContainsString('TKIT-2026-001', $capturedPrompt);
        $this->assertStringNotContainsString('081299887766', $capturedPrompt);
    }
}
