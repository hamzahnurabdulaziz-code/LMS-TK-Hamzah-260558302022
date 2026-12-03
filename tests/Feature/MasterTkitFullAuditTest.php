<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Wali;
use App\Models\TahunAjaran;
use App\Models\SiswaKelas;
use App\Models\Absensi;
use App\Models\PerkembanganSiswa;
use App\Models\Pengumuman;
use App\Models\Notifikasi;
use App\Models\AuditLog;
use App\Models\BackupLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterTkitFullAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** 1. Admin berhasil login */
    public function test_01_admin_berhasil_login(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@tkit-alkautsar.sch.id',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /** 2. Guru berhasil login */
    public function test_02_guru_berhasil_login(): void
    {
        $response = $this->post('/login', [
            'email' => 'fatimah@tkit-alkautsar.sch.id',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /** 3. Wali murid berhasil login */
    public function test_03_wali_murid_berhasil_login(): void
    {
        $response = $this->post('/login', [
            'email' => 'wali@tkit-alkautsar.sch.id',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /** 4. Kredensial salah ditolak */
    public function test_04_kredensial_salah_ditolak(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@tkit-alkautsar.sch.id',
            'password' => 'passwordsalah123',
        ]);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** 5. Role diarahkan ke dashboard yang benar */
    public function test_05_role_diarahkan_ke_dashboard_yang_benar(): void
    {
        // Wali murid melihat portal anak
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
        $response = $this->actingAs($waliUser)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Portal Wali Santri');

        // Guru melihat dashboard administrasi sekolah
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
        $response = $this->actingAs($guruUser)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Data Guru');
        $response->assertSee('Data Siswa');
    }

    /** 6. Admin dapat menambah guru & data tersimpan */
    public function test_06_admin_dapat_menambah_guru(): void
    {
        $admin = User::where('role', 'admin')->first();
        $nip = '199801012025012099';

        $response = $this->actingAs($admin)->post('/gurus', [
            'nip' => $nip,
            'nama_lengkap' => 'Ustadzah Zubaidah, S.Pd',
            'jenis_kelamin' => 'P',
            'jabatan' => 'Guru Sentra Balok',
            'no_telepon' => '081298765432',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('gurus.index'));
        $this->assertDatabaseHas('gurus', [
            'nip' => $nip,
            'nama_lengkap' => 'Ustadzah Zubaidah, S.Pd',
        ]);
    }

    /** 7. NIS duplikat pada siswa ditolak */
    public function test_07_nis_duplikat_pada_siswa_ditolak(): void
    {
        $admin = User::where('role', 'admin')->first();
        $existingSiswa = Siswa::first();

        $response = $this->actingAs($admin)->post('/siswa', [
            'nis' => $existingSiswa->nis, // Duplikat
            'nama_lengkap' => 'Santri Kloning',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);

        $response->assertSessionHasErrors('nis');
    }

    /** 8. Wali murid TIDAK BISA melihat anak pengguna lain (Horizontal Authorization Check) */
    public function test_08_wali_murid_tidak_bisa_melihat_anak_lain(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
        $wali = $waliUser->wali;
        $ownChildrenIds = $wali->siswas->pluck('id')->toArray();

        // Cari santri yang BUKAN anak wali ini
        $otherSiswa = Siswa::whereNotIn('id', $ownChildrenIds)->first();
        $this->assertNotNull($otherSiswa);

        // Coba akses santri lain secara langsung via parameter ID di URL
        $response = $this->actingAs($waliUser)->get('/wali/anak?id=' . $otherSiswa->id);
        $response->assertStatus(403);

        // Coba akses absensi santri lain
        $responseAbsen = $this->actingAs($waliUser)->get('/wali/absensi?id=' . $otherSiswa->id);
        $responseAbsen->assertStatus(403);

        // Coba akses perkembangan santri lain
        $responsePerk = $this->actingAs($waliUser)->get('/wali/perkembangan?id=' . $otherSiswa->id);
        $responsePerk->assertStatus(403);
    }

    /** 9. Guru / Wali tidak dapat mengakses modul master tanpa hak akses */
    public function test_09_wali_tidak_dapat_mengakses_modul_guru(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
        $response = $this->actingAs($waliUser)->get('/absensi');
        // RoleMiddleware mengarahkan kembali ke dashboard dengan pesan peringatan
        $response->assertRedirect(route('dashboard'));
    }

    /** 10. Penempatan siswa ke kelas dan riwayat tahun ajaran tersimpan */
    public function test_10_penempatan_siswa_ke_kelas_tersimpan(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();
        $ta = TahunAjaran::active() ?? TahunAjaran::first();

        $response = $this->actingAs($admin)->post('/siswa', [
            'nis' => 'TKIT-2699',
            'nama_lengkap' => 'Ananda Fatih Ar-Rasyid',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
            'kelas_id' => $kelas->id,
            'tahun_ajaran' => $ta->nama,
        ]);

        $response->assertRedirect(route('siswa.index'));
        $siswa = Siswa::where('nis', 'TKIT-2699')->first();
        $this->assertNotNull($siswa);
        $this->assertDatabaseHas('siswa_kelas', [
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
        ]);
    }

    /** 11. Absensi tersimpan dan duplikasi pada tanggal yang sama dicegah */
    public function test_11_absensi_tersimpan_dan_duplikasi_dicegah(): void
    {
        $guru = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
        $siswa = Siswa::whereHas('kelasModel', fn ($q) => $q->where('wali_kelas_id', $guru->guru->id))->first();
        $today = now()->toDateString();

        // Input absensi pertama (Hadir)
        $this->actingAs($guru)->post('/absensi/batch', [
            'tanggal' => $today,
            'kehadiran' => [
                $siswa->id => [
                    'status' => 'hadir',
                    'keterangan' => 'Datang tepat waktu',
                ],
            ],
        ]);

        $absen1 = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', $today)->first();
        $this->assertNotNull($absen1);
        $this->assertEquals('hadir', $absen1->status_hadir);

        // Input absensi kedua pada tanggal yang sama (Sakit) -> Harus update, tidak boleh menduplikasi baris!
        $this->actingAs($guru)->post('/absensi/batch', [
            'tanggal' => $today,
            'kehadiran' => [
                $siswa->id => [
                    'status' => 'sakit',
                    'keterangan' => 'Demam flu',
                ],
            ],
        ]);

        $count = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', $today)->count();
        $this->assertEquals(1, $count);

        $absenUpdated = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', $today)->first();
        $this->assertEquals('sakit', $absenUpdated->status_hadir);
    }

    /** 12. Draft perkembangan TIDAK terlihat oleh wali murid, hanya yang sudah_dibagikan */
    public function test_12_draft_perkembangan_tidak_terlihat_oleh_wali(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
        $wali = $waliUser->wali;
        $child = $wali->siswas()->first();
        $this->assertNotNull($child);

        // Buat catatan dengan status 'draft'
        $draftNote = PerkembanganSiswa::create([
            'siswa_id' => $child->id,
            'tanggal' => now()->toDateString(),
            'aspek_perkembangan' => 'Kognitif & Logika',
            'catatan' => 'Catatan rahasia draf observasi internal guru',
            'rekomendasi' => 'Rekomendasi internal',
            'status_bagikan' => 'draft',
        ]);

        $response = $this->actingAs($waliUser)->get('/wali/perkembangan?id=' . $child->id);
        $response->assertStatus(200);
        $response->assertDontSee('Catatan rahasia draf observasi internal guru');
    }

    /** 13. Upload foto format JPG valid berhasil, bukan JPG ditolak */
    public function test_13_upload_foto_jpg_valid_dan_tolak_non_jpg(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'admin')->first();

        // 1. File teks palsu (bukan JPG) harus ditolak
        $fakeFile = UploadedFile::fake()->create('document.pdf', 500, 'application/pdf');
        $responseFail = $this->actingAs($admin)->post('/siswa', [
            'nis' => 'TKIT-FAIL',
            'nama_lengkap' => 'Santri Fail',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
            'foto_profil' => $fakeFile,
        ]);
        $responseFail->assertSessionHasErrors('foto_profil');

        // 2. File JPG valid harus berhasil
        $validJpg = UploadedFile::fake()->image('santri.jpg', 400, 400)->size(500);
        $responseSuccess = $this->actingAs($admin)->post('/siswa', [
            'nis' => 'TKIT-PASS',
            'nama_lengkap' => 'Santri Valid JPG',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
            'foto_profil' => $validJpg,
        ]);
        $responseSuccess->assertRedirect(route('siswa.index'));

        $siswa = Siswa::where('nis', 'TKIT-PASS')->first();
        $this->assertNotNull($siswa->foto_profil);
        Storage::disk('public')->assertExists($siswa->foto_profil);
    }

    /** 14. Command Backup database dan Restore verification berhasil */
    public function test_14_backup_dan_restore_database_berhasil(): void
    {
        $exitCode = \Illuminate\Support\Facades\Artisan::call('app:backup-db');
        $this->assertEquals(0, $exitCode);

        $latestBackup = BackupLog::latest()->first();
        $this->assertNotNull($latestBackup);
        $this->assertEquals('success', $latestBackup->status);
        $this->assertFileExists($latestBackup->file_path);

        // Uji pemulihan / restore verification
        $restoreExitCode = \Illuminate\Support\Facades\Artisan::call('app:restore-db', ['file' => basename($latestBackup->file_path)]);
        $this->assertEquals(0, $restoreExitCode);
    }
}
