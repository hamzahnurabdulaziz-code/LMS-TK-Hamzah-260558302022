<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Guru;
use App\Models\Wali;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Pengumuman;
use App\Models\Notifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TkitSystemWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }
    public function test_login_page_renders_cleanly(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Portal Masuk Sistem');
        $response->assertSee('Portal Guru');
        $response->assertSee('Portal Wali Santri');
    }

    public function test_register_page_renders_with_student_linking(): void
    {
        $siswa = Siswa::first();
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Pendaftaran Akun Wali Santri');
        $response->assertSee('Kode Undangan Wali Santri');
        // Pastikan PII santri dan opsi daftar publik Guru tidak pernah bocor
        $response->assertDontSee('Tautkan Santri Terdaftar');
        if ($siswa) {
            $response->assertDontSee($siswa->nis);
        }
    }

    public function test_parent_can_register_and_link_student(): void
    {
        $siswa = Siswa::first();
        $this->assertNotNull($siswa);
        $admin = User::where('role', 'admin')->first();
        $generated = \App\Models\SiswaInvite::generateForSiswa($siswa, $admin, 'siti.rahayu.test@email.com', 'Ibu');

        $response = $this->post('/register', [
            'name' => 'Bunda Siti Rahayu',
            'email' => 'siti.rahayu.test@email.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'no_hp' => '081299998888',
            'alamat' => 'Bekasi Timur',
            'hubungan' => 'Ibu',
            'kode_undangan' => $generated['code'],
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'siti.rahayu.test@email.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('wali_murid', $user->role);
        $this->assertNull($user->email_verified_at);

        $wali = $user->wali;
        $this->assertNotNull($wali);
        $this->assertTrue($wali->siswas->contains($siswa->id));
    }

    public function test_teacher_cannot_self_register_publicly(): void
    {
        $response = $this->post('/register', [
            'name' => 'Ustadzah Halimah, S.Pd',
            'email' => 'halimah.guru.test@tkit.sch.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'guru',
            'nip' => '199505052021012099',
            'jenis_kelamin' => 'P',
            'jabatan' => 'Guru Pendamping',
            'no_hp' => '081277776666',
            'alamat' => 'Tambun Selatan',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertNull(User::where('email', 'halimah.guru.test@tkit.sch.id')->first());
    }

    public function test_teacher_can_access_dashboard_and_modules(): void
    {
        $teacher = User::where('role', 'guru')->first();
        $this->assertNotNull($teacher);

        $response = $this->actingAs($teacher)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Data Guru');
        $response->assertSee('Data Siswa');
        $response->assertSee('Pengumuman');
        $response->assertSee('Perkembangan Siswa');

        // Test accessing teacher routes
        $this->actingAs($teacher)->get('/gurus')->assertStatus(200);
        $this->actingAs($teacher)->get('/siswa')->assertStatus(200);
        $this->actingAs($teacher)->get('/kelas')->assertStatus(200);
        $this->actingAs($teacher)->get('/perkembangan')->assertStatus(200);
        $this->actingAs($teacher)->get('/laporan')->assertStatus(200);
        $this->actingAs($teacher)->get('/ai-asisten')->assertStatus(200);
    }

    public function test_wali_murid_restricted_from_teacher_management_routes(): void
    {
        $waliUser = User::where('role', 'wali_murid')->first();
        $this->assertNotNull($waliUser);

        // Accessing /gurus should redirect back to dashboard with error notice
        $response = $this->actingAs($waliUser)->get('/gurus');
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');

        // Accessing /siswa should redirect back to dashboard
        $response = $this->actingAs($waliUser)->get('/siswa');
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');

        // Accessing /laporan should redirect back to dashboard
        $response = $this->actingAs($waliUser)->get('/laporan');
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
    }

    public function test_wali_murid_can_access_parent_portal(): void
    {
        $waliUser = User::where('role', 'wali_murid')->first();
        $this->assertNotNull($waliUser);

        $response = $this->actingAs($waliUser)->get('/dashboard');
        $response->assertStatus(200);

        $response = $this->actingAs($waliUser)->get(route('wali.anak'));
        $response->assertStatus(200);

        $response = $this->actingAs($waliUser)->get(route('wali.absensi'));
        $response->assertStatus(200);

        $response = $this->actingAs($waliUser)->get(route('wali.perkembangan'));
        $response->assertStatus(200);

        $response = $this->actingAs($waliUser)->get(route('wali.notifikasi'));
        $response->assertStatus(200);
    }

    public function test_ai_asisten_generates_pedagogical_output(): void
    {
        $siswa = Siswa::with('kelasModel.waliKelas.user')->first();
        $teacher = $siswa?->kelasModel?->waliKelas?->user ?? User::where('role', 'guru')->first();

        $response = $this->actingAs($teacher)->postJson(route('ai-asisten.generate'), [
            'siswa_id' => $siswa->id,
            'aspek_perkembangan' => 'Nilai Agama & Moral',
            'catatan_kasar' => 'hafal surat an-nas dan al-falaq lancar adab doa makan tertib',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'catatan_terapikan',
            'rekomendasi_ai',
        ]);
        $response->assertJson([
            'status' => 'success',
        ]);
    }

    public function test_recording_observation_notifies_parent(): void
    {
        $siswa = Siswa::with('kelasModel.waliKelas.user')->whereHas('walis')->first();
        $this->assertNotNull($siswa);
        $teacher = $siswa->kelasModel?->waliKelas?->user ?? User::where('role', 'admin')->first();

        $waliCountBefore = Notifikasi::where('wali_murid_id', $siswa->walis->first()->id)->count();

        $response = $this->actingAs($teacher)->post(route('perkembangan.store'), [
            'siswa_id' => $siswa->id,
            'tanggal' => now()->toDateString(),
            'aspek_perkembangan' => 'Fisik & Motorik',
            'catatan' => 'Ananda mampu menggunting bentuk melengkung dengan rapi dan seimbang saat titian bambu.',
            'rekomendasi' => 'Lanjutkan bermain meronce atau plastisin di rumah.',
        ]);

        $response->assertRedirect(route('perkembangan.index'));
        $response->assertSessionHas('success');

        $waliCountAfter = Notifikasi::where('wali_murid_id', $siswa->walis->first()->id)->count();
        $this->assertGreaterThan($waliCountBefore, $waliCountAfter);
    }
}
