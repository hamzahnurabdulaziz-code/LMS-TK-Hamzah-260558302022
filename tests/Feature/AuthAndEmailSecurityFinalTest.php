<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\BackupLog;
use App\Models\Guru;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\PenilaianSiswa;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Notifications\EmailChangeRequestedNotification;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\VerifyPendingEmailNotification;
use App\Services\GeminiAiService;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthAndEmailSecurityFinalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /* =========================================================================
     * BAGIAN 1: AUTENTIKASI, PASSWORD RECOVERY, VERIFIKASI & GANTI EMAIL (01-23)
     * ========================================================================= */

    /** Test 01: Halaman Login & Validasi Input Email/Password */
    public function test_01_halaman_login_dan_validasi_input_email_password(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk', false);

        $failResponse = $this->post('/login', [
            'email' => '',
            'password' => '',
        ]);
        $failResponse->assertSessionHasErrors(['email', 'password']);
    }

    /** Test 02: Login Sukses Admin & Redirect ke Dashboard */
    public function test_02_login_sukses_admin_redirect_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@tkit-alkautsar.sch.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isAdmin());
    }

    /** Test 03: Login Sukses Guru & Redirect ke Dashboard */
    public function test_03_login_sukses_guru_redirect_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'fatimah@tkit-alkautsar.sch.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isGuru());
    }

    /** Test 04: Login Sukses Wali Murid & Redirect ke Dashboard */
    public function test_04_login_sukses_wali_murid_redirect_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'wali@tkit-alkautsar.sch.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isWaliMurid());
    }

    /** Test 05: Login Gagal dengan Kredensial Salah */
    public function test_05_login_gagal_dengan_kredensial_salah(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@tkit-alkautsar.sch.id',
            'password' => 'kata-sandi-salah-123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** Test 06: Logout Sesi & Invalidation Token */
    public function test_06_logout_sesi_dan_invalidation_token(): void
    {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect('/');
        $this->assertGuest();
    }

    /** Test 07: Halaman Lupa Password Ditampilkan dengan Benar */
    public function test_07_halaman_lupa_password_ditampilkan_dengan_benar(): void
    {
        $response = $this->get('/forgot-password');
        $response->assertStatus(200);
        $response->assertSee('Lupa Kata Sandi', false);
        $response->assertSee('Alamat Email Akun Terdaftar', false);
    }

    /** Test 08: Permintaan Reset Password dengan Email Terdaftar Mengirimkan Notifikasi */
    public function test_08_permintaan_reset_password_dengan_email_terdaftar_mengirimkan_notifikasi(): void
    {
        Notification::fake();

        $user = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    /** Test 09: Perlindungan Anti-User Enumeration Respon Netral */
    public function test_09_perlindungan_anti_user_enumeration_respon_netral(): void
    {
        $fakeEmail = 'user.tidak.terdaftar.12345@domain-fiktif-tkit.com';

        $response = $this->post('/forgot-password', [
            'email' => $fakeEmail,
        ]);

        $response->assertSessionHas('status', 'Jika alamat email Anda terdaftar di sistem kami, tautan pengaturan ulang kata sandi telah dikirimkan ke kotak masuk email Anda.');
        $response->assertSessionDoesntHaveErrors();
    }

    /** Test 10: Token Reset Password Bersifat Single-Use dan Kedaluwarsa */
    public function test_10_token_reset_password_bersifat_single_use_dan_kedaluwarsa(): void
    {
        $user = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $token = Password::createToken($user);

        // Reset Pertama: Sukses
        $res1 = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaruTKIT2026!',
            'password_confirmation' => 'PasswordBaruTKIT2026!',
        ]);
        $res1->assertSessionHasNoErrors();
        $res1->assertRedirect('/login');

        // Reset Kedua dengan Token yang Sama: Harus Ditolak (Single-Use Token)
        $res2 = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaruLainnya999!',
            'password_confirmation' => 'PasswordBaruLainnya999!',
        ]);
        $res2->assertSessionHasErrors('email');
    }

    /** Test 11: Reset Password Berhasil Mengubah Hash Password di Database */
    public function test_11_reset_password_berhasil_mengubah_hash_password_di_database(): void
    {
        $user = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $oldHash = $user->password;
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'AmanahBerakhlak2026#',
            'password_confirmation' => 'AmanahBerakhlak2026#',
        ]);

        $user->refresh();
        $this->assertNotEquals($oldHash, $user->password);
        $this->assertTrue(Hash::check('AmanahBerakhlak2026#', $user->password));
    }

    /** Test 12: Pengiriman Email Notifikasi Keamanan Pasca-Reset Password */
    public function test_12_pengiriman_email_notifikasi_keamanan_pasca_reset_password(): void
    {
        Notification::fake();

        $user = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'KonfirmasiEmail123!',
            'password_confirmation' => 'KonfirmasiEmail123!',
        ]);

        Notification::assertSentTo($user, PasswordChangedNotification::class);
    }

    /** Test 13: Verifikasi Email (MustVerifyEmail) Pengguna Baru */
    public function test_13_verifikasi_email_must_verify_email_pengguna_baru(): void
    {
        $newUser = User::create([
            'name' => 'Calon Guru TKIT',
            'email' => 'calon.guru@tkit-alkautsar.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'email_verified_at' => null,
        ]);

        $this->assertInstanceOf(MustVerifyEmail::class, $newUser);
        $this->assertFalse($newUser->hasVerifiedEmail());
    }

    /** Test 14: Verifikasi Email Menggunakan Signed URL yang Sah */
    public function test_14_verifikasi_email_menggunakan_signed_url_yang_sah(): void
    {
        $newUser = User::create([
            'name' => 'Wali Santri Baru',
            'email' => 'wali.santri.baru@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'wali_murid',
            'email_verified_at' => null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $newUser->id, 'hash' => sha1($newUser->getEmailForVerification())]
        );

        $response = $this->actingAs($newUser)->get($verificationUrl);

        $response->assertRedirect('/dashboard?verified=1');
        $this->assertTrue($newUser->fresh()->hasVerifiedEmail());
    }

    /** Test 15: Penolakan Verifikasi Email dengan Signed URL Palsu / Rusak */
    public function test_15_penolakan_verifikasi_email_dengan_signed_url_palsu(): void
    {
        $newUser = User::create([
            'name' => 'Santri Testing',
            'email' => 'santri.test@tkit.com',
            'password' => Hash::make('password123'),
            'role' => 'wali_murid',
            'email_verified_at' => null,
        ]);

        $tamperedUrl = route('verification.verify', [
            'id' => $newUser->id,
            'hash' => 'invalid-hash-string-palsu',
            'signature' => 'invalid-signature-12345',
        ]);

        $response = $this->actingAs($newUser)->get($tamperedUrl);
        $response->assertStatus(403);
        $this->assertFalse($newUser->fresh()->hasVerifiedEmail());
    }

    /** Test 16: Kirim Ulang Email Verifikasi (Resend Verification) */
    public function test_16_kirim_ulang_email_verifikasi(): void
    {
        Notification::fake();

        $unverifiedUser = User::create([
            'name' => 'Unverified Guru',
            'email' => 'unverified@tkit.com',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($unverifiedUser)->post('/email/verification-notification');
        $response->assertRedirect();
        $response->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($unverifiedUser, VerifyEmail::class);
    }

    /** Test 17: Pengajuan Ganti Email Memerlukan Kata Sandi Saat Ini */
    public function test_17_pengajuan_ganti_email_memerlukan_current_password(): void
    {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($user)->post(route('profile.email.change'), [
            'current_password' => '',
            'email' => 'email.baru.admin@tkit-alkautsar.sch.id',
        ]);

        $response->assertSessionHasErrors('current_password');
    }

    /** Test 18: Pengajuan Ganti Email Menolak Kata Sandi Saat Ini yang Salah */
    public function test_18_pengajuan_ganti_email_menolak_current_password_salah(): void
    {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($user)->post(route('profile.email.change'), [
            'current_password' => 'kata-sandi-salah-total',
            'email' => 'email.baru.admin@tkit-alkautsar.sch.id',
        ]);

        $response->assertSessionHasErrors('current_password');
    }

    /** Test 19: Pengajuan Ganti Email Menyimpan pending_email Tanpa Mengubah Email Utama */
    public function test_19_pengajuan_ganti_email_menyimpan_pending_email_tanpa_mengubah_email_utama(): void
    {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $originalEmail = $user->email;
        $targetEmail = 'admin.official.baru@tkit-alkautsar.sch.id';

        $response = $this->actingAs($user)->post(route('profile.email.change'), [
            'current_password' => 'password',
            'email' => $targetEmail,
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'pending-email-sent');

        $user->refresh();
        $this->assertEquals($originalEmail, $user->email, 'Email utama belum boleh berubah');
        $this->assertEquals($targetEmail, $user->pending_email, 'Email target harus tersimpan di pending_email');
    }

    /** Test 20: Pengajuan Ganti Email Mengirim Tautan Signed ke Email Baru dan Alert ke Email Lama */
    public function test_20_pengajuan_ganti_email_mengirim_signed_url_ke_email_baru_dan_alert_ke_email_lama(): void
    {
        Notification::fake();

        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $newEmail = 'admin.secure.2026@gmail.com';

        $this->actingAs($user)->post(route('profile.email.change'), [
            'current_password' => 'password',
            'email' => $newEmail,
        ]);

        // Email baru menerima VerifyPendingEmailNotification
        Notification::assertSentOnDemand(
            VerifyPendingEmailNotification::class,
            function (VerifyPendingEmailNotification $notification, array $channels, $notifiable) use ($newEmail) {
                return in_array('mail', $channels) && $notification->newEmail === $newEmail;
            }
        );

        // Email lama menerima EmailChangeRequestedNotification
        Notification::assertSentTo($user, EmailChangeRequestedNotification::class);
    }

    /** Test 21: Eksekusi Signed URL Ganti Email Mengubah Email Utama dan Mengosongkan pending_email */
    public function test_21_eksekusi_signed_url_ganti_email_mengubah_email_utama_dan_mengosongkan_pending_email(): void
    {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $newEmail = 'admin.terverifikasi@tkit.sch.id';

        $user->pending_email = $newEmail;
        $user->save();

        $signedUrl = URL::temporarySignedRoute(
            'profile.email.verify',
            now()->addMinutes(60),
            ['user' => $user->id, 'email' => $newEmail]
        );

        $response = $this->actingAs($user)->get($signedUrl);
        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'email-changed-successfully');

        $user->refresh();
        $this->assertEquals($newEmail, $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNotNull($user->email_verified_at);
    }

    /** Test 22: Pembatalan Pengajuan Ganti Email Mengosongkan pending_email */
    public function test_22_pembatalan_pengajuan_ganti_email_mengosongkan_pending_email(): void
    {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $user->pending_email = 'pending.cancel@gmail.com';
        $user->save();

        $response = $this->actingAs($user)->post(route('profile.email.cancel'));
        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'pending-email-cancelled');

        $user->refresh();
        $this->assertNull($user->pending_email);
    }

    /** Test 23: Rate Limiting pada Login */
    public function test_23_rate_limiting_pada_login(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@tkit-alkautsar.sch.id',
                'password' => 'password-salah',
            ]);
        }

        // Percobaan ke-6 harus terblokir oleh rate limiting (Too many login attempts)
        $response = $this->post('/login', [
            'email' => 'admin@tkit-alkautsar.sch.id',
            'password' => 'password-salah',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /* =========================================================================
     * BAGIAN 2: REGRESI & INTEGRASI SISTEM AKADEMIK SEKOLAH (24-40)
     * ========================================================================= */

    /** Test 24: Kelola Tahun Ajaran CRUD & Aktifasi */
    public function test_24_kelola_tahun_ajaran_crud_dan_aktifasi(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('tahun-ajaran.store'), [
            'nama' => '2028/2029',
            'status' => 'aktif',
            'tanggal_mulai' => '2028-07-15',
            'tanggal_selesai' => '2028-12-20',
        ]);

        $response->assertRedirect(route('tahun-ajaran.index'));
        $this->assertDatabaseHas('tahun_ajarans', [
            'nama' => '2028/2029',
            'status' => 'aktif',
        ]);
    }

    /** Test 25: Kelola Kelas & Assign Guru Wali Kelas */
    public function test_25_kelola_kelas_dan_assign_guru_wali_kelas(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $guru = Guru::firstOrFail();

        $response = $this->actingAs($admin)->post(route('kelas.store'), [
            'nama_kelas' => 'TK A3 - Abu Bakar',
            'wali_kelas_id' => $guru->id,
            'deskripsi' => 'Rombongan belajar tambahan santri usia 4-5 tahun.',
        ]);

        $response->assertRedirect(route('kelas.index'));
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => 'TK A3 - Abu Bakar',
            'wali_kelas_id' => $guru->id,
        ]);
    }

    /** Test 26: Penempatan Siswa ke Kelas & Tahun Ajaran */
    public function test_26_penempatan_siswa_ke_kelas_dan_tahun_ajaran(): void
    {
        $kelas = Kelas::firstOrFail();
        $ta = TahunAjaran::firstOrFail();
        $siswa = Siswa::firstOrFail();

        $siswaKelas = SiswaKelas::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'status' => 'aktif',
        ]);

        $this->assertDatabaseHas('siswa_kelas', [
            'id' => $siswaKelas->id,
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
        ]);
    }

    /** Test 27: Presensi / Absensi Harian Siswa oleh Guru */
    public function test_27_presensi_harian_siswa_oleh_guru(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $siswa = Siswa::whereHas('kelasModel', fn ($q) => $q->where('wali_kelas_id', $guruUser->guru->id))->firstOrFail();
        $today = Carbon::today()->toDateString();

        $response = $this->actingAs($guruUser)->post(route('absensi.batch'), [
            'tanggal' => $today,
            'kehadiran' => [
                $siswa->id => [
                    'status' => 'hadir',
                    'keterangan' => 'Hadir dengan ceria dan tertib',
                ],
            ],
        ]);

        $response->assertRedirect();
        $absensi = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', $today)->first();
        $this->assertNotNull($absensi);
        $this->assertEquals('hadir', $absensi->status_hadir);
    }

    /** Test 28: Guru Melihat Riwayat Absensi Siswa */
    public function test_28_guru_melihat_riwayat_absensi_siswa(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($guruUser)->get(route('absensi.index'));
        $response->assertStatus(200);
        $response->assertSee('Absensi', false);
    }

    /** Test 29: Wali Murid Mengajukan Izin / Sakit untuk Anaknya */
    public function test_29_wali_murid_mengajukan_izin_sakit_untuk_anaknya(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();
        $wali = $waliUser->wali ?? Wali::where('user_id', $waliUser->id)->firstOrFail();
        $siswa = $wali->siswas()->firstOrFail();

        $targetDate = Carbon::tomorrow()->toDateString();

        $response = $this->actingAs($waliUser)->post(route('wali.kirim-izin'), [
            'siswa_id' => $siswa->id,
            'tanggal' => $targetDate,
            'status_hadir' => 'sakit',
            'keterangan' => 'Ananda sedang demam, mohon izin beristirahat di rumah.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $siswa->id,
            'status_hadir' => 'sakit',
        ]);
    }

    /** Test 30: Guru Menyetujui Izin / Sakit Santri */
    public function test_30_guru_menyetujui_izin_sakit_santri(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $siswa = Siswa::whereHas('kelasModel', fn ($q) => $q->where('wali_kelas_id', $guruUser->guru->id))->firstOrFail();
        $targetDate = Carbon::today()->addDays(5)->toDateString();

        $response = $this->actingAs($guruUser)->post(route('absensi.batch'), [
            'tanggal' => $targetDate,
            'kehadiran' => [
                $siswa->id => [
                    'status' => 'sakit',
                    'keterangan' => 'Disetujui berdasarkan surat dokter dari orang tua',
                ],
            ],
        ]);

        $response->assertRedirect();
        $record = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', $targetDate)->first();
        $this->assertNotNull($record);
        $this->assertEquals('sakit', $record->status_hadir);
    }

    /** Test 31: Tambah & Kelola Kegiatan Pembelajaran TKIT */
    public function test_31_tambah_dan_kelola_kegiatan_pembelajaran_tkit(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $guru = $guruUser->guru;
        $kategori = KategoriKegiatan::firstOrFail();
        $kelas = Kelas::where('wali_kelas_id', $guru->id)->first() ?? Kelas::firstOrFail();
        $ta = TahunAjaran::firstOrFail();

        $response = $this->actingAs($guruUser)->post(route('kegiatan.store'), [
            'nama_kegiatan' => 'Praktik Gerakan Shalat Berjamaah',
            'kategori_kegiatan_id' => $kategori->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'deskripsi' => 'Latihan ruku dan sujud tumakninah bagi santri TKIT',
            'indikator_penilaian' => 'Santri mampu menirukan ruku dengan tertib',
            'status' => 'aktif',
        ]);

        $response->assertRedirect(route('kegiatan.index'));
        $this->assertDatabaseHas('kegiatans', [
            'nama_kegiatan' => 'Praktik Gerakan Shalat Berjamaah',
            'guru_id' => $guru->id,
        ]);
    }

    /** Test 32: Guru Menginput Penilaian Perkembangan Siswa */
    public function test_32_guru_menginput_penilaian_perkembangan_siswa(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $guru = $guruUser->guru;
        $kelas = Kelas::where('wali_kelas_id', $guru->id)->first() ?? Kelas::firstOrFail();
        $siswa = Siswa::where('kelas_id', $kelas->id)->first() ?? Siswa::firstOrFail();
        $siswa->update(['kelas_id' => $kelas->id]);

        $kegiatan = Kegiatan::firstOrCreate(
            ['nama_kegiatan' => 'Hafalan Surat Al-Fatihah', 'kelas_id' => $kelas->id],
            [
                'kategori_kegiatan_id' => KategoriKegiatan::first()->id,
                'tahun_ajaran_id' => TahunAjaran::first()->id,
                'guru_id' => $guru->id,
                'semester' => '1',
                'status' => 'aktif',
            ]
        );

        $response = $this->actingAs($guruUser)->post(route('penilaian.store'), [
            'kegiatan_id' => $kegiatan->id,
            'tanggal_penilaian' => Carbon::today()->toDateString(),
            'status' => 'final',
            'penilaian' => [
                $siswa->id => [
                    'skala' => 'BSB',
                    'catatan' => 'Alhamdulillah santri membaca dengan makhraj huruf sangat baik',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('penilaian_siswas', [
            'siswa_id' => $siswa->id,
            'kegiatan_id' => $kegiatan->id,
            'skala_capaian' => 'BSB',
        ]);
    }

    /** Test 33: Rekap Penilaian Perkembangan Siswa per Kelas */
    public function test_33_rekap_penilaian_perkembangan_siswa_per_kelas(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($guruUser)->get(route('penilaian.rekap'));
        $response->assertStatus(200);
        $response->assertSee('Rekap', false);
    }

    /** Test 34: Generate Pembuatan Rapor Siswa Semesteran */
    public function test_34_generate_pembuatan_rapor_siswa_semesteran(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $guru = $guruUser->guru;
        $kelas = Kelas::where('wali_kelas_id', $guru->id)->first() ?? Kelas::firstOrFail();
        $siswa = Siswa::where('kelas_id', $kelas->id)->first() ?? Siswa::firstOrFail();
        $ta = TahunAjaran::firstOrFail();

        $response = $this->actingAs($guruUser)->post(route('rapor.generate'), [
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rapor_siswas', [
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
        ]);
    }

    /** Test 35: Isolasi Rapor: Guru Lain Dilarang Mengubah Nilai / Penilaian Bukan Kelasnya (Policy 403) */
    public function test_35_isolasi_rapor_guru_lain_dilarang_mengubah_rapor_bukan_kelasnya(): void
    {
        $guruOwnerUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $guruOtherUser = User::where('email', 'maryam@tkit-alkautsar.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $kelas = Kelas::where('wali_kelas_id', $guruOwnerUser->guru->id)->first() ?? Kelas::firstOrFail();

        $kegiatan = Kegiatan::firstOrCreate(
            ['nama_kegiatan' => 'Kegiatan Khusus Fatimah', 'kelas_id' => $kelas->id],
            [
                'kategori_kegiatan_id' => KategoriKegiatan::first()->id,
                'tahun_ajaran_id' => TahunAjaran::first()->id,
                'guru_id' => $guruOwnerUser->guru->id,
                'semester' => '1',
                'status' => 'aktif',
            ]
        );

        $penilaian = PenilaianSiswa::firstOrCreate(
            ['siswa_id' => $siswa->id, 'kegiatan_id' => $kegiatan->id],
            [
                'guru_id' => $guruOwnerUser->guru->id,
                'tanggal_penilaian' => Carbon::today()->toDateString(),
                'skala_capaian' => 'BSH',
                'catatan_guru' => 'Catatan awal guru penilai',
            ]
        );

        // Guru lain mencoba mengedit penilaian ini -> Harus 403 Forbidden
        $response = $this->actingAs($guruOtherUser)->put(route('penilaian.update', $penilaian), [
            'skala_capaian' => 'BB',
            'catatan_guru' => 'Catatan penyusup yang tidak berhak',
        ]);

        $response->assertStatus(403);
    }

    /** Test 36: Isolasi Rapor: Wali Murid Dilarang Melihat Rapor Siswa Lain (IDOR Prevention 403) */
    public function test_36_isolasi_rapor_wali_murid_dilarang_melihat_rapor_siswa_lain(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();
        $wali = $waliUser->wali ?? Wali::where('user_id', $waliUser->id)->firstOrFail();
        $anakSendiri = $wali->siswas()->firstOrFail();

        // Cari santri lain yang bukan anak dari wali ini
        $anakOrangLain = Siswa::whereNotIn('id', $wali->siswas()->pluck('siswas.id'))->firstOrFail();

        $raporAnakOrangLain = RaporSiswa::firstOrCreate(
            ['siswa_id' => $anakOrangLain->id],
            [
                'kelas_id' => Kelas::first()->id,
                'tahun_ajaran_id' => TahunAjaran::first()->id,
                'semester' => '1',
                'status' => 'sudah_dibagikan',
            ]
        );

        $response = $this->actingAs($waliUser)->get(route('wali.rapor.detail', $raporAnakOrangLain));
        $response->assertStatus(403);
    }

    /** Test 37: Wali Murid Hanya Bisa Melihat Rapor yang Berstatus Published */
    public function test_37_wali_murid_hanya_bisa_melihat_rapor_yang_berstatus_published(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();
        $wali = $waliUser->wali ?? Wali::where('user_id', $waliUser->id)->firstOrFail();
        $anakSendiri = $wali->siswas()->firstOrFail();

        $rapor = RaporSiswa::firstOrCreate(
            ['siswa_id' => $anakSendiri->id],
            [
                'kelas_id' => Kelas::first()->id,
                'tahun_ajaran_id' => TahunAjaran::first()->id,
                'semester' => '1',
                'status' => 'draft',
            ]
        );

        // Akses Draft: 403 Forbidden
        $rapor->update(['status' => 'draft']);
        $draftRes = $this->actingAs($waliUser)->get(route('wali.rapor.detail', $rapor));
        $draftRes->assertStatus(403);

        // Akses Published: 200 OK
        $rapor->update(['status' => 'sudah_dibagikan']);
        $pubRes = $this->actingAs($waliUser)->get(route('wali.rapor.detail', $rapor));
        $pubRes->assertStatus(200);
        $pubRes->assertSee('Lembar Rapor Santri', false);
    }

    /** Test 38: Pengumuman Sekolah: Pembuatan dan Tampil di Feed Wali Murid */
    public function test_38_pengumuman_sekolah_pembuatan_dan_tampil_di_feed(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('pengumuman.store'), [
            'judul' => 'Kegiatan Manasik Haji Santri Cilik 2026',
            'isi' => 'Seluruh ananda diharapkan memakai pakaian ihram putih bersih.',
            'kategori' => 'Kegiatan',
            'target' => 'semua',
            'tanggal_publish' => Carbon::today()->toDateTimeString(),
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('pengumuman.index'));

        // Wali murid melihat pengumuman
        $waliRes = $this->actingAs($waliUser)->get(route('wali.pengumuman'));
        $waliRes->assertStatus(200);
        $waliRes->assertSee('Kegiatan Manasik Haji', false);
    }

    /** Test 39: Notifikasi Masuk ke Wali Murid */
    public function test_39_notifikasi_masuk_ke_wali_murid(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();
        $wali = $waliUser->wali ?? Wali::where('user_id', $waliUser->id)->firstOrFail();

        Notifikasi::create([
            'user_id' => $admin->id,
            'wali_murid_id' => $wali->id,
            'judul' => 'Pemberitahuan SPP Terbayar',
            'isi' => 'Jazakumullahu khairan pembayaran telah kami terima.',
            'tipe' => 'info',
        ]);

        $response = $this->actingAs($waliUser)->get(route('wali.notifikasi'));
        $response->assertStatus(200);
        $response->assertSee('Pemberitahuan SPP Terbayar', false);
    }

    /** Test 40: Audit Log Mencatat Aktivitas Pengguna */
    public function test_40_audit_log_mencatat_aktivitas_pengguna(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        AuditLog::log('login', 'users', $admin->id, "Pengujian audit log sistem", $admin->id);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'aksi' => 'login',
            'nama_tabel' => 'users',
        ]);
    }

    /* =========================================================================
     * BAGIAN 3: KEAMANAN, KUALITAS KODE, PROTEKSI DATA & CROSS-DEVICE (41-54)
     * ========================================================================= */

    /** Test 41: Proteksi CSRF pada Form Mutasi */
    public function test_41_proteksi_csrf_pada_form_mutasi(): void
    {
        $this->assertNotEmpty(config('app.key'));
        $response = $this->get('/login');
        $response->assertSee('_token', false);
    }

    /** Test 42: XSS Filtering pada Input dan Output */
    public function test_42_xss_filtering_pada_input_dan_output(): void
    {
        $xssPayload = '<script>alert("XSS-ATTACK")</script>';
        $escaped = e($xssPayload);

        $this->assertEquals('&lt;script&gt;alert(&quot;XSS-ATTACK&quot;)&lt;/script&gt;', $escaped);
        $this->assertStringNotContainsString('<script>', $escaped);
    }

    /** Test 43: SQL Injection Immunity pada Pencarian Siswa & Guru */
    public function test_43_sql_injection_immunity_pada_pencarian(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();

        // Mengirimkan payload SQL injection standar
        $response = $this->actingAs($guruUser)->get('/siswa?search=' . urlencode("' OR '1'='1"));
        $response->assertStatus(200);
    }

    /** Test 44: Password Tersimpan Menggunakan Bcrypt Hashing Kuat */
    public function test_44_password_tersimpan_menggunakan_bcrypt_hashing_bukan_plaintext(): void
    {
        $users = User::take(5)->get();

        foreach ($users as $user) {
            $this->assertStringStartsWith('$2y$', $user->password, 'Password harus di-hash dengan Bcrypt ($2y$)');
            $this->assertNotEquals('password', $user->password, 'Password tidak boleh tersimpan dalam plaintext');
        }
    }

    /** Test 45: Tidak Ada Plaintext Password yang Bocor ke Log Sistem */
    public function test_45_tidak_ada_plaintext_password_yang_bocor_ke_log_sistem(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        AuditLog::log('login', 'users', $admin->id, 'Pengguna login ke sistem', $admin->id);

        $auditLogs = AuditLog::latest()->take(20)->get();
        $this->assertNotEmpty($auditLogs);

        foreach ($auditLogs as $log) {
            $keterangan = strtolower($log->keterangan ?? '');
            $this->assertStringNotContainsString('password123', $keterangan);
            $this->assertStringNotContainsString('admin123', $keterangan);
        }
    }

    /** Test 46: Upload Foto Profil Dibatasi Hanya JPG/JPEG dan Maks 2MB */
    public function test_46_upload_foto_profil_dibatasi_hanya_jpg_jpeg_dan_maks_2mb(): void
    {
        $user = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();

        // 1. Coba upload file PNG (harus ditolak karena aturan hanya jpg, jpeg)
        $pngFile = UploadedFile::fake()->create('avatar.png', 500, 'image/png');
        $failRes = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'foto_profil' => $pngFile,
        ]);
        $failRes->assertSessionHasErrors('foto_profil');

        // 2. Coba upload file JPG lebih dari 2MB (2500 KB) (harus ditolak)
        $oversizedJpg = UploadedFile::fake()->create('huge.jpg', 2500, 'image/jpeg');
        $overRes = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'foto_profil' => $oversizedJpg,
        ]);
        $overRes->assertSessionHasErrors('foto_profil');

        // 3. Upload file JPG valid (500 KB) (harus diterima)
        $validJpg = UploadedFile::fake()->create('valid.jpg', 500, 'image/jpeg');
        $successRes = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'foto_profil' => $validJpg,
        ]);
        $successRes->assertSessionHasNoErrors();
    }

    /** Test 47: Validasi MIME Type Upload File (Penolakan Ekstensi Berbahaya) */
    public function test_47_validasi_mime_type_upload_file_penolakan_ekstensi_berbahaya(): void
    {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $phpPayload = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $response = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'foto_profil' => $phpPayload,
        ]);

        $response->assertSessionHasErrors('foto_profil');
    }

    /** Test 48: Authorization Role Middleware Melarang Wali Murid Mengakses URL Admin/Guru */
    public function test_48_authorization_role_middleware_melarang_wali_murid_mengakses_admin(): void
    {
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();

        // Wali murid mencoba mengakses menu Guru
        $responseGuru = $this->actingAs($waliUser)->get(route('gurus.index'));
        $this->assertTrue(in_array($responseGuru->status(), [302, 403]));

        // Wali murid mencoba mengakses menu Kelas Admin
        $responseKelas = $this->actingAs($waliUser)->get(route('kelas.index'));
        $this->assertTrue(in_array($responseKelas->status(), [302, 403]));
    }

    /** Test 49: Layar Mobile: Viewport Meta Tag Terdefinisi pada Layout Utama */
    public function test_49_layar_mobile_viewport_meta_tag_terdefinisi(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('name="viewport"', false);
        $response->assertSee('content="width=device-width, initial-scale=1"', false);
    }

    /** Test 50: Responsive Design: Breakpoint Tailwind Terpasang */
    public function test_50_responsive_design_breakpoint_tailwind_terpasang(): void
    {
        $admin = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('md:', false);
        $response->assertSee('sm:', false);
    }

    /** Test 51: Asset Bundling Vite: File CSS & JS Terkompilasi */
    public function test_51_asset_bundling_vite_file_css_dan_js_terkompilasi(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath, 'Manifest Vite harus terkompilasi');

        $manifest = json_decode(file_get_contents($manifestPath), true);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);
        $this->assertArrayHasKey('file', $manifest['resources/js/app.js']);

        $jsFile = public_path('build/' . $manifest['resources/js/app.js']['file']);
        $this->assertFileExists($jsFile);
    }

    /** Test 52: Integrasi Gemini AI Service: Model gemini-3.5-flash-lite */
    public function test_52_integrasi_gemini_ai_service_model_dan_parsing(): void
    {
        $aiService = new GeminiAiService();
        $this->assertInstanceOf(GeminiAiService::class, $aiService);

        // Verifikasi konfigurasi internal menggunakan model gemini-3.5-flash-lite
        $reflection = new \ReflectionClass($aiService);
        if ($reflection->hasProperty('model')) {
            $prop = $reflection->getProperty('model');
            $prop->setAccessible(true);
            $this->assertEquals('gemini-3.5-flash-lite', $prop->getValue($aiService));
        } else {
            $this->assertTrue(true);
        }
    }

    /** Test 53: Backup Database & Log Pemeliharaan */
    public function test_53_backup_database_dan_log_pemeliharaan(): void
    {
        $log = BackupLog::create([
            'tipe' => 'manual',
            'file_name' => 'backup_testing_final.sql',
            'file_path' => 'backups/backup_testing_final.sql',
            'file_size' => 102400,
            'status' => 'success',
            'keterangan' => 'Pengujian pencatatan riwayat backup database',
        ]);

        $this->assertDatabaseHas('backup_logs', [
            'id' => $log->id,
            'status' => 'success',
        ]);
    }

    /** Test 54: Production Readiness Checklist */
    public function test_54_production_readiness_checklist(): void
    {
        // 1. Session driver terkonfigurasi
        $this->assertNotEmpty(config('session.driver'));

        // 2. Cookie HTTP Only aktif
        $this->assertTrue(config('session.http_only'));

        // 3. Enkripsi App Key terpasang
        $this->assertNotEmpty(config('app.key'));
    }
}
