<?php

namespace Tests\Feature;

use App\Livewire\Kegiatan\Create as KegiatanCreate;
use App\Livewire\Kegiatan\Index as KegiatanIndex;
use App\Livewire\Pengumuman\Create as PengumumanCreate;
use App\Livewire\WaliMurid\SuratIzinAi;
use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\PenilaianSiswa;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class MysqlProductionReadinessAndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_01_active_test_driver_is_mysql_and_isolated_from_school_db(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('sistem_informasi_tkit_testing', DB::connection()->getDatabaseName());
        $this->assertNotSame('sistem_informasi_tkit', DB::connection()->getDatabaseName());
    }

    public function test_02_livewire_kegiatan_create_and_index_filter_work_on_mysql(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $kategori = KategoriKegiatan::firstOrFail();
        $kelas = Kelas::firstOrFail();
        $ta = TahunAjaran::active() ?? TahunAjaran::firstOrFail();

        $this->actingAs($guruUser);

        Livewire::test(KegiatanCreate::class)
            ->set('namaKegiatan', 'Sentra Sains Air dan Udara')
            ->set('kategoriKegiatanId', (string) $kategori->id)
            ->set('kelasId', (string) $kelas->id)
            ->set('tahunAjaranId', (string) $ta->id)
            ->set('semester', '1')
            ->set('status', 'aktif')
            ->set('deskripsi', 'Eksperimen terapung dan tenggelam santri TKIT')
            ->call('save')
            ->assertRedirect(route('kegiatan.index'));

        $this->assertDatabaseHas('kegiatans', [
            'nama_kegiatan' => 'Sentra Sains Air dan Udara',
            'guru_id' => $guruUser->guru->id,
            'kategori_kegiatan_id' => $kategori->id,
            'kelas_id' => $kelas->id,
        ]);

        Livewire::test(KegiatanIndex::class)
            ->set('kategoriId', (string) $kategori->id)
            ->set('search', 'Sentra Sains')
            ->assertStatus(200)
            ->assertSee('Sentra Sains Air dan Udara');
    }

    public function test_03_end_to_end_guru_kelas_siswa_absensi_penilaian_rapor_and_audit_log(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $ta = TahunAjaran::active() ?? TahunAjaran::firstOrFail();
        $kelas = Kelas::where('wali_kelas_id', $guruUser->guru->id)->first() ?? Kelas::firstOrFail();

        // Buat siswa dengan format jenis_kelamin lengkap untuk menguji kompatibilitas strict mode MySQL
        $siswa = Siswa::create([
            'nis' => 'TKIT-E2E-2026',
            'nama_lengkap' => 'Ahmad Zaki Al-Kautsar',
            'jenis_kelamin' => 'Laki-laki',
            'kelas_id' => $kelas->id,
            'kelas' => $kelas->nama_kelas,
            'tahun_ajaran' => $ta->nama,
            'status' => 'aktif',
        ]);
        $this->assertSame('L', $siswa->jenis_kelamin);

        // Catat absensi harian (Hadir, Sakit, Izin, Alpa)
        Absensi::updateOrCreate(['siswa_id' => $siswa->id, 'tanggal' => '2026-10-10'], ['status_hadir' => 'hadir']);
        Absensi::updateOrCreate(['siswa_id' => $siswa->id, 'tanggal' => '2026-10-11'], ['status_hadir' => 'sakit']);
        Absensi::updateOrCreate(['siswa_id' => $siswa->id, 'tanggal' => '2026-10-12'], ['status_hadir' => 'izin']);

        // Catat kegiatan & penilaian skala BB, MB, BSH, BSB
        $kategori = KategoriKegiatan::firstOrFail();
        $kegiatan = Kegiatan::create([
            'guru_id' => $guruUser->guru->id,
            'kategori_kegiatan_id' => $kategori->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
            'nama_kegiatan' => 'Tahfidz Surat Al-Kautsar',
            'status' => 'aktif',
        ]);

        PenilaianSiswa::create([
            'siswa_id' => $siswa->id,
            'kegiatan_id' => $kegiatan->id,
            'guru_id' => $guruUser->guru->id,
            'tanggal_penilaian' => '2026-10-15',
            'skala_capaian' => 'BSB',
            'catatan_guru' => 'Makhraj fasih dan lancar menghafal Surat Al-Kautsar.',
            'status' => 'final',
        ]);

        // Generate Rapor
        $this->actingAs($guruUser)->post(route('rapor.generate'), [
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => '1',
        ])->assertRedirect();

        $rapor = RaporSiswa::where('siswa_id', $siswa->id)->firstOrFail();

        // Uji ReportService & AuditLog description alias persistence di MySQL
        /** @var ReportService $reportService */
        $reportService = app(ReportService::class);
        $reportService->updateRapor($rapor, ['catatan_wali_kelas' => 'Alhamdulillah ananda berkembang optimal.'], $guruUser);

        $audit = AuditLog::where('aksi', 'update_rapor')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertStringContainsString((string) $siswa->id, (string) $audit->keterangan);
    }

    public function test_04_end_to_end_pengumuman_wali_murid_surat_izin_and_demo_login_production_guard(): void
    {
        $guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();
        $wali = Wali::where('user_id', $waliUser->id)->firstOrFail();
        $anak = $wali->siswas()->firstOrFail();
        $ta = TahunAjaran::active() ?? TahunAjaran::firstOrFail();

        // Guru memublikasikan pengumuman Semua Kelas
        $this->actingAs($guruUser);
        Livewire::test(PengumumanCreate::class)
            ->set('judul', 'Edaran Kegiatan Pekan Muharram TKIT Al-Kautsar')
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $ta->id)
            ->set('tanggalPublish', now()->toDateString())
            ->set('isi', 'Assalamualaikum Ayah Bunda, mohon kehadiran ananda tepat pukul 07.30 WIB.')
            ->call('publish')
            ->assertRedirect(route('pengumuman.index'));

        $pengumuman = Pengumuman::where('judul', 'Edaran Kegiatan Pekan Muharram TKIT Al-Kautsar')->first();
        $this->assertNotNull($pengumuman);
        $this->assertGreaterThan(0, Notifikasi::where('pengumuman_id', $pengumuman->id)->count());

        // Wali Murid mengirim Surat Izin AI -> tercatat ke Absensi
        $tglIzin = now()->addDay()->toDateString();
        $this->actingAs($waliUser);
        Livewire::test(SuratIzinAi::class)
            ->set('siswa_id', $anak->id)
            ->set('tanggal', $tglIzin)
            ->set('status_hadir', 'izin')
            ->set('alasan', 'Menghadiri acara keluarga di luar kota bersama orang tua')
            ->call('buatDrafAi')
            ->call('kirimSurat');

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $anak->id,
            'status_hadir' => 'izin',
        ]);

        // Pastikan demo-login tertutup rapat (404) pada environment production
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $this->get('/demo-login/admin')->assertNotFound();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
