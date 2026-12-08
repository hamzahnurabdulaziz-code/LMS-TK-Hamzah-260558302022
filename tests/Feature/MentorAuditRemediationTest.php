<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\Jadwal\Index as JadwalIndex;
use App\Livewire\KategoriKegiatan\Index as KategoriIndex;
use App\Livewire\Kelas\Promosi;
use App\Livewire\Notifikasi\Index as NotifikasiIndex;
use App\Livewire\Penilaian\Index as PenilaianIndex;
use App\Livewire\Rapor\Index as RaporIndex;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\System\AuditMonitor;
use App\Livewire\Wali\Jadwal as WaliJadwal;
use App\Livewire\WaliManagement\Index as WaliManagementIndex;
use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\BackupLog;
use App\Models\Guru;
use App\Models\Jadwal;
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
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Services\PengumumanService;
use App\Services\SuratIzinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class MentorAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicFixture(): array
    {
        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'account_status' => 'active',
            'email_verified_at' => now(),
        ]);

        $guruUserA = User::factory()->create([
            'role' => 'guru',
            'account_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $guruA = Guru::create([
            'user_id' => $guruUserA->id,
            'nama_lengkap' => 'Ustadzah Fatimah',
            'jenis_kelamin' => 'P',
            'email' => $guruUserA->email,
            'status' => 'aktif',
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
            'wali_kelas_id' => $guruA->id,
        ]);

        $siswaA = Siswa::create([
            'nis' => '20260101',
            'nisn' => '0123456101',
            'nama_lengkap' => 'Zaidan Al-Farizi',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'kelas_id' => $kelasA->id,
            'kelas' => $kelasA->nama_kelas,
            'tahun_ajaran' => $ta->nama,
            'status' => 'aktif',
        ]);

        $siswaKelasA = SiswaKelas::create([
            'siswa_id' => $siswaA->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $ta->id,
            'status' => 'aktif',
        ]);

        return compact('ta', 'admin', 'guruUserA', 'guruA', 'kelasA', 'kelasB', 'siswaA', 'siswaKelasA');
    }

    public function test_bug01_notification_ownership_and_cache_isolation(): void
    {
        $f = $this->createAcademicFixture();

        $waliUserA = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active']);
        $waliA = Wali::create(['user_id' => $waliUserA->id, 'nama' => 'Wali A', 'verification_status' => 'verified']);

        $waliUserB = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active']);
        $waliB = Wali::create(['user_id' => $waliUserB->id, 'nama' => 'Wali B', 'verification_status' => 'verified']);

        $notifA = Notifikasi::create([
            'user_id' => $waliUserA->id,
            'wali_murid_id' => $waliA->id,
            'judul' => 'Notif Milik Wali A',
            'isi' => 'Pesan privat A',
            'tipe' => 'info',
        ]);

        $notifB = Notifikasi::create([
            'user_id' => $waliUserB->id,
            'wali_murid_id' => $waliB->id,
            'judul' => 'Notif Milik Wali B',
            'isi' => 'Pesan privat B',
            'tipe' => 'info',
        ]);

        // Wali A menandai semua terbaca lewat Livewire -> Notif B tetap unread dan cache A ter-flush
        Livewire::actingAs($waliUserA)
            ->test(NotifikasiIndex::class)
            ->assertSee('Notif Milik Wali A')
            ->assertDontSee('Notif Milik Wali B')
            ->call('markAllRead');

        $this->assertNotNull($notifA->fresh()->dibaca_pada);
        $this->assertNull($notifB->fresh()->dibaca_pada);

        // Cache key header terpisah per user ID
        $this->actingAs($waliUserA)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($waliUserB)->get(route('dashboard'))->assertStatus(200);
        $cachedA = Cache::get(Notifikasi::headerCacheKeyForUser($waliUserA->id));
        $cachedB = Cache::get(Notifikasi::headerCacheKeyForUser($waliUserB->id));
        $this->assertSame(0, $cachedA['unread'] ?? null);
        $this->assertSame(1, $cachedB['unread'] ?? null);
    }

    public function test_bug02_and_bug03_draft_pengumuman_null_tanggal_publish_and_targeted_delivery(): void
    {
        $f = $this->createAcademicFixture();

        $draft = Pengumuman::create([
            'user_id' => $f['guruUserA']->id,
            'judul' => 'Draf Acara Akhir Tahun',
            'isi' => 'Masih disiapkan internal sekolah.',
            'kategori' => 'Kegiatan',
            'target' => 'Semua',
            'status' => 'draft',
            'tanggal_publish' => null,
            'is_active' => false,
        ]);

        $this->assertNull($draft->tanggal_publish);

        $waliUser = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active', 'email_verified_at' => now()]);
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Wali Test', 'verification_status' => 'verified']);
        $wali->allSiswaLinks()->attach($f['siswaA']->id, [
            'hubungan' => 'Ibu',
            'status' => 'terverifikasi',
            'verified_at' => now(),
        ]);

        // Dashboard dan portal wali tidak crash saat ada draf & draf tidak bocor ke wali
        $this->actingAs($f['guruUserA'])->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($f['guruUserA'])->get(route('pengumuman.index'))->assertStatus(200)->assertSee('Draf Acara Akhir Tahun');
        $this->actingAs($waliUser)->get(route('pengumuman.index'))->assertStatus(200)->assertDontSee('Draf Acara Akhir Tahun');
        $this->actingAs($waliUser)->get(route('wali.pengumuman'))->assertStatus(200)->assertDontSee('Draf Acara Akhir Tahun');

        // Publikasi via PengumumanService mengisi tanggal_publish & mengirim notifikasi ke penerima yang tepat
        app(PengumumanService::class)->publishAndNotify($draft);
        $this->assertNotNull($draft->fresh()->tanggal_publish);
        $this->assertSame(1, Notifikasi::where('user_id', $waliUser->id)->count());
        $this->assertSame(0, Notifikasi::where('user_id', $f['guruUserA']->id)->count());
    }

    public function test_bug04_model_sync_hooks_keep_legacy_columns_consistent(): void
    {
        $f = $this->createAcademicFixture();

        $siswa = $f['siswaA'];
        $siswa->update([
            'kelas_id' => $f['kelasB']->id,
            'no_hp_orang_tua' => '081234560000',
            'nama_orang_tua' => 'Bapak Hendra',
        ]);

        $fresh = $siswa->fresh();
        $this->assertSame($f['kelasB']->nama_kelas, $fresh->kelas);
        $this->assertSame('081234560000', $fresh->no_telepon_orang_tua);
        $this->assertSame('Bapak Hendra', $fresh->nama_wali);
    }

    public function test_bug05_siswa_invite_lifecycle_revoke_expiry_and_multi_child_wali(): void
    {
        $f = $this->createAcademicFixture();

        $siswaB = Siswa::create([
            'nis' => '20260102',
            'nisn' => '0123456102',
            'nama_lengkap' => 'Aisyah Humaira',
            'jenis_kelamin' => 'P',
            'agama' => 'Islam',
            'kelas_id' => $f['kelasB']->id,
            'status' => 'aktif',
        ]);

        // Admin terbitkan invite untuk siswaA & revoke sebelum dipakai
        Livewire::actingAs($f['admin'])
            ->test(WaliManagementIndex::class)
            ->set('inviteSiswaId', (string) $f['siswaA']->id)
            ->set('inviteEmail', 'ortu.multi@example.com')
            ->set('inviteHubungan', 'Ayah')
            ->call('generateInvite')
            ->assertSet('generatedInviteCode', static fn ($val) => is_string($val) && strlen($val) >= 8);

        $inviteToRevoke = SiswaInvite::where('siswa_id', $f['siswaA']->id)->latest('id')->firstOrFail();

        Livewire::actingAs($f['admin'])
            ->test(WaliManagementIndex::class)
            ->call('revokeInvite', $inviteToRevoke->id);

        $this->assertNotNull($inviteToRevoke->fresh()->revoked_at);
        $this->assertFalse($inviteToRevoke->fresh()->isUsable('ortu.multi@example.com'));

        // Terbitkan invite aktif baru lalu pakai saat registrasi mandiri
        $issued = SiswaInvite::generateForSiswa($f['siswaA'], $f['admin'], 'ortu.multi@example.com', 'Ayah');
        Livewire::test(Register::class)
            ->set('name', 'Bapak Hendra')
            ->set('email', 'ortu.multi@example.com')
            ->set('password', 'Rahasia123!')
            ->set('password_confirmation', 'Rahasia123!')
            ->set('hubungan', 'Ayah')
            ->set('kode_undangan', $issued['code'])
            ->call('register')
            ->assertHasNoErrors();

        $waliUser = User::where('email', 'ortu.multi@example.com')->firstOrFail();
        $waliUser->forceFill(['email_verified_at' => now()])->save();

        // Tautkan anak kedua oleh admin -> wali melihat kedua anak
        app(\App\Services\ParentVerificationService::class)->linkAndVerifyByAdmin(
            $waliUser->wali,
            $siswaB,
            'Ayah',
            $f['admin']
        );

        $this->actingAs($waliUser)->get(route('wali.anak'))
            ->assertStatus(200)
            ->assertSee($f['siswaA']->nama_lengkap)
            ->assertSee($siswaB->nama_lengkap);

        // Replay token undangan yang sudah terpakai ditolak
        $this->assertNotNull($issued['invite']->fresh()->used_at);
        $this->assertFalse($issued['invite']->fresh()->isUsable('ortu.multi@example.com'));
    }

    public function test_bug06_and_bug07_penilaian_preserves_date_and_batch_rapor_prevents_incomplete_publish(): void
    {
        $f = $this->createAcademicFixture();

        $kat = KategoriKegiatan::create([
            'nama_kategori' => 'Agama & Moral',
            'urutan' => 1,
            'status' => 'aktif',
        ]);
        $kg1 = Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $f['kelasA']->id,
            'tahun_ajaran_id' => $f['ta']->id,
            'semester' => '1',
            'nama_kegiatan' => 'Doa Sebelum Belajar',
            'status' => 'aktif',
        ]);
        $kg2 = Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $f['kelasA']->id,
            'tahun_ajaran_id' => $f['ta']->id,
            'semester' => '1',
            'nama_kegiatan' => 'Mengenal Huruf Hijaiyah',
            'status' => 'aktif',
        ]);

        // Nilai awal pada 2026-08-10 (BUG-07: tidak boleh tertimpa tanggal hari ini jika edit)
        $nilai = PenilaianSiswa::create([
            'siswa_id' => $f['siswaA']->id,
            'kegiatan_id' => $kg1->id,
            'guru_id' => $f['guruA']->id,
            'tanggal_penilaian' => '2026-08-10',
            'skala_capaian' => 'MB',
            'status' => 'final',
        ]);

        $this->actingAs($f['guruUserA'])->put(route('penilaian.update', $nilai), [
            'skala_capaian' => 'BSH',
            'catatan_guru' => 'Meningkat pesat.',
            'tanggal_penilaian' => '2026-08-10',
            'status' => 'final',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('2026-08-10', $nilai->fresh()->tanggal_penilaian->toDateString());
        $this->assertSame('BSH', $nilai->fresh()->skala_capaian);

        // BUG-07: Menilai kegiatan yang sama via PenilaianAction::store (create/update) tetap menghormati tanggal input, bukan menimpa dengan hari ini
        $this->actingAs($f['guruUserA'])->post(route('penilaian.store'), [
            'kegiatan_id' => $kg1->id,
            'tanggal_penilaian' => '2026-08-10',
            'penilaian' => [
                $f['siswaA']->id => [
                    'skala' => 'BSB',
                    'catatan' => 'Konsisten baik.',
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('2026-08-10', $nilai->fresh()->tanggal_penilaian->toDateString());
        $this->assertSame('BSB', $nilai->fresh()->skala_capaian);

        // Batch generate rapor untuk kelas A (1 kegiatan belum dinilai)
        Livewire::actingAs($f['guruUserA'])
            ->test(RaporIndex::class)
            ->set('kelasId', (string) $f['kelasA']->id)
            ->set('tahunAjaranId', (string) $f['ta']->id)
            ->set('semester', '1')
            ->call('generateBatchKelas');

        $rapor = RaporSiswa::where('siswa_id', $f['siswaA']->id)->firstOrFail();
        $this->assertSame(RaporSiswa::STATUS_DRAFT, $rapor->status);

        // Batch publish ditahan karena kg2 belum dinilai
        Livewire::actingAs($f['guruUserA'])
            ->test(RaporIndex::class)
            ->set('kelasId', (string) $f['kelasA']->id)
            ->set('tahunAjaranId', (string) $f['ta']->id)
            ->set('semester', '1')
            ->call('publishBatchKelas');
        $this->assertSame(RaporSiswa::STATUS_DRAFT, $rapor->fresh()->status);

        // Lengkapi kg2 lalu batch publish berhasil
        PenilaianSiswa::create([
            'siswa_id' => $f['siswaA']->id,
            'kegiatan_id' => $kg2->id,
            'guru_id' => $f['guruA']->id,
            'tanggal_penilaian' => '2026-08-12',
            'skala_capaian' => 'BSB',
            'status' => 'final',
        ]);

        Livewire::actingAs($f['guruUserA'])
            ->test(RaporIndex::class)
            ->set('kelasId', (string) $f['kelasA']->id)
            ->set('tahunAjaranId', (string) $f['ta']->id)
            ->set('semester', '1')
            ->call('publishBatchKelas');

        $this->assertSame(RaporSiswa::STATUS_PUBLISHED, $rapor->fresh()->status);
        $this->assertNotNull($rapor->fresh()->data_snapshot);
    }

    public function test_pb02_pb03_and_pb04_perkembangan_laporan_and_surat_izin_workflow(): void
    {
        $f = $this->createAcademicFixture();

        $waliUser = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active', 'email_verified_at' => now()]);
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Wali Izin', 'verification_status' => 'verified']);
        $wali->allSiswaLinks()->attach($f['siswaA']->id, [
            'hubungan' => 'Ibu',
            'status' => 'terverifikasi',
            'verified_at' => now(),
        ]);

        // PB-04: Pengajuan Surat Izin & persetujuan oleh wali kelas tercatat atomik pada absensis tanpa duplikasi baris
        $absensiIzin = app(SuratIzinService::class)->submitLeave(
            $f['siswaA'],
            $waliUser,
            $wali->id,
            '2026-09-01',
            'izin',
            'Acara keluarga di luar kota.',
            'Mohon izin ananda tanggal 1 September.',
            'Permohonan izin diterima.'
        );
        $this->assertSame('pending', $absensiIzin->approval_status);

        $approved = app(SuratIzinService::class)->approveLeave($absensiIzin->id, $f['guruUserA'], 'Disetujui oleh wali kelas.');
        $this->assertSame('approved', $approved->approval_status);
        $this->assertSame('izin', $approved->status_hadir);
        $this->assertSame(1, Absensi::where('siswa_id', $f['siswaA']->id)->where('tanggal', '2026-09-01')->count());

        // PB-03: Preview laporan oleh admin mencatat tipe_aktivitas='preview'
        $this->actingAs($f['admin'])->get(route('laporan.guru'))->assertStatus(200);
        $this->assertDatabaseHas('laporan_aktivitas', [
            'jenis_laporan' => 'Laporan Data Guru',
            'tipe_aktivitas' => 'preview',
        ]);

        // PB-02: Perkembangan\Show merender detail dengan siswaKelasId
        $obs = PerkembanganSiswa::create([
            'siswa_id' => $f['siswaA']->id,
            'siswa_kelas_id' => $f['siswaKelasA']->id,
            'guru_id' => $f['guruA']->id,
            'tanggal' => '2026-09-03',
            'aspek_perkembangan' => 'Motorik Halus',
            'catatan' => 'Mampu menggunting mengikuti garis lengkung dengan rapi.',
            'status_bagikan' => 'sudah_dibagikan',
        ]);

        $this->actingAs($f['guruUserA'])
            ->get(route('perkembangan.show', $obs))
            ->assertStatus(200)
            ->assertSee('Motorik Halus');
    }

    public function test_new_features_f32_jadwal_promosi_kategori_audit_and_f33_settings(): void
    {
        $f = $this->createAcademicFixture();

        // 1. F-32 Jadwal CRUD & sync ke WaliJadwal
        Livewire::actingAs($f['guruUserA'])
            ->test(JadwalIndex::class)
            ->call('openCreateModal')
            ->set('kegiatan', 'Manasik Haji Cilik')
            ->set('kategori', 'keagamaan')
            ->set('tanggal', '2026-10-10')
            ->set('kelasId', (string) $f['kelasA']->id)
            ->set('isPublished', true)
            ->call('save')
            ->assertHasNoErrors();

        $waliUser = User::factory()->create(['role' => 'wali_murid', 'account_status' => 'active', 'email_verified_at' => now()]);
        $wali = Wali::create(['user_id' => $waliUser->id, 'nama' => 'Wali Jadwal', 'verification_status' => 'verified']);
        $wali->allSiswaLinks()->attach($f['siswaA']->id, [
            'hubungan' => 'Ayah',
            'status' => 'terverifikasi',
            'verified_at' => now(),
        ]);

        Livewire::actingAs($waliUser)
            ->test(WaliJadwal::class)
            ->assertSee('Manasik Haji Cilik');

        // 2. Kelas\Promosi: pindahkan siswaA dari Kelas A -> Kelas B sambil mempertahankan SiswaKelas lama
        Livewire::actingAs($f['admin'])
            ->test(Promosi::class)
            ->set('sourceKelasId', (string) $f['kelasA']->id)
            ->set('mode', 'naik_kelas')
            ->set('targetKelasId', (string) $f['kelasB']->id)
            ->set('selectedSiswaIds', [(string) $f['siswaA']->id])
            ->call('executePromotion')
            ->assertHasNoErrors();

        $this->assertSame($f['kelasB']->id, $f['siswaA']->fresh()->kelas_id);
        $this->assertDatabaseHas('siswa_kelas', ['siswa_id' => $f['siswaA']->id, 'kelas_id' => $f['kelasA']->id]);
        $this->assertDatabaseHas('siswa_kelas', ['siswa_id' => $f['siswaA']->id, 'kelas_id' => $f['kelasB']->id, 'status' => 'aktif']);

        // 3. KategoriKegiatan CRUD & proteksi hapus jika masih punya kegiatan
        Livewire::actingAs($f['admin'])
            ->test(KategoriIndex::class)
            ->call('openCreateModal')
            ->set('namaKategori', 'Sains & Eksplorasi')
            ->set('urutan', 3)
            ->call('save')
            ->assertHasNoErrors();

        $kat = KategoriKegiatan::where('nama_kategori', 'Sains & Eksplorasi')->firstOrFail();
        Kegiatan::create([
            'kategori_kegiatan_id' => $kat->id,
            'kelas_id' => $f['kelasB']->id,
            'tahun_ajaran_id' => $f['ta']->id,
            'semester' => '1',
            'nama_kegiatan' => 'Mengamati Kecambah',
            'status' => 'aktif',
        ]);

        Livewire::actingAs($f['admin'])
            ->test(KategoriIndex::class)
            ->call('deleteKategori', $kat->id);
        $this->assertModelExists($kat);

        // 4. AuditMonitor menampilkan log & basename backup secara aman lintas OS (Windows, Linux, UNC)
        BackupLog::create([
            'jenis' => 'database',
            'status' => 'success',
            'started_at' => now(),
            'file_path' => 'C:\\secret\\backups\\backup_tkit_2026.sql',
            'file_size' => 2048,
        ]);
        BackupLog::create([
            'jenis' => 'database',
            'status' => 'success',
            'started_at' => now(),
            'file_path' => '/var/www/tkit/storage/app/backups/backup_linux_2026.sql',
            'file_size' => 4096,
        ]);
        BackupLog::create([
            'jenis' => 'database',
            'status' => 'success',
            'started_at' => now(),
            'file_path' => '\\\\nas01\\private-backups\\nightly\\backup_unc_2026.sql',
            'file_size' => 1024,
        ]);
        \App\Models\AuditLog::log(
            'system_check',
            'backup_logs',
            null,
            'Aktivitas Normal 2026/2027 path C:\\secret\\backups\\x.sql dan /var/www/tkit/storage/app/backups/y.sql serta \\\\nas01\\private-backups\\z.sql',
            $f['admin']->id
        );

        $auditComponent = Livewire::actingAs($f['admin'])
            ->test(AuditMonitor::class)
            ->assertSee('backup_tkit_2026.sql')
            ->assertSee('backup_linux_2026.sql')
            ->assertSee('backup_unc_2026.sql')
            ->assertSee('Aktivitas Normal 2026/2027')
            ->assertDontSee('C:\\secret\\backups')
            ->assertDontSee('/var/www/tkit')
            ->assertDontSee('storage/app/backups')
            ->assertDontSee('nas01');

        $payloadJson = json_encode([
            'snapshot' => $auditComponent->snapshot,
            'effects' => $auditComponent->effects,
        ]) ?: '';
        $this->assertStringNotContainsString('C:\\secret\\backups', $payloadJson);
        $this->assertStringNotContainsString('C:\\\\secret\\\\backups', $payloadJson);
        $this->assertStringNotContainsString('/var/www/tkit', $payloadJson);
        $this->assertStringNotContainsString('nas01', $payloadJson);

        $this->actingAs($f['admin'])
            ->get(route('system.audit'))
            ->assertOk()
            ->assertSee('backup_tkit_2026.sql')
            ->assertSee('backup_linux_2026.sql')
            ->assertSee('backup_unc_2026.sql')
            ->assertDontSee('C:\\secret\\backups')
            ->assertDontSee('/var/www/tkit')
            ->assertDontSee('nas01');

        // 5. F-33 Settings: menyimpan identitas & melaporkan status mailer secara jujur (array/log)
        Livewire::actingAs($f['admin'])
            ->test(SettingsIndex::class)
            ->set('schoolName', 'TKIT Al-Kautsar Bekasi')
            ->set('schoolCity', 'Kabupaten Bekasi')
            ->call('saveSchoolIdentity')
            ->assertHasNoErrors()
            ->call('testConnection')
            ->assertSet('testLevel', 'info');

        $this->assertSame('TKIT Al-Kautsar Bekasi', SchoolSetting::getValue('school_name'));
    }
}
