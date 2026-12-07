<?php

namespace Tests\Feature;

use App\Livewire\Absensi;
use App\Livewire\AiAsistenRealtime;
use App\Livewire\Auth\Register;
use App\Livewire\Kegiatan;
use App\Livewire\Notifikasi\Index as NotifikasiIndex;
use App\Livewire\Penilaian;
use App\Livewire\Rapor;
use App\Livewire\RekapNilai;
use App\Livewire\Siswa as SiswaLivewire;
use App\Livewire\Wali as WaliLivewire;
use App\Livewire\WaliManagement;
use App\Livewire\WaliMurid\SuratIzinAi;
use App\Models\Absensi as AbsensiModel;
use App\Models\Guru;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan as KegiatanModel;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\PenilaianSiswa;
use App\Models\PerkembanganSiswa;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\SiswaInvite;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Services\SiswaExcelService;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class MasterProductionRemediationTest extends TestCase
{
    use RefreshDatabase;

    private function makeTa(string $nama = '2026/2027', string $status = 'aktif'): TahunAjaran
    {
        return TahunAjaran::create(['nama' => $nama, 'status' => $status]);
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        $user = new User([
            'name' => $overrides['name'] ?? ('User ' . uniqid()),
            'email' => $overrides['email'] ?? ('user_' . uniqid() . '@example.com'),
            'password' => Hash::make('Password123!'),
            'account_status' => $overrides['account_status'] ?? 'active',
        ]);
        $user->forceFill([
            'role' => $role,
            'email_verified_at' => $overrides['email_verified_at'] ?? now(),
        ])->save();

        return $user;
    }

    private function makeGuru(string $nama, array $userOverrides = []): array
    {
        $user = $this->makeUser('guru', array_merge(['name' => $nama], $userOverrides));
        $guru = Guru::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'jenis_kelamin' => 'P',
            'email' => $user->email,
            'jabatan' => 'Guru Kelas',
            'is_active' => true,
            'status' => 'aktif',
        ]);

        return [$user, $guru];
    }

    public function test_admin_can_create_kegiatan_without_fake_guru_id_while_wali_and_cross_class_guru_blocked(): void
    {
        $ta = $this->makeTa();
        $admin = $this->makeUser('admin');
        [$guruAUser, $guruA] = $this->makeGuru('Ustadzah Amina');
        [$guruBUser, $guruB] = $this->makeGuru('Ustadzah Bilqis');
        $waliUser = $this->makeUser('wali_murid');
        Wali::create(['user_id' => $waliUser->id, 'nama' => 'Wali Test', 'no_hp' => '08111']);

        $kelasA = Kelas::create([
            'nama_kelas' => 'Abu Bakar',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruA->id,
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'Umar Bin Khattab',
            'tingkat' => 'TK-B',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruB->id,
        ]);
        $kat = KategoriKegiatan::create(['nama_kategori' => 'Motorik', 'status' => 'aktif', 'urutan' => 1]);

        // Admin akses /kegiatan/create tidak 403 & bisa membuat kegiatan tanpa guru palsu
        $this->actingAs($admin)->get(route('kegiatan.create'))->assertOk();

        Livewire::actingAs($admin)
            ->test(Kegiatan\Create::class)
            ->set('namaKegiatan', 'Menghafal Doa Harian')
            ->set('kategoriKegiatanId', (string) $kat->id)
            ->set('kelasId', (string) $kelasA->id)
            ->set('tahunAjaranId', (string) $ta->id)
            ->set('semester', '1')
            ->call('save')
            ->assertRedirect(route('kegiatan.index'));

        $kegAdmin = KegiatanModel::where('nama_kegiatan', 'Menghafal Doa Harian')->first();
        $this->assertNotNull($kegAdmin);
        $this->assertNull($kegAdmin->guru_id);
        $this->assertSame($admin->id, (int) $kegAdmin->created_by_user_id);

        // Guru B tidak berwenang membuat kegiatan untuk Kelas A maupun mengedit kegiatan Kelas A
        $this->actingAs($guruBUser)->post(route('kegiatan.store'), [
            'nama_kegiatan' => 'Kegiatan Lintas Kelas',
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'status' => 'aktif',
        ])->assertForbidden();

        $this->actingAs($guruBUser)->get(route('kegiatan.edit', $kegAdmin))->assertForbidden();

        // Wali Murid tetap diblokir mengakses maupun membuat kegiatan
        $waliRes = $this->actingAs($waliUser)->get(route('kegiatan.create'));
        $this->assertTrue(in_array($waliRes->status(), [302, 403], true));
        $this->actingAs($waliUser)->post(route('kegiatan.store'), [
            'nama_kegiatan' => 'Kegiatan Ilegal Wali',
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'status' => 'aktif',
        ])->assertForbidden();
        Livewire::actingAs($waliUser)->test(Kegiatan\Create::class)->assertForbidden();
    }

    public function test_dynamic_abcd_class_seeding_preserves_custom_classes_and_bulk_student_placement(): void
    {
        $ta = $this->makeTa();
        $admin = $this->makeUser('admin');
        [$guruAUser, $guruA] = $this->makeGuru('Ustadzah A');
        [$guruKosongUser] = $this->makeGuru('Ustadzah Kosong');

        $customKelas = Kelas::create([
            'nama_kelas' => 'Abu Bakar',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruA->id,
        ]);

        // Seed Kelas A-D via Kelas\Index tanpa menghapus Abu Bakar & aman dipanggil berulang (idempoten)
        Livewire::actingAs($admin)
            ->test(\App\Livewire\Kelas\Index::class)
            ->call('seedInitialClassesABCD')
            ->call('seedInitialClassesABCD');

        foreach (['Abu Bakar', 'Kelas A', 'Kelas B', 'Kelas C', 'Kelas D'] as $expectedName) {
            $this->assertDatabaseHas('kelas', [
                'nama_kelas' => $expectedName,
                'tahun_ajaran_id' => $ta->id,
            ]);
        }

        // Santri belum ditempatkan -> terlihat pada filter unassigned & dapat ditempatkan massal oleh Admin
        $siswaUnassigned = Siswa::create([
            'nis' => '20269001',
            'nama_lengkap' => 'Santri Baru Tanpa Kelas',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
            'kelas_id' => null,
        ]);

        Livewire::actingAs($admin)
            ->test(SiswaLivewire\Index::class)
            ->set('kelasId', 'unassigned')
            ->assertSee('Santri Baru Tanpa Kelas')
            ->set('selectedSiswaIds', [(string) $siswaUnassigned->id])
            ->set('bulkTargetKelasId', (string) $customKelas->id)
            ->call('assignSelectedToKelas');

        $siswaUnassigned->refresh();
        $this->assertSame($customKelas->id, (int) $siswaUnassigned->kelas_id);

        // Guru kelas Abu Bakar langsung melihat santri di kelasnya; guru tanpa kelas mendapat notifikasi ramah
        Livewire::actingAs($guruAUser)
            ->test(SiswaLivewire\Index::class)
            ->assertSee('Santri Baru Tanpa Kelas');

        Livewire::actingAs($guruKosongUser)
            ->test(SiswaLivewire\Index::class)
            ->assertSee('belum ditugaskan sebagai Wali Kelas')
            ->assertDontSee('Santri Baru Tanpa Kelas');
    }

    public function test_strict_siswa_validation_nik_16_digits_nisn_10_digits_and_non_future_birthdate(): void
    {
        $ta = $this->makeTa();
        $admin = $this->makeUser('admin');
        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas A',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
        ]);

        $this->actingAs($admin);

        // NIK kurang / lebih dari 16 digit atau huruf wajib ditolak, NISN bukan 10 digit ditolak, tanggal lahir masa depan ditolak
        Livewire::test(SiswaLivewire\Create::class)
            ->set('nis', '20268801')
            ->set('nisn', '12345')
            ->set('nik', '321601150521')
            ->set('nama_lengkap', 'Santri Uji Validasi')
            ->set('jenis_kelamin', 'L')
            ->set('tanggal_lahir', now()->addDay()->toDateString())
            ->set('kelas_id', (string) $kelas->id)
            ->call('save')
            ->assertHasErrors(['nik', 'nisn', 'tanggal_lahir']);

        // NIK mengandung huruf & 17 digit juga ditolak via POST /siswa
        $this->post(route('siswa.store'), [
            'nis' => '20268802',
            'nik' => '321601150521000A',
            'nama_lengkap' => 'Santri Huruf',
            'jenis_kelamin' => 'P',
            'agama' => 'Islam',
            'status' => 'aktif',
        ])->assertSessionHasErrors('nik');

        // Data valid 16 digit NIK & 10 digit NISN lolos dan tersimpan
        Livewire::test(SiswaLivewire\Create::class)
            ->set('nis', '20268803')
            ->set('nisn', '0123456789')
            ->set('nik', '3216011505210009')
            ->set('nama_lengkap', 'Santri Valid Lengkap')
            ->set('jenis_kelamin', 'P')
            ->set('tanggal_lahir', '2021-05-15')
            ->set('email_wali', 'Wali.Valid@Example.com')
            ->set('kelas_id', (string) $kelas->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('siswa.index'));

        $this->assertDatabaseHas('siswas', [
            'nis' => '20268803',
            'nisn' => '0123456789',
            'nik' => '3216011505210009',
            'email_wali' => 'wali.valid@example.com',
        ]);
    }

    public function test_siswa_excel_import_validation_and_multi_child_auto_link_for_verified_wali(): void
    {
        $ta = $this->makeTa();
        $admin = $this->makeUser('admin');
        Kelas::create([
            'nama_kelas' => 'Kelas A',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
        ]);

        // Wali terverifikasi eksisting memiliki 2 anak yang diimport sekaligus memakai email_wali yang sama
        $waliUser = $this->makeUser('wali_murid', ['email' => 'keluarga.imp@example.com']);
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Bunda Import', 'no_hp' => '08120001']);

        $service = app(SiswaExcelService::class);
        $this->assertNotEmpty($service->generateTemplateXlsx());

        // Uji penolakan NIK tidak valid, tanggal masa depan, dan kelas tidak dikenal
        $badParsed = $service->parseRawRows([
            ['NIS', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'NIK', 'Tanggal Lahir', 'Kelas', 'Email Wali'],
            ['20269901', '123', 'Anak Salah', 'L', '321601', now()->addDays(2)->toDateString(), 'Kelas Z', 'bukan-email'],
        ], $admin);

        $this->assertTrue($badParsed['header_valid']);
        $this->assertCount(0, $badParsed['valid_rows']);
        $this->assertCount(1, $badParsed['invalid_rows']);

        // Uji valid batch dengan 2 bersaudara (same email_wali) & 1 santri tanpa kelas
        $goodParsed = $service->parseRawRows([
            ['NIS', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'NIK', 'Tanggal Lahir', 'Kelas', 'Email Wali'],
            ['20269902', '0123456781', 'Kakak Import', 'L', '3216011001200001', '2020-01-10', 'Kelas A', 'keluarga.imp@example.com'],
            ['20269903', '', 'Adik Import', 'P', '3216015002210002', '2021-02-10', '', 'keluarga.imp@example.com'],
        ], $admin);

        $this->assertEmpty($goodParsed['invalid_rows']);
        $summary = $service->commitImport($goodParsed['valid_rows'], $admin);

        $this->assertSame(2, $summary['created']);
        $this->assertSame(2, $summary['auto_linked']);
        $this->assertCount(2, $wali->fresh()->siswas);
    }

    public function test_self_service_parent_registration_trusted_email_activation_and_admin_wali_queue(): void
    {
        $ta = $this->makeTa();
        $admin = $this->makeUser('admin');
        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas B',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
        ]);

        // Dua santri bersaudara dengan email_wali terpercaya dari sekolah
        $kakak = Siswa::create([
            'nis' => '20267001',
            'nama_lengkap' => 'Fatimah Az-Zahra',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2020-04-01',
            'email_wali' => 'bunda.trusted@example.com',
            'kelas_id' => $kelas->id,
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);
        $adik = Siswa::create([
            'nis' => '20267002',
            'nama_lengkap' => 'Hasan Al-Banna',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2021-09-05',
            'email_wali' => 'bunda.trusted@example.com',
            'kelas_id' => $kelas->id,
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);

        // Halaman login menyebut Daftar sebagai Wali Murid
        $this->get(route('login'))->assertSee('Daftar sebagai Wali Murid');

        // 1. Pendaftaran mandiri TANPA kode undangan berhasil
        Livewire::test(Register::class)
            ->set('name', 'Bunda Trusted')
            ->set('email', 'bunda.trusted@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('no_hp', '081211112222')
            ->set('alamat', 'Bekasi Selatan')
            ->set('hubungan', 'Ibu')
            ->set('child_name', 'Fatimah Az-Zahra')
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $waliUser = User::where('email', 'bunda.trusted@example.com')->firstOrFail();
        $this->assertNull($waliUser->email_verified_at);
        // Sebelum email diverifikasi, data anak TIDAK BOLEH langsung terbuka
        $this->assertCount(0, $waliUser->wali->siswas);

        // 2. Setelah verifikasi email melalui signed URL, kedua anak bersaudara otomatis aktif!
        $verifyUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $waliUser->id,
            'hash' => sha1($waliUser->getEmailForVerification()),
        ]);
        $this->actingAs($waliUser)->get($verifyUrl)->assertRedirect(route('dashboard', absolute: false) . '?verified=1');

        $waliUser->refresh();
        $this->assertNotNull($waliUser->email_verified_at);
        $this->assertCount(2, $waliUser->wali->siswas);

        // 3. Pendaftaran email asing tidak membocorkan anak orang lain dan tetap menunggu verifikasi Admin
        auth()->logout();
        Livewire::test(Register::class)
            ->set('name', 'Wali Asing')
            ->set('email', 'asing.pending@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('no_hp', '081233334444')
            ->set('alamat', 'Tambun')
            ->set('hubungan', 'Ayah')
            ->set('child_name', 'Fatimah Az-Zahra')
            ->set('child_identifier', '20267001')
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $pendingUser = User::where('email', 'asing.pending@example.com')->firstOrFail();
        $this->assertCount(0, $pendingUser->wali->siswas);
        // IDOR langsung ke /wali/anak?id=... harus ditolak 403
        $this->actingAs($pendingUser)->get(route('wali.anak', ['id' => $kakak->id]))->assertForbidden();

        // 4. Admin meninjau di Manajemen Wali Murid, menyetujui, lalu mencabut tautan
        Livewire::actingAs($admin)
            ->test(WaliManagement\Index::class)
            ->assertSee('Wali Asing')
            ->call('approveLink', $pendingUser->wali->id, $kakak->id);

        $this->assertCount(1, $pendingUser->wali->fresh()->siswas);

        Livewire::actingAs($admin)
            ->test(WaliManagement\Index::class)
            ->call('revokeLink', $pendingUser->wali->id, $kakak->id)
            ->call('toggleAccountStatus', $pendingUser->wali->id);

        $this->assertCount(0, $pendingUser->wali->fresh()->siswas);
        $this->assertSame('suspended', $pendingUser->fresh()->account_status);
    }

    public function test_notifications_mobile_safe_and_delete_preserves_source_records_with_idor_protection(): void
    {
        $ta = $this->makeTa();
        [, $guru] = $this->makeGuru('Ustadzah Nisa');
        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas C',
            'tingkat' => 'TK-B',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guru->id,
        ]);

        $waliUserA = $this->makeUser('wali_murid');
        $waliA = Wali::create(['user_id' => $waliUserA->id, 'nama' => 'Wali A', 'no_hp' => '0811']);
        $waliUserB = $this->makeUser('wali_murid');
        $waliB = Wali::create(['user_id' => $waliUserB->id, 'nama' => 'Wali B', 'no_hp' => '0812']);

        $siswaA = Siswa::create([
            'nis' => '20265501',
            'nama_lengkap' => 'Santri Notif',
            'jenis_kelamin' => 'L',
            'kelas_id' => $kelas->id,
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);
        $waliA->allSiswaLinks()->attach($siswaA->id, ['hubungan' => 'Ibu', 'status' => 'terverifikasi']);

        $absensi = AbsensiModel::create([
            'siswa_id' => $siswaA->id,
            'guru_id' => $guru->id,
            'tanggal' => now()->toDateString(),
            'status_hadir' => 'izin',
            'keterangan' => 'Izin keluarga',
        ]);
        $pengumuman = Pengumuman::create([
            'user_id' => $waliUserA->id,
            'judul' => 'Pengumuman Asli',
            'kategori' => 'Umum',
            'target' => 'Semua',
            'tanggal_publish' => now()->toDateString(),
            'isi' => 'Konten pengumuman tetap aman.',
            'status' => 'published',
            'is_active' => true,
        ]);

        $notifA = Notifikasi::create([
            'user_id' => $waliUserA->id,
            'wali_murid_id' => $waliA->id,
            'pengumuman_id' => $pengumuman->id,
            'judul' => 'Pemberitahuan Izin',
            'isi' => 'Surat izin tercatat.',
            'tipe' => 'izin_sakit',
        ]);
        $notifB = Notifikasi::create([
            'user_id' => $waliUserB->id,
            'wali_murid_id' => $waliB->id,
            'judul' => 'Rahasia Wali B',
            'isi' => 'Milik Wali B.',
        ]);

        // Dropdown bell menggunakan layout mobile-safe fixed inset-x-3 top-16
        $this->actingAs($waliUserA)->get(route('dashboard'))
            ->assertSee('fixed inset-x-3 top-16', false)
            ->assertSee('Kelola Notifikasi');

        // Wali A tidak boleh menghapus notifikasi milik Wali B
        $this->actingAs($waliUserA)
            ->delete(route('notifikasi.destroy', $notifB->id))
            ->assertForbidden();
        $this->assertDatabaseHas('notifikasis', ['id' => $notifB->id]);

        // Wali A menghapus notifikasinya sendiri -> notifikasi terhapus, tapi Absensi & Pengumuman asli TETAP UTUH
        Livewire::actingAs($waliUserA)
            ->test(WaliLivewire\Notifikasi::class)
            ->call('deleteNotification', $notifA->id);

        $this->assertDatabaseMissing('notifikasis', ['id' => $notifA->id]);
        $this->assertDatabaseHas('absensis', ['id' => $absensi->id]);
        $this->assertDatabaseHas('pengumumans', ['id' => $pengumuman->id]);

        // Endpoint terpadu /notifikasi berjalan untuk Admin/Guru
        $admin = $this->makeUser('admin');
        Notifikasi::create(['user_id' => $admin->id, 'judul' => 'Info Admin', 'isi' => 'Pesan admin']);
        Livewire::actingAs($admin)
            ->test(NotifikasiIndex::class)
            ->assertSee('Info Admin')
            ->call('clearAll');
        $this->assertSame(0, Notifikasi::where('user_id', $admin->id)->count());
    }

    public function test_absensi_stats_consistency_under_search_invalid_date_and_cross_class_isolation(): void
    {
        $ta = $this->makeTa();
        $admin = $this->makeUser('admin');
        [$guruAUser, $guruA] = $this->makeGuru('Ustadzah A');
        [$guruBUser, $guruB] = $this->makeGuru('Ustadzah B');

        $kelasA = Kelas::create([
            'nama_kelas' => 'Kelas A',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruA->id,
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'Kelas B',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruB->id,
        ]);

        $ahmad = Siswa::create(['nis' => '1001', 'nama_lengkap' => 'Ahmad Fulan', 'jenis_kelamin' => 'L', 'kelas_id' => $kelasA->id, 'agama' => 'Islam', 'status' => 'aktif']);
        $budi = Siswa::create(['nis' => '1002', 'nama_lengkap' => 'Budi Santoso', 'jenis_kelamin' => 'L', 'kelas_id' => $kelasA->id, 'agama' => 'Islam', 'status' => 'aktif']);
        $citra = Siswa::create(['nis' => '1003', 'nama_lengkap' => 'Citra Lestari', 'jenis_kelamin' => 'P', 'kelas_id' => $kelasA->id, 'agama' => 'Islam', 'status' => 'aktif']);
        Siswa::create(['nis' => '1004', 'nama_lengkap' => 'Santri Kelas B', 'jenis_kelamin' => 'L', 'kelas_id' => $kelasB->id, 'agama' => 'Islam', 'status' => 'aktif']);

        $today = now()->toDateString();
        AbsensiModel::create(['siswa_id' => $ahmad->id, 'guru_id' => $guruA->id, 'tanggal' => $today, 'status_hadir' => 'hadir']);
        AbsensiModel::create(['siswa_id' => $budi->id, 'guru_id' => $guruA->id, 'tanggal' => $today, 'status_hadir' => 'hadir']);

        // Saat search = 'Ahmad', totalCount = 1 dan hadirCount = 1 (bukan Semua 1, Hadir 2)
        Livewire::actingAs($guruAUser)
            ->test(Absensi\Index::class)
            ->set('search', 'Ahmad')
            ->assertViewHas('totalCount', 1)
            ->assertViewHas('hadirCount', 1)
            ->assertViewHas('sakitCount', 0)
            ->assertViewHas('izinCount', 0)
            ->assertViewHas('alpaCount', 0)
            ->assertViewHas('belumCount', 0)
            ->set('tanggal', '') // BL-03 empty date guard
            ->assertHasNoErrors();

        // Cross-class Guru B mencoba mengakses kelas A pada /absensi wajib ditolak 403
        $this->actingAs($guruBUser)->get(route('absensi.index', ['kelas_id' => $kelasA->id]))->assertForbidden();
    }

    public function test_repo_doctor_sec_bl_fe_remediation_guarantees(): void
    {
        $ta = $this->makeTa();
        [$guruAUser, $guruA] = $this->makeGuru('Guru A');
        [$guruBUser, $guruB] = $this->makeGuru('Guru B');

        $kelasA = Kelas::create([
            'nama_kelas' => 'Kelas A',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruA->id,
        ]);
        $siswaA = Siswa::create([
            'nis' => '20263301',
            'nama_lengkap' => 'Santri A',
            'jenis_kelamin' => 'L',
            'kelas_id' => $kelasA->id,
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);
        $kat = KategoriKegiatan::create(['nama_kategori' => 'Kognitif', 'status' => 'aktif', 'urutan' => 1]);
        $kegA = KegiatanModel::create([
            'nama_kegiatan' => 'Berhitung',
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'guru_id' => $guruA->id,
            'semester' => '1',
            'status' => 'aktif',
        ]);

        $raporA = RaporSiswa::create([
            'siswa_id' => $siswaA->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'status' => RaporSiswa::STATUS_PUBLISHED,
            'versi' => 1,
            'catatan_wali_kelas' => 'Catatan awal',
            'data_snapshot' => ['catatan' => 'Snapshot Awal', 'penilaian' => []],
        ]);

        // SEC-01: Guru B tidak bisa view/print rapor kelas A
        $this->actingAs($guruBUser)->get(route('rapor.show', $raporA))->assertForbidden();
        $this->actingAs($guruBUser)->get(route('rapor.print', $raporA))->assertForbidden();

        // SEC-04: Guru B tidak bisa memakai AI Asisten untuk siswa Kelas A
        $this->actingAs($guruBUser)->post(route('ai-asisten.generate'), [
            'siswa_id' => $siswaA->id,
            'aspek_perkembangan' => 'Kognitif',
            'catatan_kasar' => 'Santri pandai berhitung',
            'tone' => 'islami',
        ])->assertForbidden();

        // SEC-05: Guru B tidak bisa melihat Kelas\Show milik Kelas A
        $this->actingAs($guruBUser)->get(route('kelas.show', $kelasA))->assertForbidden();

        // BL-01: Draft penilaian tidak bocor ke Rapor\Edit
        PenilaianSiswa::create([
            'siswa_id' => $siswaA->id,
            'kegiatan_id' => $kegA->id,
            'guru_id' => $guruA->id,
            'tanggal_penilaian' => '2026-09-01',
            'skala_capaian' => 'BSH',
            'status' => 'final',
        ]);
        PenilaianSiswa::create([
            'siswa_id' => $siswaA->id,
            'kegiatan_id' => $kegA->id,
            'guru_id' => $guruA->id,
            'tanggal_penilaian' => '2026-09-02',
            'skala_capaian' => 'BB',
            'status' => 'draft',
        ]);

        Livewire::actingAs($guruAUser)
            ->test(Rapor\Edit::class, ['rapor' => $raporA])
            ->assertViewHas('kategoriHasil', function ($hasil) {
                return ($hasil['Kognitif'][0]['capaian'] ?? null) === 'BSH';
            });

        // BL-02: Mengosongkan catatan_wali_kelas diperbolehkan & action_type='draft' tidak merusak snapshot terpublikasi
        $this->actingAs($guruAUser)->put(route('rapor.update', $raporA), [
            'catatan_wali_kelas' => '',
            'action_type' => 'draft',
        ])->assertRedirect();

        $raporA->refresh();
        $this->assertNull($raporA->catatan_wali_kelas);
        $this->assertSame('Snapshot Awal', $raporA->data_snapshot['catatan']);

        // SEC-06 & BL-04: SuratIzinAi mereset draf saat alasan diubah
        $waliUser = $this->makeUser('wali_murid');
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Wali A', 'no_hp' => '0811']);
        $wali->allSiswaLinks()->attach($siswaA->id, ['hubungan' => 'Ibu', 'status' => 'terverifikasi']);

        Livewire::actingAs($waliUser)
            ->test(SuratIzinAi::class)
            ->set('siswa_id', $siswaA->id)
            ->set('alasan', 'Demam tinggi sejak tadi malam')
            ->call('buatDrafAi')
            ->assertNotSet('catatan_resmi', '')
            ->set('status_hadir', 'izin')
            ->assertSet('catatan_resmi', '')
            ->assertSet('draf_surat', '');

        // FE-02: AdminSeeder memakai config() dan tidak butuh env() langsung
        (new AdminSeeder())->run();
        $this->assertDatabaseHas('users', ['role' => 'admin']);
    }

    public function test_post_fix_deep_audit_hardening_and_schema_edge_cases(): void
    {
        $ta = $this->makeTa();
        $admin = $this->makeUser('admin');
        [$guruAUser, $guruA] = $this->makeGuru('Ustadzah A');
        [$guruBUser, $guruB] = $this->makeGuru('Ustadzah B');

        $kelasTanpaWali = Kelas::create([
            'nama_kelas' => 'Kelas Tanpa Wali',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => null,
        ]);
        $kelasA = Kelas::create([
            'nama_kelas' => 'Kelas A',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruA->id,
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'Kelas B',
            'tingkat' => 'TK-B',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $guruB->id,
        ]);

        // 1. Admin mengedit rapor kelas tanpa wali kelas + kegiatan guru_id=null -> tidak crash NOT NULL guru_id
        $siswaTanpaWali = Siswa::create([
            'nis' => '20269501',
            'nama_lengkap' => 'Santri Tanpa Wali',
            'jenis_kelamin' => 'L',
            'kelas_id' => $kelasTanpaWali->id,
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);
        $kat = KategoriKegiatan::create(['nama_kategori' => 'Bahasa', 'status' => 'aktif', 'urutan' => 1]);
        $kegAdminOnly = KegiatanModel::create([
            'nama_kegiatan' => 'Bercerita Islami',
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $kelasTanpaWali->id,
            'tahun_ajaran_id' => $ta->id,
            'guru_id' => null,
            'created_by_user_id' => $admin->id,
            'semester' => '1',
            'status' => 'aktif',
        ]);
        $raporAdminOnly = RaporSiswa::create([
            'siswa_id' => $siswaTanpaWali->id,
            'kelas_id' => $kelasTanpaWali->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'status' => RaporSiswa::STATUS_DRAFT,
            'versi' => 1,
        ]);

        $this->actingAs($admin)->put(route('rapor.update', $raporAdminOnly), [
            'action_type' => 'publish',
            'catatan_wali_kelas' => 'Berkembang baik',
            'penilaians' => [
                $kegAdminOnly->id => [
                    'skala_capaian' => 'BSH',
                    'catatan_guru' => 'Aktif bercerita',
                ],
            ],
        ])->assertRedirect(route('rapor.show', $raporAdminOnly->id));

        $this->assertDatabaseHas('penilaian_siswas', [
            'siswa_id' => $siswaTanpaWali->id,
            'kegiatan_id' => $kegAdminOnly->id,
            'guru_id' => null,
            'skala_capaian' => 'BSH',
        ]);

        // 2. SEC-01: Notifikasi terpisah antara pengirim (guru) dan penerima (wali), guru tidak bisa clearAll notifikasi wali
        $waliUser = $this->makeUser('wali_murid');
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Bunda Solehah', 'no_hp' => '0819']);
        $siswaA = Siswa::create([
            'nis' => '20269502',
            'nama_lengkap' => 'Santri A',
            'jenis_kelamin' => 'P',
            'kelas_id' => $kelasA->id,
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);
        $wali->allSiswaLinks()->attach($siswaA->id, ['hubungan' => 'Ibu', 'status' => 'terverifikasi']);

        Livewire::actingAs($guruAUser)
            ->test(\App\Livewire\Pengumuman\Create::class)
            ->set('judul', 'Informasi Kelas A')
            ->set('target', 'Kelas')
            ->set('selected_kelas_ids', [$kelasA->id])
            ->set('isi', 'Besok kegiatan membawa alat mewarnai.')
            ->call('publish');

        $notifWali = Notifikasi::where('wali_murid_id', $wali->id)->first();
        $this->assertNotNull($notifWali);
        $this->assertSame($waliUser->id, (int) $notifWali->user_id);
        $this->assertSame(0, Notifikasi::ownedBy($guruAUser)->count());

        // Guru clearAll tidak menghapus notifikasi wali
        Livewire::actingAs($guruAUser)->test(NotifikasiIndex::class)->call('clearAll');
        $this->assertDatabaseHas('notifikasis', ['id' => $notifWali->id]);

        // 3. SEC-02 & SEC-03: Cross-class Kegiatan::view blocked (403) & Guru dilarang buat/lihat santri tanpa kelas
        $kegB = KegiatanModel::create([
            'nama_kegiatan' => 'Rahasia Kelas B',
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $ta->id,
            'guru_id' => $guruB->id,
            'semester' => '1',
            'status' => 'aktif',
        ]);
        $this->actingAs($guruAUser)->get(route('kegiatan.show', $kegB))->assertForbidden();

        $siswaKosong = Siswa::create([
            'nis' => '20269503',
            'nama_lengkap' => 'Santri Kosong',
            'jenis_kelamin' => 'L',
            'kelas_id' => null,
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);
        $this->actingAs($guruAUser)->get(route('siswa.show', $siswaKosong))->assertForbidden();
        $this->actingAs($guruAUser)->post(route('siswa.store'), [
            'nis' => '20269504',
            'nama_lengkap' => 'Santri Ilegal Tanpa Kelas',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
        ])->assertForbidden();

        // 4. Absensi malformed ?tanggal=invalid pada GET /absensi tetap 200 tanpa HTTP 500
        $this->actingAs($guruAUser)->get(route('absensi.index', ['tanggal' => 'invalid-date-string']))->assertOk();

        // 5. Verified 1-child wali mengajukan tambah anak tak cocok tetap masuk antrean Menunggu Verifikasi Admin
        Livewire::actingAs($waliUser)
            ->test(WaliLivewire\Anak::class)
            ->set('child_name', 'Calon Anak Kedua Belum Terdaftar')
            ->call('submitChildLinkRequest');

        Livewire::actingAs($admin)
            ->test(WaliManagement\Index::class)
            ->set('statusFilter', 'menunggu_verifikasi')
            ->assertSee('Bunda Solehah')
            ->assertSee('Calon Anak Kedua Belum Terdaftar');
    }
}
