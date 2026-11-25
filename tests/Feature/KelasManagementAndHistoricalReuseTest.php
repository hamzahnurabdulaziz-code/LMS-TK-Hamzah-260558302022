<?php

namespace Tests\Feature;

use App\Livewire\Kelas\Index as KelasIndex;
use App\Livewire\Pengumuman\Create as PengumumanCreate;
use App\Models\Guru;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\PenilaianSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KelasManagementAndHistoricalReuseTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $guruUser;
    protected Guru $guru;
    protected TahunAjaran $activeTa;
    protected TahunAjaran $oldTa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activeTa = TahunAjaran::create([
            'nama' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);

        $this->oldTa = TahunAjaran::create([
            'nama' => '2025/2026',
            'status' => 'arsip',
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2026-06-30',
        ]);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@tkit-alkautsar.sch.id',
            'role' => 'admin',
        ]);

        $this->guruUser = User::factory()->create([
            'name' => 'Ustadzah Siti Fatimah',
            'email' => 'fatimah@tkit-alkautsar.sch.id',
            'role' => 'guru',
        ]);

        $this->guru = Guru::create([
            'user_id' => $this->guruUser->id,
            'nip' => '199001012020012001',
            'nama_lengkap' => 'Ustadzah Siti Fatimah, S.Pd.I',
            'jenis_kelamin' => 'P',
            'email' => $this->guruUser->email,
            'status' => 'aktif',
            'is_active' => true,
        ]);
    }

    public function test_01_classes_from_screenshot_sync_and_can_be_targeted_in_announcements(): void
    {
        // 4 Classes from screenshot
        $k1 = Kelas::create([
            'nama_kelas' => 'TK-A Ar-Rahman',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
            'wali_kelas_id' => $this->guru->id,
        ]);

        $k2 = Kelas::create([
            'nama_kelas' => 'TK-A Ar-Rahim',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
        ]);

        $k3 = Kelas::create([
            'nama_kelas' => 'TK-B Al-Fatih',
            'tingkat' => 'TK-B',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
        ]);

        $k4 = Kelas::create([
            'nama_kelas' => 'TK-B Al-Ikhlas',
            'tingkat' => 'TK-B',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
        ]);

        $this->actingAs($this->adminUser);

        // Test targeting Semua Kelas in PengumumanCreate
        Livewire::test(PengumumanCreate::class)
            ->set('judul', 'Pengumuman Seluruh Kelas TKIT')
            ->set('isi', 'Informasi resmi untuk seluruh santri dan wali murid TKIT Al-Kautsar.')
            ->set('kategori', 'Umum')
            ->set('target', 'Semua Kelas')
            ->call('publish')
            ->assertRedirect(route('pengumuman.index'));

        $pengumuman = \App\Models\Pengumuman::latest()->first();
        $this->assertNotNull($pengumuman);
        $this->assertCount(4, $pengumuman->kelasTargets);
        $this->assertTrue($pengumuman->kelasTargets->contains($k1));
        $this->assertTrue($pengumuman->kelasTargets->contains($k2));
        $this->assertTrue($pengumuman->kelasTargets->contains($k3));
        $this->assertTrue($pengumuman->kelasTargets->contains($k4));
    }

    public function test_02_create_new_class_modal_from_pengumuman_create_preserves_form_inputs(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(PengumumanCreate::class)
            ->set('judul', 'Pengumuman Penting Pekan Ini')
            ->set('isi', 'Mohon seluruh wali murid memperhatikan pengumuman ini.')
            ->set('kategori', 'Kegiatan')
            ->set('target', 'Kelas Tertentu')
            // Open modal and fill new class data
            ->call('openTambahKelasModal')
            ->set('newKelasNama', 'TK-A Al-Kautsar Rombel 3')
            ->set('newKelasTingkat', 'TK-A')
            ->set('newKelasKapasitas', 22)
            ->set('newKelasDeskripsi', 'Rombel tambahan tahun ajaran baru')
            ->call('saveNewKelas')
            ->assertSet('showTambahKelasModal', false)
            // Assert announcement fields are preserved
            ->assertSet('judul', 'Pengumuman Penting Pekan Ini')
            ->assertSet('isi', 'Mohon seluruh wali murid memperhatikan pengumuman ini.')
            ->assertSet('kategori', 'Kegiatan');

        $newKelas = Kelas::where('nama_kelas', 'TK-A Al-Kautsar Rombel 3')->first();
        $this->assertNotNull($newKelas);
        $this->assertEquals('TK-A', $newKelas->tingkat);
        $this->assertEquals(22, $newKelas->kapasitas);
        $this->assertEquals('aktif', $newKelas->status);
        $this->assertEquals($this->activeTa->id, $newKelas->tahun_ajaran_id);
    }

    public function test_03_reuse_historical_class_name_creates_new_instance_without_altering_old_record(): void
    {
        // Historical class from previous academic year 2025/2026
        $oldKelas = Kelas::create([
            'nama_kelas' => 'TK-B Umar Bin Khattab',
            'tingkat' => 'TK-B',
            'kapasitas' => 20,
            'status' => 'nonaktif',
            'tahun_ajaran_id' => $this->oldTa->id,
            'tahun_ajaran' => $this->oldTa->nama,
            'deskripsi' => 'Rombel tahun ajaran lalu',
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(PengumumanCreate::class)
            ->set('target', 'Kelas Tertentu')
            ->call('openGunakanKelasLamaModal')
            ->call('useOldKelas', $oldKelas->id)
            ->assertSet('showGunakanKelasLamaModal', false);

        // Verify the old class record is unchanged
        $oldKelasFresh = $oldKelas->fresh();
        $this->assertEquals($this->oldTa->id, $oldKelasFresh->tahun_ajaran_id);
        $this->assertEquals('2025/2026', $oldKelasFresh->tahun_ajaran);

        // Verify the newly created class for active academic year
        $newActiveKelas = Kelas::where('nama_kelas', 'TK-B Umar Bin Khattab')
            ->where('tahun_ajaran_id', $this->activeTa->id)
            ->first();

        $this->assertNotNull($newActiveKelas);
        $this->assertNotEquals($oldKelas->id, $newActiveKelas->id);
        $this->assertEquals('aktif', $newActiveKelas->status);
        $this->assertEquals('TK-B', $newActiveKelas->tingkat);
    }

    public function test_04_kelas_index_livewire_modal_create_and_reuse(): void
    {
        $this->actingAs($this->adminUser);

        // Test modal create on Kelas\Index
        Livewire::test(KelasIndex::class)
            ->call('openTambahModal')
            ->set('newKelasNama', 'TK-A Bilal Bin Rabah')
            ->set('newKelasTingkat', 'TK-A')
            ->set('newKelasKapasitas', 18)
            ->set('newKelasStatus', 'aktif')
            ->call('saveKelas')
            ->assertSet('showTambahModal', false);

        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => 'TK-A Bilal Bin Rabah',
            'tingkat' => 'TK-A',
            'kapasitas' => 18,
            'tahun_ajaran_id' => $this->activeTa->id,
        ]);
    }

    public function test_05_safe_deletion_rejects_class_with_students_or_historical_records(): void
    {
        $this->actingAs($this->adminUser);

        $kelasProtected = Kelas::create([
            'nama_kelas' => 'TK-A Ali Bin Abi Thalib',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
        ]);

        $waliUser = User::factory()->create(['role' => 'wali']);
        $wali = \App\Models\Wali::create([
            'user_id' => $waliUser->id,
            'nama' => 'Wali Santri Ali',
            'no_hp' => '081234567899',
        ]);

        // Attach student to class
        $siswa = Siswa::create([
            'nis' => '10011',
            'nisn' => '0011223344',
            'nama_lengkap' => 'Santri Muhammad',
            'kelas_id' => $kelasProtected->id,
            'wali_id' => $wali->id,
            'status' => 'aktif',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2021-01-01',
        ]);

        // Attempt deletion of protected class
        Livewire::test(KelasIndex::class)
            ->call('delete', $kelasProtected->id)
            ->assertSee('Gagal menghapus kelas');

        // Class must still exist in DB
        $this->assertDatabaseHas('kelas', ['id' => $kelasProtected->id]);

        // Now test empty class deletion
        $kelasEmpty = Kelas::create([
            'nama_kelas' => 'TK-A Utsman Kosong',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
        ]);

        Livewire::test(KelasIndex::class)
            ->call('delete', $kelasEmpty->id)
            ->assertSee('berhasil dihapus');

        $this->assertDatabaseMissing('kelas', ['id' => $kelasEmpty->id]);
    }
}
