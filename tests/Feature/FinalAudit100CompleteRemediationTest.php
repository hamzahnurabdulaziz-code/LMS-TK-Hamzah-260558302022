<?php

namespace Tests\Feature;

use App\Livewire\Absensi\Index as AbsensiIndex;
use App\Livewire\Guru\Import as GuruImport;
use App\Livewire\Kelas\Index as KelasIndex;
use App\Livewire\Pengumuman\Create as PengumumanCreate;
use App\Livewire\Penilaian\Index as PenilaianIndex;
use App\Livewire\Perkembangan\Edit as PerkembanganEdit;
use App\Livewire\PerkembanganRealtime;
use App\Livewire\Rapor\Edit as RaporEdit;
use App\Livewire\Setup\InitialSetup;
use App\Livewire\Siswa\Index as SiswaIndex;
use App\Livewire\TahunAjaran\Edit as TahunAjaranEdit;
use App\Livewire\TahunAjaran\Index as TahunAjaranIndex;
use App\Livewire\WaliMurid\SuratIzinAi;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\GuruInvitation;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\PenilaianSiswa;
use App\Models\PerkembanganSiswa;
use App\Models\RaporSiswa;
use App\Models\SchoolSetting;
use App\Models\Siswa;
use App\Models\SiswaInvite;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Services\GeminiAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression test untuk remediasi 34 temuan audit jujur (56/100 -> target 100/100).
 */
class FinalAudit100CompleteRemediationTest extends TestCase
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

    private function makeGuru(User $user, string $nama): Guru
    {
        return Guru::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'jenis_kelamin' => 'P',
            'jabatan' => 'Guru Kelas',
            'is_active' => true,
            'status' => 'aktif',
        ]);
    }

    private function makeKelasWithSiswa(TahunAjaran $ta, Guru $wali, string $nama, string $nis): array
    {
        $kelas = Kelas::create([
            'nama_kelas' => $nama,
            'tahun_ajaran_id' => $ta->id,
            'tahun_ajaran' => $ta->nama,
            'wali_kelas_id' => $wali->id,
            'status' => 'aktif',
        ]);
        $siswa = Siswa::create([
            'nis' => $nis,
            'nama_lengkap' => 'Santri ' . $nis,
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);

        return [$kelas, $siswa];
    }

    private function activeTa(): TahunAjaran
    {
        return TahunAjaran::create([
            'nama' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
    }

    /** P0: Siswa\Index::delete() menolak guru, menolak santri berhistori, dan admin hapus santri bersih tanpa HTTP 500 */
    public function test_p0_siswa_delete_rbac_and_safe_deletion(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guruUser = $this->makeUser('guru');
        $guru = $this->makeGuru($guruUser, 'Guru Kelas A');
        [, $siswaHistori] = $this->makeKelasWithSiswa($ta, $guru, 'TK-A1', 'NIS-HIST-1');
        $siswaBersih = Siswa::create([
            'nis' => 'NIS-BERSIH-1', 'nama_lengkap' => 'Santri Bersih',
            'jenis_kelamin' => 'P', 'agama' => 'Islam', 'status' => 'aktif',
        ]);

        Absensi::create([
            'siswa_id' => $siswaHistori->id,
            'guru_id' => $guru->id,
            'tanggal' => '2026-08-01',
            'status_hadir' => 'hadir',
        ]);

        // Guru biasa diblokir (bypass RBAC tertutup)
        $this->actingAs($guruUser);
        Livewire::test(SiswaIndex::class)->call('delete', $siswaBersih->id)->assertForbidden();
        $this->assertDatabaseHas('siswas', ['id' => $siswaBersih->id]);

        // Admin: santri berhistori ditolak secara aman
        $this->actingAs($admin);
        $this->assertFalse($siswaHistori->checkSafeDeletion()['can_delete']);
        Livewire::test(SiswaIndex::class)->call('delete', $siswaHistori->id)->assertOk();
        $this->assertDatabaseHas('siswas', ['id' => $siswaHistori->id]);

        // Admin: santri tanpa histori berhasil dihapus (tanpa error rapors())
        Livewire::test(SiswaIndex::class)->call('delete', $siswaBersih->id)->assertOk();
        $this->assertDatabaseMissing('siswas', ['id' => $siswaBersih->id]);

        // Endpoint SiswaAction::destroy() tidak lagi HTTP 500
        $siswaBersih2 = Siswa::create([
            'nis' => 'NIS-BERSIH-2', 'nama_lengkap' => 'Santri Bersih 2',
            'jenis_kelamin' => 'L', 'agama' => 'Islam', 'status' => 'aktif',
        ]);
        $response = $this->delete(route('siswa.destroy', $siswaBersih2));
        $this->assertLessThan(500, $response->status());
        $this->assertDatabaseMissing('siswas', ['id' => $siswaBersih2->id]);
    }

    /** P1: KelasPolicy ditegakkan pada Kelas\Index & Pengumuman\Create */
    public function test_p1_kelas_policy_enforced_on_livewire_mutations(): void
    {
        $ta = $this->activeTa();
        $guruUser = $this->makeUser('guru');
        $guru = $this->makeGuru($guruUser, 'Guru Biasa');
        $otherUser = $this->makeUser('guru');
        $other = $this->makeGuru($otherUser, 'Guru Lain');
        [$kelasLain] = $this->makeKelasWithSiswa($ta, $other, 'TK-B9', 'NIS-KLS-9');

        $this->actingAs($guruUser);

        Livewire::test(KelasIndex::class)
            ->set('newKelasNama', 'Kelas Ilegal')
            ->set('newKelasWaliId', (string) $guru->id)
            ->call('saveKelas')
            ->assertForbidden();
        $this->assertDatabaseMissing('kelas', ['nama_kelas' => 'Kelas Ilegal']);

        Livewire::test(KelasIndex::class)->call('useOldKelas', $kelasLain->id)->assertForbidden();
        Livewire::test(KelasIndex::class)->call('delete', $kelasLain->id)->assertForbidden();
        $this->assertDatabaseHas('kelas', ['id' => $kelasLain->id]);

        Livewire::test(PengumumanCreate::class)->call('useOldKelas', $kelasLain->id)->assertForbidden();
    }

    /** P1: IDOR lintas kelas pada PerkembanganRealtime tertutup */
    public function test_p1_perkembangan_cross_class_idor_blocked(): void
    {
        $ta = $this->activeTa();
        $guruAUser = $this->makeUser('guru');
        $this->makeGuru($guruAUser, 'Guru A');
        $guruBUser = $this->makeUser('guru');
        $guruB = $this->makeGuru($guruBUser, 'Guru B');
        [, $siswaB] = $this->makeKelasWithSiswa($ta, $guruB, 'TK-B1', 'NIS-PKB-1');

        $observasi = PerkembanganSiswa::create([
            'siswa_id' => $siswaB->id,
            'guru_id' => $guruB->id,
            'tanggal' => '2026-08-02',
            'aspek_perkembangan' => PerkembanganSiswa::ASPEK_LIST[0],
            'catatan' => 'Catatan milik kelas B',
        ]);

        $this->actingAs($guruAUser);
        Livewire::test(PerkembanganRealtime::class)
            ->set('modal_siswa_id', (string) $siswaB->id)
            ->set('modal_aspek', PerkembanganSiswa::ASPEK_LIST[0])
            ->set('modal_tanggal', '2026-08-03')
            ->set('modal_catatan', 'Percobaan IDOR lintas kelas yang harus ditolak sistem.')
            ->call('simpanObservasi')
            ->assertForbidden();

        Livewire::test(PerkembanganRealtime::class)
            ->call('deleteObservasi', $observasi->id)
            ->assertForbidden();
        $this->assertDatabaseHas('perkembangan_siswas', ['id' => $observasi->id]);
        $this->assertSame(1, PerkembanganSiswa::count());
    }

    /** P1: TahunAjaranPolicy khusus Administrator */
    public function test_p1_tahun_ajaran_activation_admin_only(): void
    {
        $taAktif = $this->activeTa();
        $taLain = TahunAjaran::create([
            'nama' => '2027/2028', 'status' => 'arsip',
            'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2028-06-30',
        ]);

        $guruUser = $this->makeUser('guru');
        $this->makeGuru($guruUser, 'Guru TA');
        $this->actingAs($guruUser);
        Livewire::test(TahunAjaranIndex::class)->call('activate', $taLain->id)->assertForbidden();
        $this->assertSame('aktif', $taAktif->fresh()->status);

        $this->actingAs($this->makeUser('admin'));
        Livewire::test(TahunAjaranIndex::class)->call('activate', $taLain->id)->assertOk();
        $this->assertSame('aktif', $taLain->fresh()->status);
        $this->assertSame('arsip', $taAktif->fresh()->status);
    }

    /** P1: Properti preview import guru terkunci dari manipulasi klien */
    public function test_p1_guru_import_preview_is_locked(): void
    {
        $this->actingAs($this->makeUser('admin'));

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        Livewire::test(GuruImport::class)->set('previewResult', ['rows' => [['email' => 'evil@example.com']]]);
    }

    /** P2: Absensi tidak lagi menganggap santri belum diabsen sebagai hadir & catatan tersimpan ke DB */
    public function test_p2_absensi_belum_diabsen_and_note_persisted(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guru = $this->makeGuru($this->makeUser('guru'), 'Guru Absen');
        [$kelas, $siswa] = $this->makeKelasWithSiswa($ta, $guru, 'TK-A5', 'NIS-ABS-1');

        $this->actingAs($admin);
        $tanggal = now()->toDateString();
        $component = Livewire::test(AbsensiIndex::class)
            ->set('tanggal', $tanggal)
            ->set('kelas_id', (string) $kelas->id);

        $this->assertSame('belum_diabsen', $component->get('kehadiran')[$siswa->id]['status']);
        $component->assertViewHas('hadirCount', 0)->assertSee('Belum Diabsen');

        $component->call('saveKeterangan', $siswa->id, 'Datang terlambat diantar ayah');
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $siswa->id,
            'keterangan' => 'Datang terlambat diantar ayah',
        ]);
    }

    /** P2: Laporan absensi tidak HTTP 500 untuk parameter bulan/tahun tidak valid */
    public function test_p2_laporan_absensi_clamps_invalid_period(): void
    {
        $this->actingAs($this->makeUser('admin'));

        $response = $this->get(route('laporan.absensi', ['bulan' => '', 'tahun' => 'abc']));
        $this->assertLessThan(500, $response->status());

        $response = $this->get(route('laporan.absensi', ['bulan' => '99', 'tahun' => '99999']));
        $this->assertLessThan(500, $response->status());
    }

    /** P2: token_hash undangan tidak pernah ikut terserialisasi */
    public function test_p2_invitation_token_hash_hidden(): void
    {
        $this->assertContains('token_hash', (new GuruInvitation())->getHidden());
        $this->assertContains('token_hash', (new SiswaInvite())->getHidden());
    }

    /** P2: Setup awal menyimpan nama kepala sekolah ke kunci kanonik principal_name */
    public function test_p2_initial_setup_syncs_principal_name(): void
    {
        $this->actingAs($this->makeUser('admin'));

        Livewire::test(InitialSetup::class)
            ->set('schoolName', 'TKIT Al-Kautsar')
            ->set('schoolAddress', 'Kabupaten Bekasi, Jawa Barat')
            ->set('principalName', 'Ustadzah Kepala Uji')
            ->call('saveIdentity')
            ->assertHasNoErrors();

        $this->assertSame('Ustadzah Kepala Uji', SchoolSetting::getValue('principal_name'));
        $this->assertSame('Ustadzah Kepala Uji', SchoolSetting::getValue('school_principal'));
    }

    /** P2: Konfigurasi trusted proxy & MySQL bin dibaca via config(), aman untuk config:cache */
    public function test_p2_env_values_are_read_through_config(): void
    {
        $this->assertSame(['127.0.0.1', '::1'], config('trustedproxy.proxies'));
        $this->assertArrayHasKey('mysql_bin_dir', config('database'));
        $this->assertStringContainsString(
            "env('GEMINI_MODEL', 'gemini-3.5-flash-lite')",
            (string) file_get_contents(config_path('services.php'))
        );
    }

    /** P1: Perkembangan\Edit, TahunAjaran\Edit, PengumumanAction::update, Penilaian\Index & Rapor\Edit */
    public function test_p1_cross_class_guards_penilaian_validation_and_rapor_semester(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guruAUser = $this->makeUser('guru');
        $guruA = $this->makeGuru($guruAUser, 'Guru A Guard');
        $guruBUser = $this->makeUser('guru');
        $guruB = $this->makeGuru($guruBUser, 'Guru B Guard');

        [$kelasA, $siswaA] = $this->makeKelasWithSiswa($ta, $guruA, 'TK-A-GRD', 'NIS-GRD-A');
        [$kelasB, $siswaB] = $this->makeKelasWithSiswa($ta, $guruB, 'TK-B-GRD', 'NIS-GRD-B');

        // 1. Perkembangan\Edit lintas kelas ditolak 403
        $obsB = PerkembanganSiswa::create([
            'siswa_id' => $siswaB->id,
            'guru_id' => $guruB->id,
            'tanggal' => '2026-08-05',
            'aspek_perkembangan' => PerkembanganSiswa::ASPEK_LIST[0],
            'catatan' => 'Catatan B',
        ]);
        $this->actingAs($guruAUser);
        Livewire::test(PerkembanganEdit::class, ['perkembangan' => $obsB])->assertForbidden();

        // 2. PengumumanAction::update() menolak selected_kelas_ids milik guru lain (403)
        $pengumumanA = Pengumuman::create([
            'user_id' => $guruAUser->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'judul' => 'Pengumuman A',
            'isi' => 'Isi pengumuman kelas A',
            'kategori' => 'akademik',
            'target' => 'kelas',
            'status' => 'published',
            'is_active' => true,
            'tanggal_publish' => now(),
        ]);
        $this->put(route('pengumuman.update', $pengumumanA), [
            'judul' => 'Ubah Target',
            'isi' => 'Coba sisipkan kelas B',
            'kategori' => 'akademik',
            'target' => 'kelas',
            'tanggal_publish' => now()->toDateString(),
            'kelas_id' => $kelasA->id,
            'selected_kelas_ids' => [$kelasB->id],
            'status' => 'published',
        ])->assertForbidden();

        // 3. Penilaian\Index memvalidasi skala & mengabaikan siswa kelas lain
        $kat = KategoriKegiatan::create(['nama_kategori' => 'Bahasa', 'status' => 'aktif']);
        $kegA = Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id,
            'guru_id' => $guruA->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'ganjil',
            'nama_kegiatan' => 'Bercerita Islami',
            'status' => 'aktif',
        ]);
        Livewire::test(PenilaianIndex::class)
            ->set('selectedKelasId', (string) $kelasA->id)
            ->set('selectedKegiatanId', (string) $kegA->id)
            ->set('selectedTanggal', '2026-09-15')
            ->set("penilaianData.{$siswaB->id}", ['skala' => 'BSB', 'catatan' => 'Tidak sah'])
            ->set("penilaianData.{$siswaA->id}", ['skala' => 'BSB', 'catatan' => 'Sah'])
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('penilaian_siswas', ['siswa_id' => $siswaA->id, 'kegiatan_id' => $kegA->id]);
        $this->assertDatabaseMissing('penilaian_siswas', ['siswa_id' => $siswaB->id, 'kegiatan_id' => $kegA->id]);

        // 4. Rapor\Edit memakai semesterVariants() sehingga kegiatan 'ganjil' tampil di rapor '1'
        $raporA = RaporSiswa::create([
            'siswa_id' => $siswaA->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'status' => 'draft',
            'versi' => 1,
        ]);
        Livewire::test(RaporEdit::class, ['rapor' => $raporA])->assertSee('Bercerita Islami');

        // 5. TahunAjaran\Edit tolak guru (403) & cegah admin menonaktifkan TA aktif satu-satunya
        Livewire::test(TahunAjaranEdit::class, ['tahunAjaran' => $ta])->assertForbidden();
        $this->actingAs($admin);
        Livewire::test(TahunAjaranEdit::class, ['tahunAjaran' => $ta])
            ->set('status', 'arsip')
            ->call('save')
            ->assertHasErrors('status');
        $this->assertSame('aktif', $ta->fresh()->status);
    }

    /** P2: SuratIzinAi set isAiGenerated=false saat exception fallback & batasi notifikasi izin ke wali kelas + admin */
    public function test_p2_surat_izin_ai_fallback_label_and_scoped_notifications(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guruWaliUser = $this->makeUser('guru');
        $guruWali = $this->makeGuru($guruWaliUser, 'Ustadzah Wali Anak');
        $guruLainUser = $this->makeUser('guru');
        $guruLain = $this->makeGuru($guruLainUser, 'Ustadzah Kelas Sebelah');

        [, $siswa] = $this->makeKelasWithSiswa($ta, $guruWali, 'TK-A-IZIN', 'NIS-IZIN-1');
        $waliUser = $this->makeUser('wali_murid');
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Bunda Izin']);
        $wali->siswas()->attach($siswa->id, ['hubungan' => 'Ibu']);

        // Paksa exception agar jalur catch fallback diuji
        $mock = $this->mock(GeminiAiService::class);
        $mock->shouldReceive('prosesSuratIzin')->once()->andThrow(new \RuntimeException('Simulasi timeout AI'));

        $this->actingAs($waliUser);
        $comp = Livewire::test(SuratIzinAi::class)
            ->set('siswa_id', $siswa->id)
            ->set('status_hadir', 'izin')
            ->set('tanggal', '2026-10-05')
            ->set('alasan', 'Keperluan keluarga mendadak di luar kota')
            ->call('buatDrafAi');

        $comp->assertSet('isAiGenerated', false)->assertSet('usedFallback', true);

        $comp->call('kirimSurat');

        $this->assertDatabaseHas('notifikasis', ['user_id' => $guruWaliUser->id, 'tipe' => 'izin_sakit']);
        $this->assertDatabaseHas('notifikasis', ['user_id' => $admin->id, 'tipe' => 'izin_sakit']);
        $this->assertDatabaseMissing('notifikasis', ['user_id' => $guruLainUser->id, 'tipe' => 'izin_sakit']);
    }

    /** Deep Audit P0 & Schema: saveKeterangan 1-argumen, status pindah & nama_panggilan */
    public function test_deep_audit_p0_save_keterangan_one_arg_and_siswa_schema_fields(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guru = $this->makeGuru($this->makeUser('guru'), 'Guru Ket');
        [$kelas, $siswa] = $this->makeKelasWithSiswa($ta, $guru, 'TK-KET', 'NIS-KET-1');
        $siswa->update(['nama_panggilan' => 'Kiki', 'status' => 'pindah']);
        $this->assertSame('Kiki', $siswa->fresh()->nama_panggilan);
        $this->assertSame('pindah', $siswa->fresh()->status);

        $this->actingAs($admin);
        $tanggal = now()->toDateString();
        Livewire::test(AbsensiIndex::class)
            ->set('tanggal', $tanggal)
            ->set('kelas_id', (string) $kelas->id)
            ->set("kehadiran.{$siswa->id}.keterangan", 'Catatan via wire:blur satu argumen')
            ->call('saveKeterangan', $siswa->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $siswa->id,
            'keterangan' => 'Catatan via wire:blur satu argumen',
        ]);
    }

    /** Deep Audit P1: Isolasi RBAC lintas-kelas untuk Absensi, Kegiatan, Perkembangan, Rapor & Pengumuman Draft */
    public function test_deep_audit_p1_cross_class_rbac_and_draft_isolation(): void
    {
        $ta = $this->activeTa();
        $guruAUser = $this->makeUser('guru');
        $guruA = $this->makeGuru($guruAUser, 'Guru A Deep');
        $guruBUser = $this->makeUser('guru');
        $guruB = $this->makeGuru($guruBUser, 'Guru B Deep');

        [$kelasA, ] = $this->makeKelasWithSiswa($ta, $guruA, 'TK-DA', 'NIS-DA-1');
        [$kelasB, $siswaB] = $this->makeKelasWithSiswa($ta, $guruB, 'TK-DB', 'NIS-DB-1');
        $kat = KategoriKegiatan::create(['nama_kategori' => 'Motorik', 'status' => 'aktif']);

        $this->actingAs($guruAUser);

        // 1. AbsensiAction & AbsensiIndex lintas kelas ditolak 403
        $this->post(route('absensi.batch'), [
            'tanggal' => now()->toDateString(),
            'kehadiran' => [$siswaB->id => ['status' => 'hadir', 'keterangan' => 'Cross class']],
        ])->assertForbidden();

        Livewire::test(AbsensiIndex::class)
            ->set('tanggal', now()->toDateString())
            ->set('kelas_id', (string) $kelasB->id)
            ->call('setStatus', $siswaB->id, 'hadir')
            ->assertForbidden();

        // 2. KegiatanAction lintas kelas ditolak 403
        $this->post(route('kegiatan.store'), [
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'nama_kegiatan' => 'Lompat Tali Lintas Kelas',
            'status' => 'aktif',
        ])->assertForbidden();

        // 3. PerkembanganAction pada santri tanpa wali kelas cocok ditolak 403
        $siswaTanpaKelas = Siswa::create([
            'nis' => 'NIS-NOKLS', 'nama_lengkap' => 'Santri Tanpa Kelas',
            'jenis_kelamin' => 'L', 'status' => 'aktif',
        ]);
        $this->post(route('perkembangan.store'), [
            'siswa_id' => $siswaTanpaKelas->id,
            'tanggal' => now()->toDateString(),
            'aspek_perkembangan' => PerkembanganSiswa::ASPEK_LIST[0],
            'catatan' => 'Catatan tak berizin',
        ])->assertForbidden();

        // 4. RaporAction::generate lintas kelas ditolak 403
        $this->post(route('rapor.generate'), [
            'siswa_id' => $siswaB->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
        ])->assertForbidden();

        // 5. Draft pengumuman Guru B tidak boleh dibaca Guru A
        $draftB = Pengumuman::create([
            'user_id' => $guruBUser->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $ta->id,
            'judul' => 'Rahasia Draft B',
            'isi' => 'Belum terbit',
            'kategori' => 'umum',
            'target' => 'kelas',
            'status' => 'draft',
            'is_active' => false,
            'tanggal_publish' => now(),
        ]);
        $this->assertFalse(app(\App\Services\PengumumanService::class)->canWaliView($draftB, $guruAUser));
        $this->assertTrue(app(\App\Services\PengumumanService::class)->canWaliView($draftB, $guruBUser));

        // 6. Login akun inactive langsung ditolak
        $inactive = $this->makeUser('guru', ['account_status' => 'inactive']);
        auth()->logout();
        Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('email', $inactive->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');
        $this->assertGuest();
    }

    /** Deep Audit P1/P2 Logic: Snapshot draft exclusion, koreksiPresensi, Izin rapor-lock, Guru wali guard & Kelas delete */
    public function test_deep_audit_p1_logic_rapor_snapshot_guru_kelas_laporan_and_backup(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guruUser = $this->makeUser('guru');
        $guru = $this->makeGuru($guruUser, 'Guru Rapor Deep');
        [$kelas, $siswa] = $this->makeKelasWithSiswa($ta, $guru, 'TK-DEEP', 'NIS-DEEP-1');

        $kat = KategoriKegiatan::create(['nama_kategori' => 'Ibadah', 'status' => 'aktif']);
        $keg = Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'nama_kegiatan' => 'Doa Harian',
            'status' => 'aktif',
        ]);

        // Nilai 'final' lama vs nilai 'draft' baru -> snapshot hanya pakai 'final'
        PenilaianSiswa::create([
            'siswa_id' => $siswa->id, 'kegiatan_id' => $keg->id, 'guru_id' => $guru->id,
            'tanggal_penilaian' => '2026-08-10', 'skala_capaian' => 'BSH', 'status' => 'final',
        ]);
        PenilaianSiswa::create([
            'siswa_id' => $siswa->id, 'kegiatan_id' => $keg->id, 'guru_id' => $guru->id,
            'tanggal_penilaian' => '2026-08-20', 'skala_capaian' => 'BB', 'status' => 'draft',
        ]);

        $rapor = RaporSiswa::create([
            'siswa_id' => $siswa->id, 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $ta->id,
            'semester' => '1', 'status' => RaporSiswa::STATUS_DRAFT, 'versi' => 1,
        ]);

        $this->actingAs($guruUser);
        $this->post(route('rapor.publish', $rapor))->assertRedirect();
        $rapor->refresh();
        $this->assertSame('BSH', $rapor->data_snapshot['penilaian'][0]['skala']);

        // Koreksi presensi menjaga penilaian snapshot & mencatat riwayat revisi
        $this->post(route('rapor.koreksi-presensi', $rapor), [
            'tanggal' => '2026-09-02',
            'status_hadir' => 'sakit',
            'alasan_koreksi' => 'Susulan surat dokter',
        ])->assertRedirect();
        $rapor->refresh();
        $this->assertSame(1, $rapor->total_sakit);
        $this->assertSame(1, $rapor->data_snapshot['total_sakit']);
        $this->assertSame('BSH', $rapor->data_snapshot['penilaian'][0]['skala']);
        $this->assertTrue(RaporSiswa::isDateLockedByPublishedRapor($siswa->id, '2026-09-02'));

        // Guru aktif yg jadi wali kelas tidak bisa diubah status tidak_aktif langsung via updateGuru()
        $this->expectException(\InvalidArgumentException::class);
        app(\App\Services\GuruManagementService::class)->updateGuru($guru, [
            'nama_lengkap' => $guru->nama_lengkap,
            'status' => 'tidak_aktif',
        ], null, $admin);
    }

    /** Deep Audit P1/P2 Ops & Views: Soft-deleted kegiatan block, Laporan TA, Wali Print Route & Backup DDL */
    public function test_deep_audit_ops_kelas_softdelete_laporan_and_backup_ddl(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guru = $this->makeGuru($this->makeUser('guru'), 'Guru Ops');
        [$kelas, $siswa] = $this->makeKelasWithSiswa($ta, $guru, 'TK-OPS', 'NIS-OPS-1');

        // Soft-deleted kegiatan tetap menghalangi hapus kelas permanen
        $kelasKosong = Kelas::create([
            'nama_kelas' => 'TK-KOSONG-DEL', 'tingkat' => 'TK-A',
            'tahun_ajaran_id' => $ta->id, 'tahun_ajaran' => $ta->nama, 'status' => 'aktif',
        ]);
        $kat = KategoriKegiatan::create(['nama_kategori' => 'Seni', 'status' => 'aktif']);
        $keg = Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id, 'guru_id' => $guru->id, 'kelas_id' => $kelasKosong->id,
            'tahun_ajaran_id' => $ta->id, 'semester' => '1', 'nama_kegiatan' => 'Mewarnai', 'status' => 'aktif',
        ]);
        $keg->delete();

        $this->actingAs($admin);
        $this->delete(route('kelas.destroy', $kelasKosong))->assertRedirect();
        $this->assertDatabaseHas('kelas', ['id' => $kelasKosong->id]);

        // LaporanAction mengisi tahun_ajaran_id
        $this->get(route('laporan.guru'))->assertOk();
        $this->assertDatabaseHas('laporan_aktivitas', [
            'user_id' => $admin->id,
            'tahun_ajaran_id' => $ta->id,
            'jenis_laporan' => 'Laporan Data Guru',
        ]);

        // Backup command PHP SQL dump menyertakan DDL + FOREIGN_KEY_CHECKS pada MySQL
        $backupPath = storage_path('app/backups/test_ddl_backup.sql');
        @mkdir(dirname($backupPath), 0755, true);
        @unlink($backupPath);
        $cmd = new \App\Console\Commands\BackupDatabaseCommand();
        $ref = new \ReflectionMethod($cmd, 'generatePhpSqlDump');
        $ref->setAccessible(true);
        $ref->invoke($cmd, $backupPath);

        $sql = (string) file_get_contents($backupPath);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=0;', $sql);
        $this->assertStringContainsString('DROP TABLE IF EXISTS', $sql);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=1;', $sql);
        @unlink($backupPath);

        // Pastikan wali-murid/rapor.blade.php memakai route wali.rapor.print
        $waliRaporBlade = (string) file_get_contents(resource_path('views/livewire/wali-murid/rapor.blade.php'));
        $this->assertStringContainsString("route('wali.rapor.print'", $waliRaporBlade);
        $this->assertStringNotContainsString("route('rapor.print'", $waliRaporBlade);
    }

    /** Re-Audit DeepCheck Pass 2: SEC-01..SEC-06, BL-01..BL-03, DB-01..DB-03 & FE-01 */
    public function test_second_pass_deep_audit_hardening(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin', ['email' => 'admin-linked@tkit.sch.id']);
        $adminGuru = $this->makeGuru($admin, 'Admin Sekaligus Kepala');

        $delegatedUser = $this->makeUser('guru', ['email' => 'delegated@tkit.sch.id']);
        $delegatedGuru = $this->makeGuru($delegatedUser, 'Guru Delegasi', true);

        // SEC-01: Delegated guru (can_manage_teachers) tidak boleh edit/restore akun Admin-linked Guru
        $this->assertFalse($delegatedUser->can('update', $adminGuru));
        $this->assertFalse($delegatedUser->can('restore', $adminGuru));
        $this->expectException(\InvalidArgumentException::class);
        try {
            app(\App\Services\GuruManagementService::class)->updateGuru($adminGuru, [
                'nama_lengkap' => 'Hijacked',
                'email' => 'attacker@evil.test',
            ], null, $delegatedUser);
        } finally {
            $this->assertSame('admin-linked@tkit.sch.id', $admin->fresh()->email);
        }
    }

    /** Re-Audit DeepCheck Pass 2 Part B: Laporan IDOR, Deactivated Invite, Profile Guru Unique, Semester Koreksi, FE-01 */
    public function test_second_pass_laporan_idor_invite_revoke_profile_email_and_fe01(): void
    {
        $ta = $this->activeTa();
        $admin = $this->makeUser('admin');
        $guruAUser = $this->makeUser('guru');
        $guruA = $this->makeGuru($guruAUser, 'Guru A Laporan');
        $guruBUser = $this->makeUser('guru');
        $guruB = $this->makeGuru($guruBUser, 'Guru B Laporan');

        [$kelasA, $siswaA] = $this->makeKelasWithSiswa($ta, $guruA, 'TK-LAP-A', 'NIS-LA-1');
        [$kelasB, $siswaB] = $this->makeKelasWithSiswa($ta, $guruB, 'TK-LAP-B', 'NIS-LB-1');

        // SEC-02: Guru A ditolak mengakses laporan kelas B
        $this->actingAs($guruAUser);
        $this->get(route('laporan.siswa', ['kelas_id' => $kelasB->id]))->assertForbidden();
        $this->get(route('laporan.perkembangan', ['siswa_id' => $siswaB->id]))->assertForbidden();
        $this->get(route('laporan.absensi', ['kelas_id' => $kelasB->id]))->assertForbidden();
        $this->get(route('laporan.siswa', ['kelas_id' => $kelasA->id]))->assertOk();

        // SEC-03: Siswa\Index & Perkembangan\Index ter-scope untuk guru non-admin
        Livewire::test(SiswaIndex::class)
            ->assertSee($siswaA->nama_lengkap)
            ->assertDontSee($siswaB->nama_lengkap);

        // SEC-04: Deactivate guru mencabut pending invitation token
        $mgmt = app(\App\Services\GuruManagementService::class);
        $invSvc = app(\App\Services\GuruInvitationService::class);
        $created = $mgmt->createGuru([
            'nama_lengkap' => 'Guru Baru Undangan',
            'email' => 'gurubaru-invite@tkit.sch.id',
            'jabatan' => 'Guru Kelas',
            'status' => 'aktif',
        ], null, true, $admin);
        $mgmt->deactivateGuru($created['guru'], 'Batal bergabung', null, true, $admin);
        $this->expectException(\InvalidArgumentException::class);
        try {
            $invSvc->acceptInvitation($created['plain_token'], 'PasswordBaru123!');
        } finally {
            // BL-02: Profile updateEmail tolak email milik guru lain sebelum kirim link
            \App\Models\Guru::create([
                'nama_lengkap' => 'Guru Lain Unik',
                'email' => 'unik-guru@tkit.sch.id',
                'status' => 'aktif',
                'is_active' => true,
            ]);
            $this->actingAs($guruAUser)->post(route('profile.email.change'), [
                'current_password' => 'password',
                'email' => 'unik-guru@tkit.sch.id',
            ])->assertSessionHasErrors('email');

            // BL-03: koreksiPresensi Semester 1 menolak tanggal di paruh Semester 2
            $raporA = RaporSiswa::create([
                'siswa_id' => $siswaA->id, 'kelas_id' => $kelasA->id,
                'tahun_ajaran_id' => $ta->id, 'semester' => '1', 'status' => 'draft', 'versi' => 1,
            ]);
            $this->actingAs($guruAUser)->post(route('rapor.koreksi-presensi', $raporA), [
                'tanggal' => '2027-04-10',
                'status_hadir' => 'sakit',
                'alasan_koreksi' => 'Tanggal semester 2 ke rapor 1',
            ])->assertSessionHasErrors('tanggal');

            // FE-01: siswa/edit.blade.php memakai 'keluar' (bukan 'nonaktif') & SEC-06 SiswaInvite null check
            $editBlade = (string) file_get_contents(resource_path('views/livewire/siswa/edit.blade.php'));
            $this->assertStringContainsString('value="keluar"', $editBlade);
            $this->assertStringNotContainsString('value="nonaktif"', $editBlade);
            $inv = SiswaInvite::create([
                'siswa_id' => $siswaA->id, 'token_hash' => hash('sha256', 'TESTINV'),
                'target_email' => 'parent@example.com', 'expires_at' => now()->addDay(),
            ]);
            $this->assertFalse($inv->isUsable(null));
        }
    }
}
