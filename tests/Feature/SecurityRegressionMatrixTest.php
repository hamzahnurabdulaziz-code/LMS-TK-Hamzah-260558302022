<?php

namespace Tests\Feature;

use App\Livewire\Actions\AuthAction;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\PenilaianSiswa;
use App\Models\PerkembanganSiswa;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Models\Kegiatan;
use App\Models\KategoriKegiatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityRegressionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private function seedSecurityScenario(): array
    {
        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'active', 'email_verified_at' => now()]);

        $guruUserA = User::factory()->create(['role' => 'guru', 'account_status' => 'active', 'email_verified_at' => now()]);
        $guruA = Guru::create([
            'user_id' => $guruUserA->id,
            'nama_lengkap' => 'Guru Kelas A',
            'jenis_kelamin' => 'P',
            'email' => $guruUserA->email,
            'status' => 'aktif',
        ]);

        $guruUserB = User::factory()->create(['role' => 'guru', 'account_status' => 'active', 'email_verified_at' => now()]);
        $guruB = Guru::create([
            'user_id' => $guruUserB->id,
            'nama_lengkap' => 'Guru Kelas B',
            'jenis_kelamin' => 'P',
            'email' => $guruUserB->email,
            'status' => 'aktif',
        ]);

        $delegatedUser = User::factory()->create(['role' => 'guru', 'account_status' => 'active', 'email_verified_at' => now()]);
        $delegatedGuru = (new Guru())->forceFill([
            'user_id' => $delegatedUser->id,
            'nama_lengkap' => 'Guru Delegasi',
            'jenis_kelamin' => 'P',
            'email' => $delegatedUser->email,
            'status' => 'aktif',
            'can_manage_teachers' => true,
        ]);
        $delegatedGuru->save();

        $inactiveGuruUser = User::factory()->create(['role' => 'guru', 'account_status' => 'active', 'email_verified_at' => now()]);
        Guru::create([
            'user_id' => $inactiveGuruUser->id,
            'nama_lengkap' => 'Guru Arsip',
            'jenis_kelamin' => 'L',
            'email' => $inactiveGuruUser->email,
            'status' => 'arsip',
        ]);

        $kelasA = Kelas::create([
            'nama_kelas' => 'Kelas A',
            'tingkat' => 'TK-A',
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'wali_kelas_id' => $guruA->id,
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'Kelas B',
            'tingkat' => 'TK-B',
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'wali_kelas_id' => $guruB->id,
        ]);

        $siswaA = Siswa::create([
            'nis' => '26001',
            'nama_lengkap' => 'Santri Kelas A',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'kelas_id' => $kelasA->id,
            'status' => 'aktif',
        ]);
        $siswaB = Siswa::create([
            'nis' => '26002',
            'nama_lengkap' => 'Santri Kelas B',
            'jenis_kelamin' => 'P',
            'agama' => 'Islam',
            'kelas_id' => $kelasB->id,
            'status' => 'aktif',
        ]);

        $kat = KategoriKegiatan::create(['nama_kategori' => 'Motorik', 'urutan' => 1, 'status' => 'aktif']);
        $kegiatanB = Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'nama_kegiatan' => 'Senam Ceria',
            'status' => 'aktif',
        ]);
        $nilaiB = PenilaianSiswa::create([
            'siswa_id' => $siswaB->id,
            'kegiatan_id' => $kegiatanB->id,
            'guru_id' => $guruB->id,
            'tanggal_penilaian' => '2026-08-05',
            'skala_capaian' => 'BSH',
            'status' => 'final',
        ]);
        $perkembanganB = PerkembanganSiswa::create([
            'siswa_id' => $siswaB->id,
            'guru_id' => $guruB->id,
            'tanggal' => '2026-08-05',
            'aspek_perkembangan' => 'Sosial',
            'catatan' => 'Mandiri merapikan mainan.',
            'status_bagikan' => 'sudah_dibagikan',
        ]);
        $raporB = RaporSiswa::create([
            'siswa_id' => $siswaB->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'status' => 'published',
        ]);

        $waliUserA = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active', 'email_verified_at' => now()]);
        $waliA = Wali::create(['user_id' => $waliUserA->id, 'nama' => 'Wali Santri A', 'verification_status' => 'verified']);
        $waliA->allSiswaLinks()->attach($siswaA->id, ['hubungan' => 'Ayah', 'status' => 'terverifikasi', 'verified_at' => now()]);

        $waliUserB = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active', 'email_verified_at' => now()]);
        $waliB = Wali::create(['user_id' => $waliUserB->id, 'nama' => 'Wali Santri B', 'verification_status' => 'verified']);
        $waliB->allSiswaLinks()->attach($siswaB->id, ['hubungan' => 'Ibu', 'status' => 'terverifikasi', 'verified_at' => now()]);

        return compact(
            'ta',
            'admin',
            'guruUserA',
            'guruA',
            'guruUserB',
            'delegatedUser',
            'inactiveGuruUser',
            'kelasA',
            'kelasB',
            'siswaA',
            'siswaB',
            'nilaiB',
            'perkembanganB',
            'raporB',
            'waliUserA',
            'waliUserB',
            'waliB'
        );
    }

    public function test_cross_class_idor_blocked_across_all_teacher_endpoints(): void
    {
        $s = $this->seedSecurityScenario();

        // Guru A tidak boleh mengintip/mengedit/menghapus objek Kelas B
        $this->actingAs($s['guruUserA'])->get(route('siswa.show', $s['siswaB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('siswa.edit', $s['siswaB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('kelas.show', $s['kelasB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('penilaian.edit', $s['nilaiB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->delete(route('penilaian.destroy', $s['nilaiB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('perkembangan.show', $s['perkembanganB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('perkembangan.edit', $s['perkembanganB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->delete(route('perkembangan.destroy', $s['perkembanganB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('rapor.show', $s['raporB']))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('laporan.siswa', ['kelas_id' => $s['kelasB']->id]))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('laporan.guru'))->assertForbidden();
        $this->actingAs($s['guruUserA'])->get(route('gurus.pdf'))->assertForbidden();
    }

    public function test_cross_wali_isolation_and_privilege_escalation_blocks(): void
    {
        $s = $this->seedSecurityScenario();

        // Wali A tidak boleh lihat/cetak rapor Wali B, mengirim izin anak B, atau baca/hapus notif Wali B
        $this->actingAs($s['waliUserA'])->get(route('wali.rapor.detail', $s['raporB']))->assertForbidden();
        $this->actingAs($s['waliUserA'])->get(route('wali.rapor.print', $s['raporB']))->assertForbidden();
        $this->actingAs($s['waliUserA'])->post(route('wali.kirim-izin'), [
            'siswa_id' => $s['siswaB']->id,
            'status_hadir' => 'sakit',
            'tanggal' => '2026-10-01',
            'keterangan' => 'IDOR test',
        ])->assertForbidden();

        $notifB = Notifikasi::create([
            'user_id' => $s['waliUserB']->id,
            'wali_murid_id' => $s['waliB']->id,
            'judul' => 'Rahasia Wali B',
            'isi' => 'Jangan bocor',
        ]);
        $this->actingAs($s['waliUserA'])->delete(route('notifikasi.destroy', $notifB->id))->assertForbidden();

        // Mass assignment role pada registrasi & can_manage_teachers pada Guru model
        \Illuminate\Support\Facades\Auth::logout();
        $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker.role@example.com',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
            'role' => 'admin',
            'child_name' => 'Test Child',
            'hubungan' => 'Wali',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'attacker.role@example.com', 'role' => 'admin']);

        $guruProbe = new Guru(['nama_lengkap' => 'Test', 'can_manage_teachers' => true]);
        $this->assertFalse((bool) ($guruProbe->can_manage_teachers ?? false));
    }

    public function test_admin_only_endpoints_reject_guru_delegated_and_inactive_accounts(): void
    {
        $s = $this->seedSecurityScenario();

        $adminRoutes = ['setup.index', 'kelas.promosi', 'kategori-kegiatan.index', 'system.audit', 'settings.index', 'wali-management.index'];
        foreach ($adminRoutes as $routeName) {
            $respGuru = $this->actingAs($s['guruUserA'])->get(route($routeName));
            $this->assertContains($respGuru->status(), [302, 403], "Guru harus ditolak pada route {$routeName}");

            $respDelegated = $this->actingAs($s['delegatedUser'])->get(route($routeName));
            $this->assertContains($respDelegated->status(), [302, 403], "Guru delegasi harus ditolak pada admin-only {$routeName}");
        }

        // Akun guru arsip ditolak/di-logout oleh middleware
        $this->actingAs($s['inactiveGuruUser'])->get(route('siswa.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_production_blocks_demo_login_and_unauthenticated_health_and_dangerous_uploads(): void
    {
        $s = $this->seedSecurityScenario();
        Storage::fake('public');

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $this->assertFalse(AuthAction::isDemoModeEnabled());
            $this->get('/demo-login/admin')->assertNotFound();
            $this->actingAs($s['guruUserA'])->getJson('/internal/health')->assertForbidden();
        } finally {
            $this->app['env'] = $originalEnv;
            Config::set('services.monitoring.token', env('MONITORING_SECRET_TOKEN'));
        }

        // Upload ekstensi PHP/SVG palsu ditolak oleh validasi siswa store
        $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php');
        $this->actingAs($s['admin'])->post(route('siswa.store'), [
            'nis' => '26999',
            'nama_lengkap' => 'Santri Uji Upload',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'kelas_id' => $s['kelasA']->id,
            'status' => 'aktif',
            'foto' => $badFile,
        ])->assertSessionHasErrors('foto');
    }
}
