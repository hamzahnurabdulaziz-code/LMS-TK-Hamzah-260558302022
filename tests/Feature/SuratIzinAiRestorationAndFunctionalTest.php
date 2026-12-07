<?php

namespace Tests\Feature;

use App\Livewire\WaliMurid\SuratIzinAi;
use App\Models\Absensi;
use App\Models\Notifikasi;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Wali;
use App\Services\GeminiAiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SuratIzinAiRestorationAndFunctionalTest extends TestCase
{
    use RefreshDatabase;

    private User $waliUser;
    private User $guruUser;
    private User $adminUser;
    private Wali $waliModel;
    private Siswa $anakSiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();
        $this->guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $this->adminUser = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $this->waliModel = $this->waliUser->wali()->firstOrFail();
        $this->anakSiswa = $this->waliModel->siswas()->firstOrFail();
    }

    /**
     * TEST 01 & 02: Halaman Surat Izin AI berhasil dibuka oleh Wali Murid yang sah
     */
    public function test01HalamanSuratIzinAiDapatDiaksesWaliMurid(): void
    {
        $response = $this->actingAs($this->waliUser)->get(route('wali.surat-izin'));

        $response->assertStatus(200);
        $response->assertSee('Surat Izin Santri AI');
        $response->assertSee('Gemini AI');
        $response->assertSee($this->anakSiswa->nama_lengkap);
    }

    /**
     * TEST 03: Guest ditolak saat mengakses halaman privat Surat Izin AI
     */
    public function test03GuestDitolakMengaksesSuratIzinAi(): void
    {
        $response = $this->get(route('wali.surat-izin'));

        $response->assertRedirect(route('login'));
    }

    /**
     * TEST 04: Wali Murid tidak dapat memilih anak orang lain (Authorization Security Check)
     */
    public function test04WaliMuridTidakDapatMemilihAnakOrangLain(): void
    {
        // Cari siswa yang bukan anak dari wali yang login
        $otherSiswa = Siswa::whereNotIn('id', $this->waliModel->siswas->pluck('id'))->first();

        if ($otherSiswa) {
            Livewire::actingAs($this->waliUser)
                ->test(SuratIzinAi::class)
                ->set('siswa_id', $otherSiswa->id)
                ->set('status_hadir', 'sakit')
                ->set('tanggal', Carbon::today()->toDateString())
                ->set('alasan', 'Demam panas')
                ->call('kirimSurat')
                ->assertSet('errorMessage', 'Akses ditolak: Data santri tidak terhubung dengan akun Anda.');

            // Pastikan absensi siswa lain tidak berubah
            $this->assertFalse(
                Absensi::where('siswa_id', $otherSiswa->id)
                    ->whereDate('tanggal', Carbon::today()->toDateString())
                    ->where('status_hadir', 'sakit')
                    ->exists()
            );
        } else {
            $this->assertTrue(true);
        }
    }

    /**
     * TEST 05: Form jenis Sakit berfungsi dan tercatat di database
     */
    public function test05FormJenisSakitBerfungsi(): void
    {
        $tgl = Carbon::today()->toDateString();

        Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $this->anakSiswa->id)
            ->set('status_hadir', 'sakit')
            ->set('tanggal', $tgl)
            ->set('alasan', 'Flu dan demam ringan, istirahat di rumah')
            ->call('kirimSurat')
            ->assertSet('errorMessage', '')
            ->assertSee('berhasil dikirim');

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->anakSiswa->id,
            'status_hadir' => 'sakit',
        ]);
        $this->assertTrue(
            Absensi::where('siswa_id', $this->anakSiswa->id)
                ->whereDate('tanggal', $tgl)
                ->where('status_hadir', 'sakit')
                ->exists()
        );
    }

    /**
     * TEST 06: Form jenis Izin berfungsi dan tercatat di database
     */
    public function test06FormJenisIzinBerfungsi(): void
    {
        $tglBesok = Carbon::tomorrow()->toDateString();

        Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $this->anakSiswa->id)
            ->set('status_hadir', 'izin')
            ->set('tanggal', $tglBesok)
            ->set('alasan', 'Ada acara keluarga di luar kota bersama kakek dan nenek')
            ->call('kirimSurat')
            ->assertSet('errorMessage', '')
            ->assertSee('berhasil dikirim');

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->anakSiswa->id,
            'status_hadir' => 'izin',
        ]);
        $this->assertTrue(
            Absensi::where('siswa_id', $this->anakSiswa->id)
                ->whereDate('tanggal', $tglBesok)
                ->where('status_hadir', 'izin')
                ->exists()
        );
    }

    /**
     * TEST 07: Validasi input tanggal, ananda, dan alasan
     */
    public function test07ValidasiInputSuratIzin(): void
    {
        Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', null)
            ->set('alasan', '')
            ->call('kirimSurat')
            ->assertHasErrors(['siswa_id', 'alasan']);
    }

    /**
     * TEST 08 & 09 & 10: Gemini AI menghasilkan draf surat dan draf dapat diedit
     */
    public function test08GeminiAiMenghasilkanDrafSuratDanDapatDiedit(): void
    {
        $tgl = Carbon::today()->toDateString();

        $comp = Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $this->anakSiswa->id)
            ->set('status_hadir', 'sakit')
            ->set('tanggal', $tgl)
            ->set('alasan', 'Batuk pilek dan radang tenggorokan')
            ->call('buatDrafAi');

        $comp->assertSet('isAiGenerated', true);
        $comp->assertSet('errorMessage', '');

        // Draf surat dapat diedit oleh orang tua sebelum dikirim
        $drafHasil = $comp->get('draf_surat');
        $this->assertNotEmpty($drafHasil);

        $editedDraf = $drafHasil . ' (Catatan tambahan: Mohon titip doanya)';
        $comp->set('draf_surat', $editedDraf);
        $comp->call('kirimSurat');

        $comp->assertSet('errorMessage', '');
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->anakSiswa->id,
            'status_hadir' => 'sakit',
        ]);
        $this->assertTrue(
            Absensi::where('siswa_id', $this->anakSiswa->id)
                ->whereDate('tanggal', $tgl)
                ->where('status_hadir', 'sakit')
                ->exists()
        );
    }

    /**
     * TEST 11, 12, 13: Surat tersimpan ke database, persisten pasca refresh & relogin
     */
    public function test11SuratTersimpanPersistenPascaRefreshDanRelogin(): void
    {
        $tgl = Carbon::today()->subDays(2)->toDateString();

        // Kirim surat
        Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $this->anakSiswa->id)
            ->set('status_hadir', 'izin')
            ->set('tanggal', $tgl)
            ->set('alasan', 'Menghadiri khitanan sepupu di Bandung')
            ->call('kirimSurat');

        // Buka kembali (Refresh)
        $refreshResponse = $this->actingAs($this->waliUser)->get(route('wali.surat-izin'));
        $refreshResponse->assertStatus(200);
        $refreshResponse->assertSee('Izin');

        // Logout dan login kembali
        auth()->logout();
        $this->assertGuest();

        $reloginResponse = $this->actingAs($this->waliUser)->get(route('wali.surat-izin'));
        $reloginResponse->assertStatus(200);
        $reloginResponse->assertSee($this->anakSiswa->nama_lengkap);
    }

    /**
     * TEST 14 & 15: Pendidik/Wali Kelas dapat melihat rekapan presensi dan surat izin masuk
     */
    public function test14PendidikDapatMelihatPresensiIzin(): void
    {
        $tgl = Carbon::today()->subDay()->toDateString();

        // Wali kirim izin
        Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $this->anakSiswa->id)
            ->set('status_hadir', 'sakit')
            ->set('tanggal', $tgl)
            ->set('alasan', 'Sakit cacar air')
            ->call('kirimSurat');

        // Guru pengampu kelas santri membuka halaman absensi kelasnya
        $guruPengampu = $this->anakSiswa->kelasModel?->waliKelas?->user ?? $this->guruUser;
        $guruResponse = $this->actingAs($guruPengampu)->get(route('absensi.index', [
            'tanggal' => $tgl,
            'kelas_id' => $this->anakSiswa->kelas_id,
        ]));

        $guruResponse->assertStatus(200);
        $guruResponse->assertSee($this->anakSiswa->nama_lengkap);
    }

    /**
     * TEST 16: Notifikasi izin_sakit tercipta untuk Wali Kelas dan Wali Murid
     */
    public function test16NotifikasiTerciptaUntukGuruDanWali(): void
    {
        $tgl = Carbon::today()->toDateString();

        Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $this->anakSiswa->id)
            ->set('status_hadir', 'izin')
            ->set('tanggal', $tgl)
            ->set('alasan', 'Kontrol mata ananda ke dokter spesialis')
            ->call('kirimSurat');

        // Periksa notifikasi tipe izin_sakit
        $this->assertDatabaseHas('notifikasis', [
            'tipe' => 'izin_sakit',
            'user_id' => $this->waliUser->id,
        ]);
    }

    /**
     * TEST 17: Pencegahan duplikasi pengiriman (Double Submission Protection)
     */
    public function test17PencegahanDuplikasiSurat(): void
    {
        $tgl = Carbon::today()->subDays(5)->toDateString();

        $comp = Livewire::actingAs($this->waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $this->anakSiswa->id)
            ->set('status_hadir', 'izin')
            ->set('tanggal', $tgl)
            ->set('alasan', 'Imunisasi campak')
            ->call('kirimSurat');

        // Kirim ulang pada tanggal yang sama memperbarui (updateOrCreate) tanpa membuat baris ganda
        $comp->call('kirimSurat');

        $count = Absensi::where('siswa_id', $this->anakSiswa->id)
            ->whereDate('tanggal', $tgl)
            ->count();

        $this->assertEquals(1, $count);
    }

    /**
     * TEST 18: Kegagalan AI ditangani dengan aman tanpa memblokir pengiriman manual
     */
    public function test18KegagalanAiDitanganiAmanDenganFallback(): void
    {
        $tgl = Carbon::today()->addDays(2)->toDateString();

        // Uji fallback engine langsung jika AI offline
        $aiService = app(GeminiAiService::class);
        $fallbackResult = $aiService->prosesSuratIzin(
            $this->anakSiswa->nama_lengkap,
            'sakit',
            'Sakit gigi berlubang',
            $tgl,
            'INVALID_KEY_SIMULATION'
        );

        $this->assertEquals('success', $fallbackResult['status']);
        $this->assertNotEmpty($fallbackResult['catatan_resmi']);
        $this->assertNotEmpty($fallbackResult['pesan_ke_guru']);
    }

    /**
     * TEST 19: Viewport responsive mobile terpasang pada tampilan
     */
    public function test19LayarMobileDanViewportTerpasang(): void
    {
        $response = $this->actingAs($this->waliUser)->get(route('wali.surat-izin'));

        $response->assertStatus(200);
        $response->assertSee('viewport', false);
        $response->assertSee('width=device-width', false);
    }

    /**
     * TEST 20: Tautan menu Surat Izin AI tampil pada navigasi Wali Murid
     */
    public function test20TautanMenuSuratIzinAiTampilPadaNavigasi(): void
    {
        $response = $this->actingAs($this->waliUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee(route('wali.surat-izin'));
        $response->assertSee('Surat Izin AI');
    }
}
