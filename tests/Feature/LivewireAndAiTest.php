<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Wali;
use App\Services\GeminiAiService;
use App\Livewire\AiAsistenRealtime;
use App\Livewire\AbsensiRealtime;
use App\Livewire\PerkembanganRealtime;
use App\Livewire\PengumumanRealtime;
use App\Livewire\WaliPortalRealtime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireAndAiTest extends TestCase
{
    use RefreshDatabase;

    protected User $guruUser;
    protected User $waliUser;
    protected Siswa $siswa;
    protected Guru $guru;
    protected Wali $wali;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guruUser = User::factory()->create([
            'role' => 'guru',
            'email' => 'guru.test@tkit.sch.id',
        ]);

        $this->guru = Guru::create([
            'user_id' => $this->guruUser->id,
            'nip' => '199001012020012001',
            'nama_lengkap' => 'Ustadzah Fatimah Test',
            'jenis_kelamin' => 'P',
            'email' => 'guru.test@tkit.sch.id',
            'no_telepon' => '081234567890',
            'jabatan' => 'Guru Kelas',
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'TK-A Ar-Rahman',
            'tahun_ajaran' => '2026/2027',
            'wali_kelas_id' => $this->guru->id,
        ]);

        $this->siswa = Siswa::create([
            'nis' => 'TKIT-9901',
            'nama_lengkap' => 'Ahmad Bilal Al-Fatih',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2021-05-10',
            'kelas' => 'TK-A Ar-Rahman',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);

        $this->waliUser = User::factory()->create([
            'role' => 'wali_murid',
            'email' => 'wali.test@tkit.sch.id',
        ]);

        $this->wali = Wali::create([
            'user_id' => $this->waliUser->id,
            'nama' => 'Bapak Bilal',
            'no_hp' => '081398765432',
        ]);

        $this->wali->siswas()->attach($this->siswa->id, ['hubungan' => 'Ayah']);
    }

    public function test_gemini_service_fallback_engine_produces_pedagogical_islamic_output(): void
    {
        $service = new GeminiAiService();
        $result = $service->rapikanCatatan(
            $this->siswa->nama_lengkap,
            'Nilai Agama & Moral',
            'hafal surat an-nas dan al-falaq lancar, ikut sholat dhuha dengan tertib',
            'islami'
        );

        $this->assertEquals('success', $result['status']);
        $this->assertNotEmpty($result['catatan_terapikan']);
        $this->assertNotEmpty($result['rekomendasi_ai']);
        $this->assertStringContainsString('Alhamdulillah', $result['catatan_terapikan']);
    }

    public function test_livewire_ai_asisten_component_renders_and_generates_notes(): void
    {
        $this->actingAs($this->guruUser);

        $test = Livewire::test(AiAsistenRealtime::class)
            ->set('siswa_id', (string) $this->siswa->id)
            ->set('aspek', 'Fisik & Motorik')
            ->set('catatan_kasar', 'sudah bisa menggunting garis lurus dan melipat kertas origami')
            ->call('generate')
            ->assertSet('activeSource', 'pedagogical-engine');

        $this->assertNotEmpty($test->get('outCatatan'));
        $this->assertNotEmpty($test->get('outRekomendasi'));

        $test->call('simpanKeDatabase')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('perkembangan_siswas', [
            'siswa_id' => $this->siswa->id,
            'aspek_perkembangan' => 'Fisik & Motorik',
        ]);
    }

    public function test_livewire_absensi_component_updates_status_in_real_time(): void
    {
        $this->actingAs($this->guruUser);

        Livewire::test(AbsensiRealtime::class)
            ->call('setStatus', $this->siswa->id, 'hadir')
            ->assertSet('kehadiran.' . $this->siswa->id . '.status', 'hadir');

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->siswa->id,
            'status_hadir' => 'hadir',
        ]);

        // Change to izin
        Livewire::test(AbsensiRealtime::class)
            ->call('setStatus', $this->siswa->id, 'izin')
            ->assertSet('kehadiran.' . $this->siswa->id . '.status', 'izin');

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->siswa->id,
            'status_hadir' => 'izin',
        ]);
    }

    public function test_livewire_perkembangan_component_filters_and_modal(): void
    {
        $this->actingAs($this->guruUser);

        PerkembanganSiswa::create([
            'siswa_id' => $this->siswa->id,
            'guru_id' => $this->guru->id,
            'tanggal' => now()->toDateString(),
            'aspek_perkembangan' => 'Kognitif & Logika',
            'catatan' => 'Mampu menyusun balok bertingkat 10 dengan seimbang.',
            'rekomendasi' => 'Ajak ananda bermain lego di rumah.',
        ]);

        Livewire::test(PerkembanganRealtime::class)
            ->set('search', 'balok bertingkat')
            ->assertSee('Mampu menyusun balok bertingkat')
            ->call('openModal')
            ->assertSet('showModal', true);
    }

    public function test_livewire_wali_portal_component_submits_leave_and_reads_notif(): void
    {
        $this->actingAs($this->waliUser);

        $today = now()->toDateString();
        Livewire::test(WaliPortalRealtime::class)
            ->set('izin_siswa_id', (string) $this->siswa->id)
            ->set('izin_tanggal', $today)
            ->set('izin_status', 'sakit')
            ->set('izin_keterangan', 'Ananda sedang demam dan istirahat di rumah')
            ->call('kirimIzin')
            ->assertHasNoErrors();

        // 1. Pastikan tercatat otomatis di Absensi dengan catatan resmi AI
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->siswa->id,
            'status_hadir' => 'sakit',
        ]);

        $absen = Absensi::where('siswa_id', $this->siswa->id)->first();
        $this->assertNotNull($absen);
        $this->assertEquals($today, $absen->tanggal->toDateString());
        $this->assertNotEmpty($absen->keterangan);
        $this->assertStringContainsString('Sakit', $absen->keterangan);

        // 2. Pastikan guru wali kelas menerima notifikasi surat sakit dengan link presensi
        $this->assertDatabaseHas('notifikasis', [
            'guru_id' => $this->guru->id,
            'tipe' => 'izin_sakit',
        ]);

        // 3. Pastikan wali murid menerima konfirmasi notifikasi dengan balasan doa Islami
        $this->assertDatabaseHas('notifikasis', [
            'wali_murid_id' => $this->wali->id,
            'tipe' => 'izin_sakit',
        ]);
    }

    public function test_wali_murid_controller_kirim_izin_notifies_teacher_and_records_via_ai(): void
    {
        $this->actingAs($this->waliUser);

        $tomorrow = now()->addDay()->toDateString();
        $response = $this->post(route('wali.kirim-izin'), [
            'siswa_id' => $this->siswa->id,
            'tanggal' => $tomorrow,
            'status_hadir' => 'izin',
            'keterangan' => 'Izin menghadiri pernikahan kerabat di luar kota',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Absensi otomatis tercatat
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->siswa->id,
            'status_hadir' => 'izin',
        ]);

        $absenIzin = Absensi::where('siswa_id', $this->siswa->id)->first();
        $this->assertNotNull($absenIzin);
        $this->assertEquals($tomorrow, $absenIzin->tanggal->toDateString());

        // Guru menerima notifikasi
        $this->assertDatabaseHas('notifikasis', [
            'guru_id' => $this->guru->id,
            'tipe' => 'izin_sakit',
        ]);
    }
}
