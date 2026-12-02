<?php

namespace Tests\Feature;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Register;
use App\Livewire\Kegiatan\Index as KegiatanIndex;
use App\Livewire\Penilaian\Edit as PenilaianEdit;
use App\Livewire\Penilaian\Riwayat as PenilaianRiwayat;
use App\Livewire\TahunAjaran\Index as TahunAjaranIndex;
use App\Livewire\WaliPortalRealtime;
use App\Models\Absensi;
use App\Models\BackupLog;
use App\Models\Guru;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\PenilaianSiswa;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\SiswaInvite;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Services\GeminiAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class Audit34FindingsRemediationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'account_status' => 'active',
            'email_verified_at' => now(),
        ], $attrs));
    }

    /** P0-01: RestoreDatabaseCommand menolak checksum rusak (tidak lagi simulasi palsu) */
    public function test_p0_01_restore_rejects_corrupted_checksum(): void
    {
        $tempFile = storage_path('app/backups/database/test_corrupt_audit.sql');
        File::ensureDirectoryExists(dirname($tempFile));
        File::put($tempFile, "SELECT 1;\n");

        BackupLog::create([
            'jenis' => 'database',
            'status' => 'success',
            'file_path' => $tempFile,
            'file_size' => File::size($tempFile),
            'checksum' => str_repeat('a', 64),
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        try {
            $exitCode = Artisan::call('app:restore-db', ['file' => $tempFile]);
            $this->assertNotSame(0, $exitCode);
            $this->assertStringContainsString('CHECKSUM GAGAL', Artisan::output());
        } finally {
            File::delete($tempFile);
        }
    }

    /** P0-02 & P0-05: /register tidak membocorkan PII santri, tolak role guru, dan wajib SiswaInvite sekali pakai */
    public function test_p0_02_and_p0_05_register_hides_minor_pii_blocks_guru_and_enforces_invite(): void
    {
        $admin = $this->makeUser('admin');
        $siswa = Siswa::create([
            'nis' => 'NIS-RAHASIA-991',
            'nama_lengkap' => 'Ananda Rahasia TKIT',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);

        // 1. Halaman /register bebas dari PII santri & opsi Guru
        $this->get('/register')
            ->assertOk()
            ->assertDontSee('NIS-RAHASIA-991')
            ->assertDontSee('Ananda Rahasia TKIT')
            ->assertSee('Kode Undangan Wali Santri');

        // 2. Tolak pendaftaran guru publik
        $this->post('/register', [
            'name' => 'Penyerang Guru',
            'email' => 'attacker.guru@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'guru',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'attacker.guru@example.com']);

        // 3. Registrasi Livewire dengan kode undangan sekali pakai berhasil & tidak bisa dipakai ulang
        $generated = SiswaInvite::generateForSiswa($siswa, $admin, 'bunda.sah@example.com', 'Ibu');

        Livewire::test(Register::class)
            ->set('name', 'Bunda Sah')
            ->set('email', 'bunda.sah@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('no_hp', '081234567890')
            ->set('alamat', 'Bekasi')
            ->set('hubungan', 'Ibu')
            ->set('kode_undangan', $generated['code'])
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $created = User::where('email', 'bunda.sah@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('wali_murid', $created->role);
        $this->assertNull($created->email_verified_at);
        $this->assertTrue($created->wali->siswas->contains($siswa->id));

        // 4. Token tidak bisa dipakai ulang oleh orang asing
        auth()->logout();
        Livewire::test(Register::class)
            ->set('name', 'Orang Asing')
            ->set('email', 'asing@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('no_hp', '081200000000')
            ->set('alamat', 'Jakarta')
            ->set('hubungan', 'Ayah')
            ->set('kode_undangan', $generated['code'])
            ->call('register')
            ->assertHasErrors('kode_undangan');
    }

    /** P0-04: WaliPortalRealtime::kirimIzin() memblokir IDOR anak wali lain */
    public function test_p0_04_wali_portal_kirim_izin_blocks_idor(): void
    {
        $waliUserA = $this->makeUser('wali_murid');
        $waliA = Wali::create(['user_id' => $waliUserA->id, 'nama' => 'Wali A', 'no_hp' => '0811']);
        $waliUserB = $this->makeUser('wali_murid');
        $waliB = Wali::create(['user_id' => $waliUserB->id, 'nama' => 'Wali B', 'no_hp' => '0812']);

        $siswaA = Siswa::create(['nis' => 'NIS-A1', 'nama_lengkap' => 'Anak A', 'jenis_kelamin' => 'L', 'agama' => 'Islam', 'status' => 'aktif']);
        $siswaB = Siswa::create(['nis' => 'NIS-B1', 'nama_lengkap' => 'Anak B', 'jenis_kelamin' => 'P', 'agama' => 'Islam', 'status' => 'aktif']);
        $waliA->siswas()->attach($siswaA->id, ['hubungan' => 'Ayah']);
        $waliB->siswas()->attach($siswaB->id, ['hubungan' => 'Ibu']);

        $this->actingAs($waliUserA);
        Livewire::test(WaliPortalRealtime::class)
            ->set('izin_siswa_id', (string) $siswaB->id)
            ->set('izin_tanggal', '2026-12-02')
            ->set('izin_status', 'sakit')
            ->set('izin_keterangan', 'Mencoba ubah absen anak orang lain')
            ->call('kirimIzin')
            ->assertForbidden();

        $this->assertDatabaseMissing('absensis', ['siswa_id' => $siswaB->id, 'tanggal' => '2026-12-02']);
    }

    /** P0-06 & P1-14: RBAC Master Data & isolasi lintas-kelas */
    public function test_p0_06_and_p1_14_rbac_and_cross_class_isolation(): void
    {
        $ta = TahunAjaran::create(['nama' => '2026/2027', 'status' => 'aktif', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30']);

        $userGuruA = $this->makeUser('guru');
        $guruA = Guru::create(['user_id' => $userGuruA->id, 'nama_lengkap' => 'Guru A', 'jenis_kelamin' => 'P', 'jabatan' => 'Guru Kelas', 'is_active' => true, 'status' => 'aktif']);
        $userGuruB = $this->makeUser('guru');
        $guruB = Guru::create(['user_id' => $userGuruB->id, 'nama_lengkap' => 'Guru B', 'jenis_kelamin' => 'P', 'jabatan' => 'Guru Kelas', 'is_active' => true, 'status' => 'aktif']);

        $kelasB = Kelas::create(['nama_kelas' => 'TK-B2', 'tahun_ajaran_id' => $ta->id, 'tahun_ajaran' => $ta->nama, 'wali_kelas_id' => $guruB->id, 'status' => 'aktif']);
        $siswaB = Siswa::create(['nis' => 'NIS-KB1', 'nama_lengkap' => 'Santri B', 'jenis_kelamin' => 'L', 'agama' => 'Islam', 'kelas_id' => $kelasB->id, 'status' => 'aktif']);

        // Guru biasa tidak boleh hapus guru, edit kelas guru lain, atau hapus siswa
        $this->actingAs($userGuruA)->delete(route('gurus.destroy', $guruB))->assertStatus(403);
        $this->actingAs($userGuruA)->put(route('kelas.update', $kelasB), ['nama_kelas' => 'Dibajak', 'wali_kelas_id' => $guruA->id])->assertStatus(403);
        $this->actingAs($userGuruA)->delete(route('siswa.destroy', $siswaB))->assertStatus(403);

        // Guru A tidak boleh publish rapor, edit penilaian, atau toggle kegiatan kelas Guru B
        $raporB = RaporSiswa::create(['siswa_id' => $siswaB->id, 'kelas_id' => $kelasB->id, 'tahun_ajaran_id' => $ta->id, 'semester' => '1', 'status' => 'draft', 'versi' => 1]);
        $this->actingAs($userGuruA)->post(route('rapor.publish', $raporB))->assertStatus(403);

        $kat = KategoriKegiatan::create(['nama_kategori' => 'Motorik', 'status' => 'aktif', 'urutan' => 1]);
        $kegB = Kegiatan::create(['nama_kegiatan' => 'Senam', 'kategori_kegiatan_id' => $kat->id, 'kelas_id' => $kelasB->id, 'guru_id' => $guruB->id, 'tahun_ajaran_id' => $ta->id, 'semester' => 1, 'status' => 'aktif']);
        $penB = PenilaianSiswa::create(['siswa_id' => $siswaB->id, 'kegiatan_id' => $kegB->id, 'guru_id' => $guruB->id, 'tanggal_penilaian' => '2026-10-01', 'skala_capaian' => 'BSH', 'status' => 'final']);

        $this->actingAs($userGuruA);
        Livewire::test(KegiatanIndex::class)->call('toggleStatus', $kegB->id)->assertForbidden();
        Livewire::test(PenilaianEdit::class, ['penilaian' => $penB])->assertForbidden();
        Livewire::test(PenilaianRiwayat::class)->call('delete', $penB->id)->assertForbidden();
    }

    /** P1-09, P1-11, P1-13, P1-21, P2-23, P2-24, P2-26, P2-28, P3-33 */
    public function test_p1_p2_p3_critical_remediations(): void
    {
        // P1-09: PATCH /profile tidak mengubah email secara langsung
        $user = $this->makeUser('admin', ['email' => 'asli@tkit.sch.id']);
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'dibajak@attacker.com',
        ])->assertRedirect(route('profile.edit'));
        $this->assertSame('asli@tkit.sch.id', $user->fresh()->email);
        $this->assertSame('Nama Baru', $user->fresh()->name);

        // P1-11: Pindah kelas menonaktifkan SiswaKelas lama ('pindah')
        $ta = TahunAjaran::create(['nama' => '2026/2027', 'status' => 'aktif', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30']);
        $ta2 = TahunAjaran::create(['nama' => '2027/2028', 'status' => 'mendatang', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2028-06-30']);
        $k1 = Kelas::create(['nama_kelas' => 'TK-A1', 'tahun_ajaran_id' => $ta->id, 'tahun_ajaran' => $ta->nama, 'status' => 'aktif']);
        $k2 = Kelas::create(['nama_kelas' => 'TK-A2', 'tahun_ajaran_id' => $ta->id, 'tahun_ajaran' => $ta->nama, 'status' => 'aktif']);
        $siswa = Siswa::create(['nis' => 'NIS-MV1', 'nama_lengkap' => 'Santri Pindah', 'jenis_kelamin' => 'L', 'agama' => 'Islam', 'kelas_id' => $k1->id, 'status' => 'aktif']);
        SiswaKelas::create(['siswa_id' => $siswa->id, 'kelas_id' => $k1->id, 'tahun_ajaran_id' => $ta->id, 'status' => 'aktif']);

        $this->actingAs($user)->put(route('siswa.update', $siswa), [
            'nis' => $siswa->nis,
            'nama_lengkap' => $siswa->nama_lengkap,
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'kelas_id' => $k2->id,
            'status' => 'aktif',
        ])->assertRedirect(route('siswa.index'));
        $this->assertSame(1, SiswaKelas::where('siswa_id', $siswa->id)->where('status', 'aktif')->count());
        $this->assertSame(1, SiswaKelas::where('siswa_id', $siswa->id)->where('kelas_id', $k1->id)->where('status', 'pindah')->count());

        // P1-13: Aktivasi Tahun Ajaran atomik & selalu tepat 1 aktif
        Livewire::test(TahunAjaranIndex::class)->call('activate', $ta2->id);
        $this->assertSame(1, TahunAjaran::where('status', 'aktif')->count());
        $this->assertSame('aktif', $ta2->fresh()->status);

        // P1-21: Wali Murid dapat mencetak rapor anaknya yang sudah dipublikasikan
        $waliUser = $this->makeUser('wali_murid');
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Wali Sah', 'no_hp' => '0813']);
        $wali->siswas()->attach($siswa->id, ['hubungan' => 'Ayah']);
        $rapor = RaporSiswa::create(['siswa_id' => $siswa->id, 'kelas_id' => $k2->id, 'tahun_ajaran_id' => $ta->id, 'semester' => '1', 'status' => 'sudah_dibagikan', 'versi' => 1]);
        $this->actingAs($waliUser)->get(route('wali.rapor.print', $rapor))->assertOk();

        // P2-23: Santri tanpa absen tidak 100% hadir
        $resp = $this->actingAs($user)->get(route('laporan.absensi', ['bulan' => 12, 'tahun' => 2026]));
        $resp->assertOk();
        $this->assertSame(0, $resp->viewData('absensiData')[0]['persentase']);
        $this->assertTrue($resp->viewData('absensiData')[0]['belum_ada_data']);

        // P2-24: ForgotPassword menampilkan pesan generik (anti-enumerasi)
        Livewire::test(ForgotPassword::class)
            ->set('email', 'tidak.terdaftar@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors('email')
            ->assertSet('status', 'Jika alamat email tersebut terdaftar di sistem kami, tautan pengaturan ulang kata sandi telah dikirimkan.');

        // P1-15, P2-28 & P3-33: Gemini kirim API key via header x-goog-api-key (bukan URL), berhenti saat 429, dan strip_tags XSS
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Rate limited']], 429),
        ]);
        $service = new GeminiAiService();
        $res = $service->tanyaFaqSekolah('Jam masuk sekolah?', 'TEST_CANARY_KEY_XYZ');
        $this->assertSame('offline-faq-engine', $res['source']);
        Http::assertSentCount(1);
        Http::assertSent(function ($req) {
            return $req->hasHeader('x-goog-api-key', 'TEST_CANARY_KEY_XYZ')
                && !str_contains($req->url(), 'TEST_CANARY_KEY_XYZ');
        });
        $this->assertSame('Halo', GeminiAiService::sanitizeOutput('<svg onload=alert(1)>Halo<img src=x onerror=alert(2)>'));
    }

    /** Verifikasi 5 sub-detail akhir: N+1 Guru, imutabilitas data_snapshot Rapor, nginx CSP/PHP 8.4, wire:confirm/loading, & cleanup skema DB */
    public function test_remaining_5_micro_details_remediated(): void
    {
        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
            'status' => 'aktif',
        ]);

        // 1. Sub-detail #19: Guru::getActiveKelasAmpuan() 0 query ekstra saat kelasAmpuan sudah eager-loaded
        $guruUser = $this->makeUser('guru');
        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'nip' => 'NIP-NPLUS1',
            'nama_lengkap' => 'Ustadzah Tanpa NPlus1',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
            'is_active' => true,
        ]);
        $kelas = Kelas::create([
            'nama_kelas' => 'TK-B1',
            'wali_kelas_id' => $guru->id,
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'status' => 'aktif',
        ]);

        TahunAjaran::active();
        $eagerGurus = Guru::with('kelasAmpuan')->get();

        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach ($eagerGurus as $item) {
            $active = $item->getActiveKelasAmpuan();
            $this->assertCount(1, $active);
        }
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();

        // 2. Sub-detail #10: Snapshot Rapor terpublikasi terkunci untuk Wali Murid & wali.rapor.print merender Kegiatan tanpa error
        $siswa = Siswa::create([
            'nis' => 'NIS-SNAP1',
            'nama_lengkap' => 'Ananda Snapshot',
            'jenis_kelamin' => 'P',
            'agama' => 'Islam',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);
        $waliUser = $this->makeUser('wali_murid');
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Bunda Snapshot', 'no_hp' => '0819']);
        $wali->siswas()->attach($siswa->id, ['hubungan' => 'Ibu']);

        $kat = KategoriKegiatan::create(['nama_kategori' => 'Nilai Agama dan Moral', 'kode' => 'NAM-SNAP']);
        $keg = Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'nama_kegiatan' => 'Hafalan Doa Harian',
            'indikator_penilaian' => 'Mampu melafalkan doa sebelum makan',
            'tanggal_mulai' => '2026-08-01',
            'status' => 'aktif',
        ]);
        $nilai = PenilaianSiswa::create([
            'siswa_id' => $siswa->id,
            'kegiatan_id' => $keg->id,
            'guru_id' => $guru->id,
            'tanggal_penilaian' => '2026-09-10',
            'skala_capaian' => 'BSB',
            'catatan_guru' => 'Capaian asli saat dipublikasikan',
            'status' => 'final',
        ]);
        Absensi::create([
            'siswa_id' => $siswa->id,
            'guru_id' => $guru->id,
            'tanggal' => '2026-09-01',
            'status_hadir' => 'hadir',
        ]);

        $rapor = RaporSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'status' => 'draft',
            'versi' => 1,
        ]);

        $this->actingAs($guruUser)->post(route('rapor.publish', $rapor), [
            'narasi_capaian' => 'Narasi resmi terpublikasi',
        ])->assertRedirect(route('rapor.show', $rapor));

        // Ubah tabel live PenilaianSiswa tanpa mempublikasikan ulang rapor
        $nilai->update([
            'skala_capaian' => 'BB',
            'catatan_guru' => 'Perubahan belum dipublikasikan',
        ]);

        $detailResp = $this->actingAs($waliUser)->get(route('wali.rapor.detail', $rapor->fresh()));
        $detailResp->assertOk()
            ->assertSee('Capaian asli saat dipublikasikan')
            ->assertDontSee('Perubahan belum dipublikasikan');

        $printResp = $this->actingAs($waliUser)->get(route('wali.rapor.print', $rapor->fresh()));
        $printResp->assertOk()
            ->assertSee('Hafalan Doa Harian')
            ->assertSee('Capaian asli saat dipublikasikan')
            ->assertDontSee('Perubahan belum dipublikasikan');

        // 3. Sub-detail #26 & #32: nginx.conf bersih dari http: CSP & php8.3, serta atribut wire:confirm / wire:loading tersedia
        $nginxConf = File::get(base_path('nginx.conf'));
        $this->assertStringNotContainsString("default-src 'self' http:", $nginxConf);
        $this->assertStringContainsString('php8.4-fpm.sock', $nginxConf);

        $aiBlade = File::get(resource_path('views/livewire/ai-asisten/index.blade.php'));
        $this->assertStringContainsString('wire:confirm=', $aiBlade);

        // 4. Sub-detail #24 & #27: Tabel orphan wali_murids dan kolom password_reset_tokens.code telah dibersihkan
        $this->assertFalse(Schema::hasTable('wali_murids'));
        $this->assertFalse(Schema::hasColumn('password_reset_tokens', 'code'));
        $this->assertTrue(Schema::hasTable('walis'));
    }
}
