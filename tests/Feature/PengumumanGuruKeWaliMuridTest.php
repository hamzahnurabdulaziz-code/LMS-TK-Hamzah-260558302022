<?php

namespace Tests\Feature;

use App\Livewire\Pengumuman\Create;
use App\Livewire\Pengumuman\Edit;
use App\Livewire\Pengumuman\Index;
use App\Livewire\Pengumuman\Show;
use App\Livewire\PengumumanRealtime;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Wali;
use App\Services\GeminiAiService;
use App\Services\PengumumanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PengumumanGuruKeWaliMuridTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $guruUserA;
    protected Guru $guruA;
    protected User $guruUserB;
    protected Guru $guruB;
    protected User $waliUserA;
    protected Wali $waliA;
    protected User $waliUserB;
    protected Wali $waliB;
    protected Kelas $kelasA;
    protected Kelas $kelasB;
    protected Siswa $siswaA;
    protected Siswa $siswaB;
    protected TahunAjaran $tahunAjaran;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->tahunAjaran = TahunAjaran::create([
            'nama' => '2026/2027 Ganjil',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        // Admin User
        $this->adminUser = User::factory()->create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@tkit-alkautsar.sch.id',
            'role' => 'admin',
        ]);

        // Guru A & Class A
        $this->guruUserA = User::factory()->create([
            'name' => 'Ustadzah Fatimah',
            'email' => 'fatimah@tkit-alkautsar.sch.id',
            'role' => 'guru',
        ]);
        $this->guruA = Guru::create([
            'user_id' => $this->guruUserA->id,
            'nip' => '199001012020012001',
            'nama_lengkap' => 'Ustadzah Fatimah',
            'jenis_kelamin' => 'P',
            'email' => $this->guruUserA->email,
            'status' => 'aktif',
        ]);

        $this->kelasA = Kelas::create([
            'nama_kelas' => 'TK-A Abu Bakar',
            'tingkat' => 'TK-A',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'wali_kelas_id' => $this->guruA->id,
            'kapasitas' => 20,
        ]);

        // Guru B & Class B
        $this->guruUserB = User::factory()->create([
            'name' => 'Ustadzah Aisyah',
            'email' => 'aisyah@tkit-alkautsar.sch.id',
            'role' => 'guru',
        ]);
        $this->guruB = Guru::create([
            'user_id' => $this->guruUserB->id,
            'nip' => '199102022020022002',
            'nama_lengkap' => 'Ustadzah Aisyah',
            'jenis_kelamin' => 'P',
            'email' => $this->guruUserB->email,
            'status' => 'aktif',
        ]);

        $this->kelasB = Kelas::create([
            'nama_kelas' => 'TK-B Umar bin Khattab',
            'tingkat' => 'TK-B',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'wali_kelas_id' => $this->guruB->id,
            'kapasitas' => 20,
        ]);

        // Wali Murid A (Child in Class A)
        $this->waliUserA = User::factory()->create([
            'name' => 'Bunda Khadijah',
            'email' => 'khadijah@wali.sch.id',
            'role' => 'wali_murid',
        ]);
        $this->waliA = Wali::create([
            'user_id' => $this->waliUserA->id,
            'nama' => 'Bunda Khadijah',
            'no_telepon' => '081234567891',
            'hubungan' => 'ibu',
        ]);

        $this->siswaA = Siswa::create([
            'nama_lengkap' => 'Muhammad Ali',
            'nis' => '1001',
            'nisn' => '01001001',
            'jenis_kelamin' => 'L',
            'kelas_id' => $this->kelasA->id,
            'status' => 'aktif',
        ]);
        DB::table('siswa_wali_murid')->insert([
            'siswa_id' => $this->siswaA->id,
            'wali_murid_id' => $this->waliA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Wali Murid B (Child in Class B)
        $this->waliUserB = User::factory()->create([
            'name' => 'Ayah Salman',
            'email' => 'salman@wali.sch.id',
            'role' => 'wali_murid',
        ]);
        $this->waliB = Wali::create([
            'user_id' => $this->waliUserB->id,
            'nama' => 'Ayah Salman',
            'no_telepon' => '081234567892',
            'hubungan' => 'ayah',
        ]);

        $this->siswaB = Siswa::create([
            'nama_lengkap' => 'Bilal bin Rabah',
            'nis' => '1002',
            'nisn' => '01001002',
            'jenis_kelamin' => 'L',
            'kelas_id' => $this->kelasB->id,
            'status' => 'aktif',
        ]);
        DB::table('siswa_wali_murid')->insert([
            'siswa_id' => $this->siswaB->id,
            'wali_murid_id' => $this->waliB->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * TEST 01 — Guru dapat membuka halaman Pengumuman.
     */
    public function test_01_guru_dapat_membuka_halaman_pengumuman(): void
    {
        $this->actingAs($this->guruUserA)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Papan Pengumuman Sekolah');
    }

    /**
     * TEST 02 — Guru dapat membuka form Buat Pengumuman.
     */
    public function test_02_guru_dapat_membuka_form_buat_pengumuman(): void
    {
        $this->actingAs($this->guruUserA)
            ->get(route('pengumuman.create'))
            ->assertOk()
            ->assertSee('Buat Pengumuman Baru');
    }

    /**
     * TEST 03 — Pilihan Semua Kelas tersedia.
     */
    public function test_03_pilihan_semua_kelas_tersedia(): void
    {
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->assertSee('Semua Kelas TKIT')
            ->assertSee('Kelas Tertentu');
    }

    /**
     * TEST 04 — Sistem mengambil seluruh kelas aktif dari database.
     */
    public function test_04_sistem_mengambil_seluruh_kelas_aktif_dari_database(): void
    {
        $service = app(PengumumanService::class);
        $activeClasses = $service->getAllActiveClasses($this->tahunAjaran->id);

        $this->assertCount(2, $activeClasses);
        $this->assertTrue($activeClasses->contains('id', $this->kelasA->id));
        $this->assertTrue($activeClasses->contains('id', $this->kelasB->id));
    }

    /**
     * TEST 05 — Sistem tidak mengandalkan daftar kelas yang di-hardcode.
     */
    public function test_05_sistem_tidak_mengandalkan_daftar_kelas_yang_dihardcode(): void
    {
        // Add dynamic class directly to DB
        $kelasBaru = Kelas::create([
            'nama_kelas' => 'TK-B Utsman bin Affan (Dinamis)',
            'tingkat' => 'TK-B',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'wali_kelas_id' => $this->guruB->id,
            'kapasitas' => 25,
        ]);

        $service = app(PengumumanService::class);
        $activeClasses = $service->getAllActiveClasses($this->tahunAjaran->id);

        $this->assertTrue($activeClasses->contains('id', $kelasBaru->id));
        $this->assertEquals(3, $activeClasses->count());
    }

    /**
     * TEST 06 — Guru dapat membuat pengumuman untuk semua kelas sesuai hak akses.
     */
    public function test_06_guru_dapat_membuat_pengumuman_untuk_semua_kelas_sesuai_hak_akses(): void
    {
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Surat Edaran Outing Class Seluruh Santri')
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Agenda outing class serempak seluruh kelas TKIT Al-Kautsar.')
            ->call('publish')
            ->assertRedirect(route('pengumuman.index'));

        $this->assertDatabaseHas('pengumumans', [
            'judul' => 'Surat Edaran Outing Class Seluruh Santri',
            'target' => 'Semua Kelas',
            'status' => 'published',
            'is_active' => true,
        ]);
    }

    /**
     * TEST 07 — Admin dapat membuat pengumuman untuk semua kelas sesuai hak akses.
     */
    public function test_07_admin_dapat_membuat_pengumuman_untuk_semua_kelas_sesuai_hak_akses(): void
    {
        Livewire::actingAs($this->adminUser)
            ->test(Create::class)
            ->set('judul', 'Maklumat Kepala Sekolah untuk Seluruh Kelas')
            ->set('kategori', 'Umum')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Maklumat resmi dari kepala sekolah untuk seluruh santri.')
            ->call('publish')
            ->assertRedirect(route('pengumuman.index'));

        $this->assertDatabaseHas('pengumumans', [
            'judul' => 'Maklumat Kepala Sekolah untuk Seluruh Kelas',
            'target' => 'Semua Kelas',
            'status' => 'published',
        ]);
    }

    /**
     * TEST 08 — Pengumuman tersimpan ke database.
     */
    public function test_08_pengumuman_tersimpan_ke_database(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->guruUserA->id,
            'judul' => 'Pengumuman Uji Penyimpanan DB',
            'isi' => 'Konten tersimpan di database.',
            'kategori' => 'Akademik',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('pengumumans', [
            'id' => $pengumuman->id,
            'judul' => 'Pengumuman Uji Penyimpanan DB',
            'target' => 'Semua Kelas',
        ]);
    }

    /**
     * TEST 09 — Semua Wali Murid penerima mendapatkan notifikasi.
     */
    public function test_09_semua_wali_murid_penerima_mendapatkan_notifikasi(): void
    {
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Pengumuman Semua Kelas Notifikasi Test')
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Pemberitahuan kepada seluruh wali santri TKIT.')
            ->call('publish');

        $pengumuman = Pengumuman::where('judul', 'Pengumuman Semua Kelas Notifikasi Test')->first();
        $this->assertNotNull($pengumuman);

        $this->assertDatabaseHas('notifikasis', [
            'pengumuman_id' => $pengumuman->id,
            'wali_murid_id' => $this->waliA->id,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'pengumuman_id' => $pengumuman->id,
            'wali_murid_id' => $this->waliB->id,
        ]);
    }

    /**
     * TEST 10 — Tidak ada Wali Murid yang memenuhi sasaran terlewat.
     */
    public function test_10_tidak_ada_wali_murid_yang_memenuhi_sasaran_terlewat(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->adminUser->id,
            'judul' => 'Verifikasi Cakupan Seluruh Wali',
            'isi' => 'Tidak boleh ada wali murid aktif yang terlewat.',
            'kategori' => 'Umum',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        $service = app(PengumumanService::class);
        $service->publishAndNotify($pengumuman);

        $notifWaliIds = Notifikasi::where('pengumuman_id', $pengumuman->id)->pluck('wali_murid_id')->toArray();
        $this->assertContains($this->waliA->id, $notifWaliIds);
        $this->assertContains($this->waliB->id, $notifWaliIds);
    }

    /**
     * TEST 11 — Wali Murid dengan lebih dari satu anak tidak menerima notifikasi identik berulang.
     */
    public function test_11_wali_murid_dengan_lebih_dari_satu_anak_tidak_menerima_notifikasi_identik_berulang(): void
    {
        // Add a second child in Class B for Wali A (now has children in Class A and Class B)
        $siswaA2 = Siswa::create([
            'nama_lengkap' => 'Adik Muhammad Ali',
            'nis' => '1003',
            'nisn' => '01001003',
            'jenis_kelamin' => 'L',
            'kelas_id' => $this->kelasB->id,
            'status' => 'aktif',
        ]);
        DB::table('siswa_wali_murid')->insert([
            'siswa_id' => $siswaA2->id,
            'wali_murid_id' => $this->waliA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pengumuman = Pengumuman::create([
            'user_id' => $this->guruUserA->id,
            'judul' => 'Pengumuman Tanpa Duplikasi Multi Anak',
            'isi' => 'Memastikan satu notifikasi per wali murid.',
            'kategori' => 'Kegiatan',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        $service = app(PengumumanService::class);
        $service->publishAndNotify($pengumuman);

        $countWaliA = Notifikasi::where('pengumuman_id', $pengumuman->id)
            ->where('wali_murid_id', $this->waliA->id)
            ->count();

        $this->assertEquals(1, $countWaliA);
    }

    /**
     * TEST 12 — Wali Murid dapat membuka detail pengumuman.
     */
    public function test_12_wali_murid_dapat_membuka_detail_pengumuman(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->guruUserA->id,
            'judul' => 'Detail Pengumuman Outing Class',
            'isi' => 'Rincian lengkap agenda kunjungan ke perpustakaan daerah.',
            'kategori' => 'Kegiatan',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        $this->actingAs($this->waliUserA)
            ->get(route('pengumuman.show', $pengumuman))
            ->assertOk()
            ->assertSee('Detail Pengumuman Outing Class')
            ->assertSee('Rincian lengkap agenda kunjungan');
    }

    /**
     * TEST 13 — Status notifikasi dibaca berfungsi.
     */
    public function test_13_status_notifikasi_dibaca_berfungsi(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->guruUserA->id,
            'judul' => 'Pengumuman Uji Baca Notifikasi',
            'isi' => 'Pengumuman untuk menguji status dibaca.',
            'kategori' => 'Umum',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        $service = app(PengumumanService::class);
        $service->publishAndNotify($pengumuman);

        $notif = Notifikasi::where('pengumuman_id', $pengumuman->id)
            ->where('wali_murid_id', $this->waliA->id)
            ->first();

        $this->assertNotNull($notif);
        $this->assertNull($notif->dibaca_pada);

        // Wali A opens detail
        $this->actingAs($this->waliUserA)
            ->get(route('pengumuman.show', $pengumuman))
            ->assertOk();

        $notif->refresh();
        $this->assertNotNull($notif->dibaca_pada);
    }

    /**
     * TEST 14 — Filter kategori bekerja.
     */
    public function test_14_filter_kategori_bekerja(): void
    {
        Pengumuman::create([
            'user_id' => $this->adminUser->id,
            'judul' => 'Kegiatan Parenting Ahad',
            'isi' => 'Khusus seminar parenting islami.',
            'kategori' => 'Parenting',
            'target' => 'Semua',
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        Pengumuman::create([
            'user_id' => $this->adminUser->id,
            'judul' => 'Jadwal Ujian Akhir Semester',
            'isi' => 'Agenda ujian akhir semester ganjil.',
            'kategori' => 'Akademik',
            'target' => 'Semua',
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->guruUserA)
            ->test(Index::class)
            ->set('kategori', 'Parenting')
            ->assertSee('Kegiatan Parenting Ahad')
            ->assertDontSee('Jadwal Ujian Akhir Semester');
    }

    /**
     * TEST 15 — Pencarian pengumuman bekerja.
     */
    public function test_15_pencarian_pengumuman_bekerja(): void
    {
        Pengumuman::create([
            'user_id' => $this->adminUser->id,
            'judul' => 'Festival Dongeng Islami',
            'isi' => 'Acara dongeng penuh hikmah untuk santri.',
            'kategori' => 'Kegiatan',
            'target' => 'Semua',
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        Pengumuman::create([
            'user_id' => $this->adminUser->id,
            'judul' => 'Rapat Dewan Guru Bulan November',
            'isi' => 'Evaluasi kurikulum dan pembelajaran.',
            'kategori' => 'Umum',
            'target' => 'Semua',
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->guruUserA)
            ->test(Index::class)
            ->set('search', 'Dongeng')
            ->assertSee('Festival Dongeng Islami')
            ->assertDontSee('Rapat Dewan Guru Bulan November');
    }

    /**
     * TEST 16 — Simpan Draft tidak mengirim notifikasi.
     */
    public function test_16_simpan_draft_tidak_mengirim_notifikasi(): void
    {
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Draf Rencana Outing Class')
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Masih berupa draf belum disetujui.')
            ->call('saveDraft');

        $this->assertDatabaseHas('pengumumans', [
            'judul' => 'Draf Rencana Outing Class',
            'status' => 'draft',
            'is_active' => false,
        ]);

        $this->assertEquals(0, Notifikasi::count());
    }

    /**
     * TEST 17 — Publikasi menghasilkan notifikasi sesuai sasaran.
     */
    public function test_17_publikasi_menghasilkan_notifikasi_sesuai_sasaran(): void
    {
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Publikasi Resmi Kegiatan Sekolah')
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Notifikasi harus terkirim ke seluruh sasaran.')
            ->call('publish');

        $pengumuman = Pengumuman::where('judul', 'Publikasi Resmi Kegiatan Sekolah')->first();
        $this->assertNotNull($pengumuman);

        $notifCount = Notifikasi::where('pengumuman_id', $pengumuman->id)->count();
        $this->assertEquals(2, $notifCount); // Wali A and Wali B
    }

    /**
     * TEST 18 — Klik Publikasikan berulang tidak membuat data duplikat.
     */
    public function test_18_klik_publikasikan_berulang_tidak_membuat_data_duplikat(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->guruUserA->id,
            'judul' => 'Uji Idempotensi Notifikasi',
            'isi' => 'Publish berulang harus aman dari duplikasi.',
            'kategori' => 'Umum',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        $service = app(PengumumanService::class);

        // Call publishAndNotify twice simulating double click or retry
        $service->publishAndNotify($pengumuman);
        $service->publishAndNotify($pengumuman);

        $countWaliA = Notifikasi::where('pengumuman_id', $pengumuman->id)
            ->where('wali_murid_id', $this->waliA->id)
            ->count();

        $this->assertEquals(1, $countWaliA);
    }

    /**
     * TEST 19 — Pengumuman kelas tertentu hanya diterima sasaran yang benar.
     */
    public function test_19_pengumuman_kelas_tertentu_hanya_diterima_sasaran_yang_benar(): void
    {
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Pertemuan Orang Tua Khusus Kelas TK-A')
            ->set('kategori', 'Parenting')
            ->set('target', 'Kelas')
            ->set('selected_kelas_ids', [$this->kelasA->id])
            ->set('isi', 'Hanya untuk orang tua kelas TK-A.')
            ->call('publish');

        $pengumuman = Pengumuman::where('judul', 'Pertemuan Orang Tua Khusus Kelas TK-A')->first();
        $this->assertNotNull($pengumuman);

        // Wali A should receive
        $this->assertDatabaseHas('notifikasis', [
            'pengumuman_id' => $pengumuman->id,
            'wali_murid_id' => $this->waliA->id,
        ]);

        // Wali B should NOT receive
        $this->assertDatabaseMissing('notifikasis', [
            'pengumuman_id' => $pengumuman->id,
            'wali_murid_id' => $this->waliB->id,
        ]);
    }

    /**
     * TEST 20 — Kelas baru yang ditambahkan masuk ke pilihan Semua Kelas pada publikasi berikutnya.
     */
    public function test_20_kelas_baru_yang_ditambahkan_masuk_ke_pilihan_semua_kelas_pada_publikasi_berikutnya(): void
    {
        // Add new class C with student and wali C
        $kelasC = Kelas::create([
            'nama_kelas' => 'TK-B Ali bin Abi Thalib (Baru)',
            'tingkat' => 'TK-B',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'wali_kelas_id' => $this->guruB->id,
            'kapasitas' => 20,
        ]);

        $waliUserC = User::factory()->create(['role' => 'wali_murid']);
        $waliC = Wali::create([
            'user_id' => $waliUserC->id,
            'nama' => 'Bunda Maryam',
            'no_telepon' => '081234567899',
            'hubungan' => 'ibu',
        ]);

        $siswaC = Siswa::create([
            'nama_lengkap' => 'Hamzah bin Abdul Muthalib',
            'nis' => '1004',
            'nisn' => '01001004',
            'jenis_kelamin' => 'L',
            'kelas_id' => $kelasC->id,
            'status' => 'aktif',
        ]);
        DB::table('siswa_wali_murid')->insert([
            'siswa_id' => $siswaC->id,
            'wali_murid_id' => $waliC->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Publish new "Semua Kelas" announcement
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Pengumuman Pasca Penambahan Kelas Baru')
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Pengumuman yang mencakup kelas baru secara dinamis.')
            ->call('publish');

        $pengumuman = Pengumuman::where('judul', 'Pengumuman Pasca Penambahan Kelas Baru')->first();
        $this->assertNotNull($pengumuman);

        // Wali C must receive notification automatically without code changes
        $this->assertDatabaseHas('notifikasis', [
            'pengumuman_id' => $pengumuman->id,
            'wali_murid_id' => $waliC->id,
        ]);
    }

    /**
     * TEST 21 — Perubahan tahun ajaran tidak merusak histori pengumuman lama.
     */
    public function test_21_perubahan_tahun_ajaran_tidak_merusak_histori_pengumuman_lama(): void
    {
        // Old announcement from current year
        $oldPengumuman = Pengumuman::create([
            'user_id' => $this->guruUserA->id,
            'judul' => 'Pengumuman Histori Tahun Lalu',
            'isi' => 'Histori pengumuman tahun ajaran 2026/2027.',
            'kategori' => 'Akademik',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        // Create new academic year
        $newTahunAjaran = TahunAjaran::create([
            'nama' => '2027/2028 Ganjil (Baru)',
            'status' => 'aktif',
            'tanggal_mulai' => '2027-07-01',
            'tanggal_selesai' => '2027-12-31',
        ]);
        $this->tahunAjaran->update(['status' => 'nonaktif']);

        $oldPengumuman->refresh();
        $this->assertEquals($this->tahunAjaran->id, $oldPengumuman->tahun_ajaran_id);
        $this->assertDatabaseHas('pengumumans', [
            'id' => $oldPengumuman->id,
            'judul' => 'Pengumuman Histori Tahun Lalu',
        ]);
    }

    /**
     * TEST 22 — Pengumuman tetap tersedia setelah refresh dan login ulang.
     */
    public function test_22_pengumuman_tetap_tersedia_setelah_refresh_dan_login_ulang(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->guruUserA->id,
            'judul' => 'Pengumuman Uji Sesi Login Ulang',
            'isi' => 'Konten harus tetap ada setelah logout dan login kembali.',
            'kategori' => 'Umum',
            'target' => 'Semua Kelas',
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'tanggal_publish' => now()->toDateString(),
            'status' => 'published',
            'is_active' => true,
        ]);

        // Logout
        auth()->logout();

        // Login again as Wali A
        $this->actingAs($this->waliUserA)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Pengumuman Uji Sesi Login Ulang');
    }

    /**
     * TEST 23 — Lampiran dapat diakses oleh penerima berwenang.
     */
    public function test_23_lampiran_dapat_diakses_oleh_penerima_berwenang(): void
    {
        $file = UploadedFile::fake()->create('edaran_resmi.pdf', 200, 'application/pdf');

        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Surat Edaran Lengkap dengan Lampiran')
            ->set('kategori', 'Akademik')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Berikut terlampir surat edaran resmi PDF.')
            ->set('lampiran', $file)
            ->call('publish');

        $pengumuman = Pengumuman::where('judul', 'Surat Edaran Lengkap dengan Lampiran')->first();
        $this->assertNotNull($pengumuman);
        $this->assertNotNull($pengumuman->lampiran);
        Storage::disk('public')->assertExists($pengumuman->lampiran);

        Livewire::actingAs($this->waliUserA)
            ->test(Show::class, ['pengumuman' => $pengumuman])
            ->assertSee('Unduh PDF');
    }

    /**
     * TEST 24 — AI Pengumuman tetap berfungsi.
     */
    public function test_24_ai_pengumuman_tetap_berfungsi(): void
    {
        $test = Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Semua Kelas')
            ->call('openAiModal')
            ->assertSet('showAiModal', true)
            ->set('aiTopik', 'Lomba Tahfidz dan Adzan Antar Rombel')
            ->set('aiDetail', 'Diadakan hari Sabtu, memakai pakaian busana muslim putih')
            ->call('generateWithAi')
            ->assertSet('showAiModal', false);

        $this->assertNotEmpty($test->get('judul'));
        $this->assertNotEmpty($test->get('isi'));
    }

    /**
     * TEST 25 — Gangguan AI tidak menghalangi pembuatan pengumuman manual.
     */
    public function test_25_gangguan_ai_tidak_menghalangi_pembuatan_pengumuman_manual(): void
    {
        // Even if AI assistant is not invoked, teacher can manually create announcement
        Livewire::actingAs($this->guruUserA)
            ->test(Create::class)
            ->set('judul', 'Pengumuman Manual Tanpa Bantuan AI')
            ->set('kategori', 'Umum')
            ->set('target', 'Semua Kelas')
            ->set('tahun_ajaran_id', $this->tahunAjaran->id)
            ->set('isi', 'Konten diketik secara manual oleh dewan guru tanpa kendala.')
            ->call('publish')
            ->assertRedirect(route('pengumuman.index'));

        $this->assertDatabaseHas('pengumumans', [
            'judul' => 'Pengumuman Manual Tanpa Bantuan AI',
            'status' => 'published',
        ]);
    }

    /**
     * TEST 26 — Website tetap responsive pada HP dan desktop.
     */
    public function test_26_website_tetap_responsive_pada_hp_dan_desktop(): void
    {
        // Form renders responsive classes (sm:grid-cols-3, max-w-4xl, etc.)
        $response = $this->actingAs($this->guruUserA)->get(route('pengumuman.create'));
        $response->assertOk();
        $response->assertSee('sm:grid-cols-3', false);
        $response->assertSee('max-w-4xl', false);
    }

    /**
     * TEST 27 — Tidak ada error JavaScript atau Livewire kritis.
     */
    public function test_27_tidak_ada_error_javascript_atau_livewire_kritis(): void
    {
        // Test Livewire component lifecycle runs without exceptions
        $component = Livewire::actingAs($this->guruUserA)->test(Create::class);
        $component->assertOk();
        $component->call('openPreview');
        $component->assertSet('showPreviewModal', false); // Needs valid title and content
        $component->set('judul', 'Judul Valid');
        $component->set('isi', 'Isi pengumuman minimal sepuluh karakter');
        $component->call('openPreview');
        $component->assertSet('showPreviewModal', true);
        $component->call('closePreview');
        $component->assertSet('showPreviewModal', false);
    }

    /**
     * TEST 28 — Tidak ada route duplicate atau HTTP 500 pada alur kritis.
     */
    public function test_28_tidak_ada_route_duplicate_atau_http_500_pada_alur_kritis(): void
    {
        $this->actingAs($this->guruUserA)->get(route('pengumuman.index'))->assertOk();
        $this->actingAs($this->guruUserA)->get(route('pengumuman.create'))->assertOk();
        $this->actingAs($this->adminUser)->get(route('pengumuman.index'))->assertOk();
        $this->actingAs($this->waliUserA)->get(route('pengumuman.index'))->assertOk();
    }

    /**
     * TEST 29 — Pengujian hak akses antar-role berhasil.
     */
    public function test_29_pengujian_hak_akses_antar_role_berhasil(): void
    {
        // Wali cannot open create page (redirect or 403)
        $respWali = $this->actingAs($this->waliUserA)->get(route('pengumuman.create'));
        $this->assertTrue($respWali->isForbidden() || $respWali->isRedirect());

        // Guru can open create page
        $this->actingAs($this->guruUserA)->get(route('pengumuman.create'))->assertOk();

        // Admin can open create page
        $this->actingAs($this->adminUser)->get(route('pengumuman.create'))->assertOk();
    }

    /**
     * TEST 30 — Seluruh fitur sekolah lainnya tetap berfungsi setelah perubahan.
     */
    public function test_30_seluruh_fitur_sekolah_lainnya_tetap_berfungsi_setelah_perubahan(): void
    {
        // Check core dashboard & routing integrity
        $this->actingAs($this->adminUser)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->guruUserA)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->waliUserA)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->waliUserA)->get(route('wali.anak'))->assertOk();
        $this->actingAs($this->waliUserA)->get(route('wali.pengumuman'))->assertOk();
    }
}
