<?php

namespace Tests\Feature;

use App\Livewire\Auth\AcceptGuruInvitation;
use App\Livewire\Guru\Create as GuruCreate;
use App\Livewire\Guru\Edit as GuruEdit;
use App\Livewire\Guru\Import as GuruImport;
use App\Livewire\Guru\Index as GuruIndex;
use App\Livewire\Guru\RiwayatMengajar;
use App\Livewire\Setup\InitialSetup;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\GuruInvitation;
use App\Models\Kelas;
use App\Models\RaporSiswa;
use App\Models\RiwayatMengajarGuru;
use App\Models\SchoolSetting;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Notifications\GuruAccountInvitationNotification;
use App\Notifications\VerifyPendingEmailNotification;
use App\Services\GuruExcelService;
use App\Services\GuruManagementService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class TeacherManagementCompleteSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected TahunAjaran $taActive;

    protected function setUp(): void
    {
        parent::setUp();

        $this->taActive = TahunAjaran::create([
            'nama' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2027-06-25',
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Administrator Utama',
            'email' => 'admin.utama@tkit-alkautsar.sch.id',
            'role' => 'admin',
            'account_status' => 'active',
        ]);
    }

    private function createGuruWithUser(array $guruOverrides = [], array $userOverrides = []): array
    {
        $unique = uniqid('g', true);
        $user = User::factory()->create(array_merge([
            'name' => $guruOverrides['nama_lengkap'] ?? 'Ustadzah Guru Test',
            'email' => $guruOverrides['email'] ?? "guru.{$unique}@tkit-alkautsar.sch.id",
            'role' => 'guru',
            'account_status' => 'active',
            'email_verified_at' => now(),
        ], $userOverrides));

        $canManage = array_key_exists('can_manage_teachers', $guruOverrides)
            ? (bool) $guruOverrides['can_manage_teachers']
            : false;
        unset($guruOverrides['can_manage_teachers']);

        $guru = Guru::create(array_merge([
            'user_id' => $user->id,
            'nip' => $guruOverrides['nip'] ?? null,
            'nama_lengkap' => 'Ustadzah Guru Test',
            'jenis_kelamin' => 'P',
            'email' => $user->email,
            'no_telepon' => '081234567890',
            'no_hp' => '081234567890',
            'jabatan' => 'Guru Kelas',
            'tanggal_mulai_mengajar' => '2026-07-13',
            'status' => 'aktif',
            'is_active' => true,
        ], $guruOverrides));

        if ($canManage) {
            $guru->forceFill(['can_manage_teachers' => true])->save();
        }

        return [$user, $guru];
    }

    public function test_t01_empty_teacher_page_displays_clean_empty_state(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(GuruIndex::class)
            ->assertStatus(200)
            ->assertViewHas('totalGurus', 0)
            ->assertSee('Belum ada data tenaga pendidik. Silakan tambahkan Guru baru atau import data melalui Excel.');
    }

    public function test_t02_create_valid_teacher_stores_in_mysql_and_writes_audit_log(): void
    {
        $kelas = Kelas::create([
            'nama_kelas' => 'TK-A Ar-Rahman',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->taActive->id,
            'tahun_ajaran' => $this->taActive->nama,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', 'Ustadzah Halimah Sa\'diyah, S.Pd')
            ->set('nip', '199105052020012011')
            ->set('jenisKelamin', 'P')
            ->set('email', 'halimah@tkit-alkautsar.sch.id')
            ->set('noTelepon', '081211223344')
            ->set('jabatan', 'Wali Kelas TK-A')
            ->set('tanggalMulaiMengajar', '2026-07-13')
            ->set('waliKelasId', $kelas->id)
            ->set('tahunAjaranId', $this->taActive->id)
            ->call('save')
            ->assertRedirect(route('gurus.index'));

        $this->assertDatabaseHas('gurus', [
            'nip' => '199105052020012011',
            'nama_lengkap' => 'Ustadzah Halimah Sa\'diyah, S.Pd',
            'no_hp' => '081211223344',
            'status' => 'aktif',
        ]);

        $guru = Guru::where('nip', '199105052020012011')->firstOrFail();
        $this->assertDatabaseHas('riwayat_mengajar_gurus', [
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $this->taActive->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'create',
            'nama_tabel' => 'gurus',
            'record_id' => $guru->id,
        ]);
    }

    public function test_t03_create_teacher_without_name_is_rejected(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', '')
            ->set('jenisKelamin', 'P')
            ->call('save')
            ->assertHasErrors(['namaLengkap' => 'required']);
    }

    public function test_t04_create_teacher_with_duplicate_email_is_rejected(): void
    {
        $this->createGuruWithUser(['email' => 'unik@tkit-alkautsar.sch.id']);
        $this->actingAs($this->admin);

        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', 'Guru Duplikat Email')
            ->set('jenisKelamin', 'P')
            ->set('email', 'unik@tkit-alkautsar.sch.id')
            ->call('save')
            ->assertHasErrors(['email' => 'unique']);
    }

    public function test_t05_create_teacher_with_duplicate_nip_is_rejected(): void
    {
        $this->createGuruWithUser(['nip' => '198801012015012099']);
        $this->actingAs($this->admin);

        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', 'Guru Duplikat NIP')
            ->set('nip', '198801012015012099')
            ->set('jenisKelamin', 'P')
            ->call('save')
            ->assertHasErrors(['nip' => 'unique']);
    }

    public function test_t06_create_multiple_teachers_with_empty_nip_is_allowed(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', 'Guru Tanpa NIP Satu')
            ->set('nip', '')
            ->set('email', 'nonip1@tkit-alkautsar.sch.id')
            ->set('jenisKelamin', 'P')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', 'Guru Tanpa NIP Dua')
            ->set('nip', '')
            ->set('email', 'nonip2@tkit-alkautsar.sch.id')
            ->set('jenisKelamin', 'L')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(2, Guru::whereNull('nip')->count());
    }

    public function test_t07_edit_teacher_updates_profile_preserves_password_and_verifies_email_change(): void
    {
        Notification::fake();

        [$user, $guru] = $this->createGuruWithUser([
            'nama_lengkap' => 'Ustadzah Lama',
            'email' => 'lama@tkit-alkautsar.sch.id',
        ]);
        $originalPasswordHash = $user->password;

        $this->actingAs($this->admin);

        Livewire::test(GuruEdit::class, ['guru' => $guru])
            ->set('namaLengkap', 'Ustadzah Baru, S.Pd')
            ->set('jabatan', 'Koordinator Tahfidz')
            ->set('email', 'baru@tkit-alkautsar.sch.id')
            ->call('update')
            ->assertRedirect(route('gurus.index'));

        $guru->refresh();
        $user->refresh();

        $this->assertEquals('Ustadzah Baru, S.Pd', $guru->nama_lengkap);
        $this->assertEquals('Koordinator Tahfidz', $guru->jabatan);
        $this->assertEquals($originalPasswordHash, $user->password);
        $this->assertEquals('lama@tkit-alkautsar.sch.id', $user->email);
        $this->assertEquals('baru@tkit-alkautsar.sch.id', $user->pending_email);

        Notification::assertSentOnDemand(VerifyPendingEmailNotification::class);
    }

    public function test_t08_double_submit_guard_prevents_duplicate_teacher_creation(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', 'Guru Anti Ganda')
            ->set('nip', '199911112022011001')
            ->set('email', 'antiganda@tkit-alkautsar.sch.id')
            ->set('jenisKelamin', 'L')
            ->set('isSubmitting', true)
            ->call('save');

        $this->assertDatabaseMissing('gurus', ['nip' => '199911112022011001']);
    }

    public function test_t09_safe_delete_succeeds_for_unlinked_teacher(): void
    {
        [$user, $guru] = $this->createGuruWithUser([
            'nama_lengkap' => 'Guru Salah Input',
            'status' => 'tidak_aktif',
            'is_active' => false,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(GuruIndex::class)
            ->call('confirmDelete', $guru->id)
            ->assertSet('showDeleteModal', true)
            ->call('deletePermanently')
            ->assertSee('berhasil dihapus permanen');

        $this->assertDatabaseMissing('gurus', ['id' => $guru->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_t10_safe_delete_rejects_teacher_with_rapor_history(): void
    {
        [$user, $guru] = $this->createGuruWithUser(['nama_lengkap' => 'Guru Pembina Rapor']);
        $kelas = Kelas::create([
            'nama_kelas' => 'TK-B Al-Fatih',
            'tingkat' => 'TK-B',
            'status' => 'arsip',
            'tahun_ajaran_id' => $this->taActive->id,
            'tahun_ajaran' => $this->taActive->nama,
            'wali_kelas_id' => $guru->id,
        ]);

        $siswa = Siswa::create([
            'nis' => 'TKIT-9001',
            'nama_lengkap' => 'Santri Rapor',
            'jenis_kelamin' => 'L',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);

        RaporSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $this->taActive->id,
            'semester' => '1',
            'status' => 'sudah_dibagikan',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(GuruIndex::class)
            ->call('deletePermanently', $guru->id)
            ->assertSee('Penghapusan ditolak');

        $this->assertDatabaseHas('gurus', ['id' => $guru->id]);
    }

    public function test_t11_t12_t13_deactivated_teacher_hidden_from_active_cannot_login_and_existing_session_invalidated(): void
    {
        [$user, $guru] = $this->createGuruWithUser([
            'email' => 'nonaktif.session@tkit-alkautsar.sch.id',
        ], [
            'password' => Hash::make('PasswordKuat123!'),
        ]);

        // Simulasikan session database aktif milik guru tersebut
        DB::table('sessions')->insert([
            'id' => 'sess_guru_' . $user->id,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($this->admin);
        Livewire::test(GuruIndex::class)
            ->call('confirmDeactivate', $guru->id)
            ->set('alasanNonaktif', 'Pindah domisili')
            ->call('deactivateGuru');

        $guru->refresh();
        $user->refresh();
        $this->assertEquals('tidak_aktif', $guru->status);
        $this->assertEquals('inactive', $user->account_status);
        // Session lama dihapus langsung dari DB (T13)
        $this->assertDatabaseMissing('sessions', ['id' => 'sess_guru_' . $user->id]);

        // T11: Keluar dari daftar aktif
        Livewire::test(GuruIndex::class)
            ->assertSet('statusFilter', 'aktif')
            ->assertDontSee($guru->nama_lengkap);

        // T12: Mencoba login baru ditolak
        auth()->logout();
        $loginRes = $this->post('/login', [
            'email' => 'nonaktif.session@tkit-alkautsar.sch.id',
            'password' => 'PasswordKuat123!',
        ]);
        $loginRes->assertSessionHasErrors('email');
        $this->assertGuest();

        // T13: Jika ada session terautentikasi tersisa mencoba buka dashboard, ditolak & di-logout
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_t14_t15_archive_and_restore_teacher_preserves_history(): void
    {
        [, $guru] = $this->createGuruWithUser(['nama_lengkap' => 'Guru Arsip History']);

        $this->actingAs($this->admin);

        // T14 Arsipkan
        Livewire::test(GuruIndex::class)
            ->call('archiveGuru', $guru->id)
            ->assertSee('Arsip Guru');

        $guru->refresh();
        $this->assertEquals('arsip', $guru->status);

        // Tetap dapat dicari di tab Arsip Guru
        Livewire::test(GuruIndex::class)
            ->set('statusFilter', 'arsip')
            ->assertSee('Guru Arsip History');

        // T15 Aktifkan Kembali
        Livewire::test(GuruIndex::class)
            ->call('restoreGuru', $guru->id)
            ->assertSee('diaktifkan kembali');

        $guru->refresh();
        $this->assertEquals('aktif', $guru->status);
        $this->assertTrue((bool) $guru->is_active);
    }

    public function test_t16_deactivate_active_wali_kelas_enforces_assignment_handling(): void
    {
        [, $guru1] = $this->createGuruWithUser(['nama_lengkap' => 'Wali Kelas Lama']);
        [, $guru2] = $this->createGuruWithUser(['nama_lengkap' => 'Wali Kelas Pengganti']);

        $kelas = Kelas::create([
            'nama_kelas' => 'TK-B Al-Ikhlas',
            'tingkat' => 'TK-B',
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->taActive->id,
            'tahun_ajaran' => $this->taActive->nama,
            'wali_kelas_id' => $guru1->id,
        ]);

        $this->actingAs($this->admin);

        // Tanpa memilih pengganti atau melepas penugasan -> error validasi
        Livewire::test(GuruIndex::class)
            ->call('confirmDeactivate', $guru1->id)
            ->call('deactivateGuru')
            ->assertHasErrors('replacementWaliId');

        // Dengan memilih guru pengganti -> kelas beralih aman
        Livewire::test(GuruIndex::class)
            ->call('confirmDeactivate', $guru1->id)
            ->set('replacementWaliId', $guru2->id)
            ->call('deactivateGuru')
            ->assertHasNoErrors();

        $kelas->refresh();
        $this->assertEquals($guru2->id, $kelas->wali_kelas_id);
    }

    public function test_t17_t18_t19_t20_excel_import_valid_invalid_duplicate_and_atomic_rollback(): void
    {
        $excelService = app(GuruExcelService::class);
        $this->actingAs($this->admin);

        // T17: Import Excel (.xlsx nyata) valid
        $validBinary = $excelService->buildXlsxBinary(
            GuruExcelService::TEMPLATE_HEADERS,
            [
                ['Ustadzah Impor Satu, S.Pd', '199401012021012001', 'P', 'impor1@tkit-alkautsar.sch.id', '081200001111', 'Guru Kelas', '2026-07-13'],
                ['Ustadz Impor Dua, S.Pd.I', '', 'L', 'impor2@tkit-alkautsar.sch.id', '081200002222', 'Guru Tahfidz', '2026-07-14'],
            ]
        );
        $uploadValid = UploadedFile::fake()->createWithContent('guru_valid.xlsx', $validBinary);

        Livewire::test(GuruImport::class)
            ->set('file', $uploadValid)
            ->call('previewUpload')
            ->call('confirmImport')
            ->assertSee('2');

        $this->assertDatabaseHas('gurus', ['email' => 'impor1@tkit-alkautsar.sch.id']);
        $this->assertDatabaseHas('gurus', ['email' => 'impor2@tkit-alkautsar.sch.id']);

        // T18: Import tidak valid (salah format file / header rusak / macro)
        $badCsv = UploadedFile::fake()->createWithContent('bad_headers.csv', "KolomSalah,Lainnya\nAbc,123\n");
        Livewire::test(GuruImport::class)
            ->set('file', $badCsv)
            ->call('previewUpload')
            ->assertSee('Struktur kolom tidak sesuai');

        // T19 & T20: Import mengandung baris duplikat dalam file + terhadap MySQL -> seluruh batch ditolak (all-or-nothing)
        $dupBinary = $excelService->buildXlsxBinary(
            GuruExcelService::TEMPLATE_HEADERS,
            [
                ['Guru Baru Bersih', '199501012023012099', 'P', 'bersih.rollback@tkit-alkautsar.sch.id', '081233334444', 'Guru Kelas', '2026-07-13'],
                ['Guru Duplikat DB', '199401012021012001', 'P', 'impor1@tkit-alkautsar.sch.id', '081255556666', 'Guru Kelas', '2026-07-13'],
            ]
        );
        $uploadDup = UploadedFile::fake()->createWithContent('guru_dup.xlsx', $dupBinary);

        Livewire::test(GuruImport::class)
            ->set('file', $uploadDup)
            ->call('previewUpload')
            ->call('confirmImport')
            ->assertSee('duplikat', false);

        // Pastikan 'Guru Baru Bersih' TIDAK ikut tersimpan parsial
        $this->assertDatabaseMissing('gurus', ['email' => 'bersih.rollback@tkit-alkautsar.sch.id']);
    }

    public function test_t21_t22_export_excel_and_print_pdf_produce_valid_sanitized_documents(): void
    {
        $this->createGuruWithUser([
            'nama_lengkap' => '=CMD("calc") Formula Guru',
            'email' => 'export.guru@tkit-alkautsar.sch.id',
        ]);

        $this->actingAs($this->admin);

        // T21: Export Excel
        $excelResponse = $this->get(route('gurus.export', ['status' => 'aktif']));
        $excelResponse->assertStatus(200);
        $excelResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $tmpOut = tempnam(sys_get_temp_dir(), 'exp_') . '.xlsx';
        file_put_contents($tmpOut, $excelResponse->getContent());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpOut) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpOut);

        // Formula prefix disanitasi dengan kutip tunggal & tidak bocorkan password hash
        $this->assertStringContainsString("'=CMD", $sheetXml);
        $this->assertStringNotContainsString('$2y$', $sheetXml);

        // T22: PDF & Cetak Rekap Guru
        $pdfResponse = $this->get(route('gurus.pdf', ['status' => 'aktif']));
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfResponse->getContent());

        $printResponse = $this->get(route('laporan.guru'));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('REKAPITULASI DATA TENAGA PENDIDIK');
    }

    public function test_t23_t24_t25_email_invitation_accept_expired_and_replay_rejected(): void
    {
        Notification::fake();
        $this->actingAs($this->admin);

        // T23: Tambah guru dengan opsi undangan email
        Livewire::test(GuruCreate::class)
            ->set('namaLengkap', 'Ustadzah Undangan Baru')
            ->set('jenisKelamin', 'P')
            ->set('email', 'undangan.baru@tkit-alkautsar.sch.id')
            ->set('jabatan', 'Guru Kelas')
            ->set('sendInvitation', true)
            ->call('save')
            ->assertRedirect(route('gurus.index'));

        $invitedUser = User::where('email', 'undangan.baru@tkit-alkautsar.sch.id')->firstOrFail();
        $this->assertEquals('pending_invitation', $invitedUser->account_status);
        $this->assertEquals('guru', $invitedUser->role);

        $capturedUrl = '';
        Notification::assertSentTo($invitedUser, GuruAccountInvitationNotification::class, function ($notif) use (&$capturedUrl) {
            $capturedUrl = $notif->acceptUrl;
            return str_contains($capturedUrl, '/undangan-guru/');
        });

        $token = basename((string) parse_url($capturedUrl, PHP_URL_PATH));
        // Token di database wajib tersimpan sebagai hash, bukan plaintext
        $this->assertDatabaseMissing('guru_invitations', ['token_hash' => $token]);
        $this->assertDatabaseHas('guru_invitations', ['token_hash' => hash('sha256', $token)]);

        // Guru membuka tautan dan membuat password
        auth()->logout();
        Livewire::test(AcceptGuruInvitation::class, ['token' => $token])
            ->assertSet('statusState', 'valid')
            ->set('password', 'SandiBaruAman2026!')
            ->set('password_confirmation', 'SandiBaruAman2026!')
            ->call('activateAccount')
            ->assertRedirect(route('login'));

        $invitedUser->refresh();
        $this->assertEquals('active', $invitedUser->account_status);
        $this->assertNotNull($invitedUser->email_verified_at);
        $this->assertEquals('guru', $invitedUser->role);
        $this->assertTrue(Hash::check('SandiBaruAman2026!', $invitedUser->password));

        // T25: Token digunakan dua kali harus ditolak
        Livewire::test(AcceptGuruInvitation::class, ['token' => $token])
            ->assertSet('statusState', 'used');

        // T24: Token kedaluwarsa harus ditolak
        $guruExp = Guru::where('email', 'undangan.baru@tkit-alkautsar.sch.id')->firstOrFail();
        $expiredPlain = 'expired_token_' . uniqid();
        GuruInvitation::create([
            'guru_id' => $guruExp->id,
            'user_id' => $invitedUser->id,
            'email' => $invitedUser->email,
            'token_hash' => hash('sha256', $expiredPlain),
            'expires_at' => now()->subHour(),
        ]);

        Livewire::test(AcceptGuruInvitation::class, ['token' => $expiredPlain])
            ->assertSet('statusState', 'expired');
    }

    public function test_t26_t27_unauthorized_teacher_and_wali_murid_are_blocked(): void
    {
        [$guruBiasaUser, $guruBiasa] = $this->createGuruWithUser(['nama_lengkap' => 'Guru Biasa']);
        [, $guruTarget] = $this->createGuruWithUser(['nama_lengkap' => 'Guru Target']);
        $waliUser = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active']);

        // T26: Guru biasa tidak bisa menghapus, membuat, atau memodifikasi guru lain
        $this->actingAs($guruBiasaUser);
        $this->get(route('gurus.create'))->assertStatus(403);
        $this->get(route('gurus.import'))->assertStatus(403);
        $this->get(route('gurus.edit', $guruTarget))->assertStatus(403);
        $this->delete(route('gurus.destroy', $guruTarget))->assertStatus(403);

        Livewire::test(GuruIndex::class)
            ->call('deletePermanently', $guruTarget->id)
            ->assertStatus(403);

        // T27: Wali Murid ditolak dari seluruh halaman pengelolaan guru
        $this->actingAs($waliUser);
        $this->get(route('gurus.index'))->assertRedirect(route('dashboard'));
        $this->post(route('gurus.store'), ['nama_lengkap' => 'Bypass Wali', 'jenis_kelamin' => 'L', 'jabatan' => 'Guru'])
            ->assertStatus(403);
    }

    public function test_t28_livewire_id_tampering_is_blocked(): void
    {
        [, $guruBiasa] = $this->createGuruWithUser(['nama_lengkap' => 'Guru Biasa Lock']);
        [, $guruTarget] = $this->createGuruWithUser(['nama_lengkap' => 'Guru Target Lock']);

        $this->actingAs($this->admin);
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(GuruEdit::class, ['guru' => $guruTarget])
            ->set('guruId', $guruBiasa->id);
    }

    public function test_t29_academic_year_change_preserves_previous_teaching_history(): void
    {
        [, $guru] = $this->createGuruWithUser(['nama_lengkap' => 'Ustadzah Multi Tahun']);
        $taNext = TahunAjaran::create([
            'nama' => '2027/2028',
            'status' => 'mendatang',
            'tanggal_mulai' => '2027-07-12',
            'tanggal_selesai' => '2028-06-23',
        ]);

        $kelasA = Kelas::create([
            'nama_kelas' => 'TK-A Ar-Rahim',
            'tingkat' => 'TK-A',
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->taActive->id,
            'tahun_ajaran' => '2026/2027',
        ]);

        $kelasB = Kelas::create([
            'nama_kelas' => 'TK-B Al-Ikhlas',
            'tingkat' => 'TK-B',
            'status' => 'aktif',
            'tahun_ajaran_id' => $taNext->id,
            'tahun_ajaran' => '2027/2028',
        ]);

        $this->actingAs($this->admin);
        $service = app(GuruManagementService::class);
        $service->assignWaliKelas($guru, $kelasA->id, $this->taActive->id, 'Penugasan TA 2026/2027', $this->admin);
        $service->assignWaliKelas($guru, $kelasB->id, $taNext->id, 'Penugasan TA 2027/2028', $this->admin);

        $this->assertEquals(2, RiwayatMengajarGuru::where('guru_id', $guru->id)->count());
        $this->assertDatabaseHas('riwayat_mengajar_gurus', [
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $this->taActive->id,
            'nama_kelas' => 'TK-A Ar-Rahim',
        ]);
        $this->assertDatabaseHas('riwayat_mengajar_gurus', [
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $taNext->id,
            'nama_kelas' => 'TK-B Al-Ikhlas',
        ]);

        Livewire::test(RiwayatMengajar::class, ['guru' => $guru])
            ->assertSee('TK-A Ar-Rahim')
            ->assertSee('TK-B Al-Ikhlas');
    }

    public function test_t30_t31_production_seeder_clean_and_demo_seeder_blocked_on_production(): void
    {
        // T30: Jalankan ProductionSeeder pada kondisi DB bersih tanpa guru/siswa
        $this->seed(ProductionSeeder::class);
        $this->assertEquals(0, Guru::count());
        $this->assertEquals(0, Siswa::count());
        $this->assertGreaterThanOrEqual(1, User::where('role', 'admin')->count());

        // T31: DemoSeeder menolak berjalan jika env = production (bahkan dengan --force)
        $originalEnv = app()->environment();
        app()['env'] = 'production';
        try {
            $this->expectException(RuntimeException::class);
            (new DemoSeeder())->run();
        } finally {
            app()['env'] = $originalEnv;
        }
    }

    public function test_t32_initial_school_setup_admin_only_saves_to_mysql_without_dummy_data(): void
    {
        [$guruBiasaUser] = $this->createGuruWithUser();
        $this->actingAs($guruBiasaUser);
        $this->get(route('setup.index'))->assertStatus(403);

        $this->actingAs($this->admin);
        Livewire::test(InitialSetup::class)
            ->set('schoolName', 'TKIT Al-Kautsar Resmi')
            ->set('schoolAddress', 'Jl. Raya Cikarang Bekasi')
            ->call('saveIdentity')
            ->assertSet('currentStep', 2)
            ->call('goToStep', 9)
            ->call('completeSetup');

        $this->assertEquals('TKIT Al-Kautsar Resmi', SchoolSetting::getValue('school_name'));
        $this->assertEquals('1', SchoolSetting::getValue('initial_setup_completed'));
        $this->assertEquals(1, Guru::count()); // Tidak ada guru dummy yang dibuat oleh Setup
    }

    public function test_t33_t34_t35_responsive_accessible_markup_contracts(): void
    {
        $this->createGuruWithUser(['nama_lengkap' => 'Ustadzah Responsif']);
        $this->actingAs($this->admin);

        // Periksa struktur responsif, tabel aksesibel, dan popover viewport-aware untuk HP, Tablet, Laptop
        $response = $this->get(route('gurus.index'));
        $response->assertStatus(200);
        $response->assertSee('role="region"', false);
        $response->assertSee('overflow-x-auto', false);
        $response->assertSee('popover="auto"', false);
        $response->assertSee('tkit-anchored-menu', false);
        $response->assertSee('+ Tambah Guru Baru', false);
        $response->assertSee('Import Excel', false);
        $response->assertSee('Export Excel', false);
        $response->assertSee('Cetak Rekap Guru', false);
    }

    public function test_t36_security_regression_bulk_delegated_manager_and_macro_protection(): void
    {
        // Uji delegated teacher manager (`can_manage_teachers = true`)
        [$delegatedUser, $delegatedGuru] = $this->createGuruWithUser([
            'nama_lengkap' => 'Koordinator SDM',
            'can_manage_teachers' => true,
        ]);
        [, $ordinaryGuru] = $this->createGuruWithUser(['nama_lengkap' => 'Guru Biasa Target']);

        $this->actingAs($delegatedUser);
        // Koordinator SDM boleh tambah & arsipkan guru, namun tetap ditolak menghapus permanen (khusus Admin) & ditolak akses Setup Awal Sekolah
        $this->get(route('gurus.create'))->assertStatus(200);
        $this->get(route('setup.index'))->assertStatus(403);
        Livewire::test(GuruIndex::class)
            ->set('selectedIds', [$ordinaryGuru->id])
            ->call('bulkArchive');

        $ordinaryGuru->refresh();
        $this->assertEquals('arsip', $ordinaryGuru->status);

        // Tolak file macro .xlsm
        $fakeMacro = UploadedFile::fake()->create('macro_berbahaya.xlsm', 100);
        Livewire::test(GuruImport::class)
            ->set('file', $fakeMacro)
            ->call('previewUpload')
            ->assertSee('tidak diizinkan');

        // Audit log tidak pernah mengandung plaintext password / bcrypt hash
        $sensitiveLogs = AuditLog::where('keterangan', 'like', '%$2y$%')->count();
        $this->assertEquals(0, $sensitiveLogs);
    }
}
