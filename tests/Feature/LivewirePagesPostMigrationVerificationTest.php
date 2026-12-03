<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Kegiatan;
use App\Models\RaporSiswa;
use App\Models\PerkembanganSiswa;
use App\Models\Pengumuman;
use App\Models\Absensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewirePagesPostMigrationVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_01_public_and_health_routes_render_ok(): void
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/forgot-password')->assertStatus(200);
        $this->get('/up')->assertStatus(200);
        $this->get('/internal/health')->assertStatus(200);
    }

    public function test_02_demo_login_quick_switches_redirect_correctly(): void
    {
        $resAdmin = $this->get('/demo-login/admin');
        $resAdmin->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'admin@tkit-alkautsar.sch.id')->first());

        $resGuru = $this->get('/demo-login/guru');
        $resGuru->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first());

        $resWali = $this->get('/demo-login/wali');
        $resWali->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'wali@tkit-alkautsar.sch.id')->first());
    }

    public function test_03_admin_can_access_all_migrated_livewire_pages(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->first();
        $this->actingAs($admin);

        // Core Pages
        $this->get('/dashboard')->assertStatus(200);
        $this->get('/gurus')->assertStatus(200);
        $this->get('/gurus/create')->assertStatus(200);
        $guru = Guru::first();
        if ($guru) {
            $this->get("/gurus/{$guru->id}")->assertStatus(200);
            $this->get("/gurus/{$guru->id}/edit")->assertStatus(200);
        }

        $this->get('/siswa')->assertStatus(200);
        $this->get('/siswa/create')->assertStatus(200);
        $siswa = Siswa::first();
        if ($siswa) {
            $this->get("/siswa/{$siswa->id}")->assertStatus(200);
            $this->get("/siswa/{$siswa->id}/edit")->assertStatus(200);
        }

        $this->get('/kelas')->assertStatus(200);
        $kelas = Kelas::first();
        if ($kelas) {
            $this->get("/kelas/{$kelas->id}")->assertStatus(200);
        }

        $this->get('/tahun-ajaran')->assertStatus(200);
        $this->get('/tahun-ajaran/create')->assertStatus(200);
        $ta = TahunAjaran::first();
        if ($ta) {
            $this->get("/tahun-ajaran/{$ta->id}/edit")->assertStatus(200);
        }

        $this->get('/kegiatan')->assertStatus(200);
        // Admin dilarang menambah kegiatan pembelajaran (khusus kewenangan Guru/Pendidik)
        $this->get('/kegiatan/create')->assertStatus(403);
        $kegiatan = Kegiatan::first();
        if ($kegiatan) {
            // Admin dilarang mengedit kegiatan pembelajaran (khusus kewenangan Guru pengampu/wali kelas)
            $this->get("/kegiatan/{$kegiatan->id}/edit")->assertStatus(403);
        }

        $this->get('/penilaian')->assertStatus(200);
        $this->get('/penilaian/riwayat')->assertStatus(200);
        $this->get('/rekap-nilai')->assertStatus(200);

        $this->get('/rapor')->assertStatus(200);
        $rapor = RaporSiswa::first();
        if ($rapor) {
            $this->get("/rapor/{$rapor->id}")->assertStatus(200);
            $this->get("/rapor/{$rapor->id}/edit")->assertStatus(200);
            $this->get("/rapor/{$rapor->id}/print")->assertStatus(200);
        }

        $this->get('/perkembangan')->assertStatus(200);
        $this->get('/perkembangan/create')->assertStatus(200);
        $perkembangan = PerkembanganSiswa::first();
        if ($perkembangan) {
            $this->get("/perkembangan/{$perkembangan->id}/edit")->assertStatus(200);
        }

        $this->get('/absensi')->assertStatus(200);
        $this->get('/pengumuman')->assertStatus(200);
        $this->get('/pengumuman/create')->assertStatus(200);
        $pengumuman = Pengumuman::first();
        if ($pengumuman) {
            $this->get("/pengumuman/{$pengumuman->id}")->assertStatus(200);
        }

        $this->get('/laporan')->assertStatus(200);
        $this->get('/laporan/guru')->assertStatus(200);
        $this->get('/laporan/siswa')->assertStatus(200);
        $this->get('/laporan/absensi')->assertStatus(200);
        $this->get('/laporan/perkembangan')->assertStatus(200);

        $this->get('/profile')->assertStatus(200);
        $this->get('/change-password')->assertStatus(200);
    }

    public function test_04_guru_can_access_teaching_and_assessment_pages(): void
    {
        $guru = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
        $this->actingAs($guru);

        $this->get('/dashboard')->assertStatus(200);
        $this->get('/absensi')->assertStatus(200);
        $this->get('/kegiatan')->assertStatus(200);
        $this->get('/kegiatan/create')->assertStatus(200);
        $kegiatan = Kegiatan::where('guru_id', $guru->guru?->id)->first() ?? Kegiatan::first();
        if ($kegiatan && $guru->guru) {
            $kegiatan->update(['guru_id' => $guru->guru->id]);
            $this->get("/kegiatan/{$kegiatan->id}/edit")->assertStatus(200);
        }
        $this->get('/penilaian')->assertStatus(200);
        $this->get('/penilaian/riwayat')->assertStatus(200);
        $this->get('/rekap-nilai')->assertStatus(200);
        $this->get('/rapor')->assertStatus(200);
        $this->get('/ai-asisten')->assertStatus(200);
        $this->get('/pengumuman')->assertStatus(200);
    }

    public function test_05_wali_murid_can_access_parent_portal_pages(): void
    {
        $wali = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
        $this->actingAs($wali);

        $this->get('/dashboard')->assertStatus(200);
        $this->get('/wali/anak')->assertStatus(200);
        $this->get('/wali/absensi')->assertStatus(200);
        $this->get('/wali/perkembangan')->assertStatus(200);
        $this->get('/wali/rapor')->assertStatus(200);
        $this->get('/wali/jadwal')->assertStatus(200);
        $this->get('/wali/pengumuman')->assertStatus(200);
        $this->get('/wali/notifikasi')->assertStatus(200);
    }

    public function test_06_livewire_components_can_mount_and_render_reactively(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->first();
        $this->actingAs($admin);

        Livewire::test(\App\Livewire\Dashboard\AdminDashboard::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Absensi\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\AiAsisten\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Perkembangan\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Guru\Index::class)
            ->assertStatus(200)
            ->set('search', 'Fatimah')
            ->assertSee('Fatimah');

        Livewire::test(\App\Livewire\Siswa\Index::class)
            ->assertStatus(200)
            ->set('search', 'Hafizh')
            ->assertSee('Hafizh');

        Livewire::test(\App\Livewire\Kelas\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\TahunAjaran\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Kegiatan\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Penilaian\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\RekapNilai\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Rapor\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Laporan\Index::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Profile\Edit::class)
            ->assertStatus(200);

        // Test Wali components
        $wali = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
        $this->actingAs($wali);

        Livewire::test(\App\Livewire\Dashboard\WaliDashboard::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Wali\Anak::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Wali\Absensi::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Wali\Perkembangan::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Wali\Rapor::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Wali\Jadwal::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Wali\Notifikasi::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Wali\Pengumuman::class)
            ->assertStatus(200);

        // Test WaliMurid components
        Livewire::test(\App\Livewire\WaliMurid\Dashboard::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\WaliMurid\Anak::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\WaliMurid\Absensi::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\WaliMurid\Perkembangan::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\WaliMurid\Rapor::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\WaliMurid\Jadwal::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\WaliMurid\Notifikasi::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\WaliMurid\Pengumuman::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Notifikasi\Index::class)
            ->assertStatus(200);

        // Test Auth components
        Livewire::test(\App\Livewire\Auth\Login::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Auth\Register::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Auth\ForgotPassword::class)
            ->assertStatus(200);

        Livewire::test(\App\Livewire\Auth\ConfirmPassword::class)
            ->assertStatus(200);
    }

    public function test_07_database_persistence_absensi_crud_and_rekap(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
        $this->actingAs($guruUser);

        $siswa = Siswa::whereHas('kelasModel', fn ($q) => $q->where('wali_kelas_id', $guruUser->guru->id))->first();
        $this->assertNotNull($siswa);

        $testDate = '2026-11-20';

        // 1. Simpan absensi siswa
        $response = $this->post('/absensi/batch', [
            'tanggal' => $testDate,
            'kehadiran' => [
                $siswa->id => [
                    'status' => 'hadir',
                    'keterangan' => 'Hadir tepat waktu',
                ],
            ],
        ]);
        $response->assertSessionHasNoErrors();

        // 2. Refresh & verifikasi tersimpan di database
        $absen1 = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', $testDate)->first();
        $this->assertNotNull($absen1);
        $this->assertEquals('hadir', $absen1->status_hadir);

        // 3. Edit absensi menjadi sakit
        $responseEdit = $this->post('/absensi/batch', [
            'tanggal' => $testDate,
            'kehadiran' => [
                $siswa->id => [
                    'status' => 'sakit',
                    'keterangan' => 'Demam pilek',
                ],
            ],
        ]);
        $responseEdit->assertSessionHasNoErrors();

        // 4. Verifikasi perubahan di database
        $absen2 = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', $testDate)->first();
        $this->assertNotNull($absen2);
        $this->assertEquals('sakit', $absen2->status_hadir);
        $this->assertEquals('Demam pilek', $absen2->keterangan);
    }

    public function test_08_database_persistence_penilaian_and_rapor_consistency(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
        $this->actingAs($guruUser);

        $siswa = Siswa::whereHas('kelasModel', fn ($q) => $q->where('wali_kelas_id', $guruUser->guru->id))->first();
        $kegiatan = Kegiatan::first();
        $this->assertNotNull($siswa);
        $this->assertNotNull($kegiatan);

        // Pastikan kegiatan terkait dengan guru atau kelas yang diampu guru
        if ($guruUser->guru) {
            $kegiatan->update([
                'guru_id' => $guruUser->guru->id,
                'kelas_id' => $siswa->kelas_id,
            ]);
        }

        // 1. Simpan penilaian santri
        $response = $this->post('/penilaian', [
            'kegiatan_id' => $kegiatan->id,
            'tanggal_penilaian' => '2026-11-20',
            'penilaian' => [
                $siswa->id => [
                    'skala' => 'BSH',
                    'catatan' => 'Ananda mampu mengikuti kegiatan dengan sangat baik',
                ],
            ],
        ]);
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penilaian_siswas', [
            'siswa_id' => $siswa->id,
            'kegiatan_id' => $kegiatan->id,
            'skala_capaian' => 'BSH',
        ]);

        // 2. Generate rapor untuk santri
        $ta = TahunAjaran::active() ?? TahunAjaran::first();
        $resRapor = $this->post('/rapor/generate', [
            'siswa_id' => $siswa->id,
            'kelas_id' => $siswa->kelas_id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
        ]);
        $resRapor->assertSessionHasNoErrors();

        $rapor = RaporSiswa::where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', 1)
            ->first();

        $this->assertNotNull($rapor);
        $this->assertEquals($siswa->id, $rapor->siswa_id);
    }

    public function test_09_wali_murid_kirim_izin_and_notifikasi(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
        $this->actingAs($waliUser);

        $siswa = $waliUser->wali?->siswas()->first();
        $this->assertNotNull($siswa);

        $resIzin = $this->post('/wali/kirim-izin', [
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-11-21',
            'status_hadir' => 'sakit',
            'keterangan' => 'Ananda izin istirahat di rumah karena imunisasi.',
        ]);
        $resIzin->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $waliUser->id,
            'tipe' => 'izin_sakit',
        ]);
    }
}
