<?php

namespace Tests\Feature;

use App\Livewire\Guru\Index as GuruIndex;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GuruDeactivationArchivingAndSafeDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $guruUser1;
    protected Guru $guru1;
    protected User $guruUser2;
    protected Guru $guru2;
    protected TahunAjaran $activeTa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activeTa = TahunAjaran::create([
            'nama' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@tkit-alkautsar.sch.id',
            'role' => 'admin',
        ]);

        $this->guruUser1 = User::factory()->create([
            'name' => 'Ustadzah Fatimah',
            'email' => 'fatimah@tkit-alkautsar.sch.id',
            'role' => 'guru',
        ]);
        $this->guru1 = Guru::create([
            'user_id' => $this->guruUser1->id,
            'nip' => '199001012020012001',
            'nama_lengkap' => 'Ustadzah Fatimah, S.Pd.I',
            'jenis_kelamin' => 'P',
            'email' => $this->guruUser1->email,
            'status' => 'aktif',
            'is_active' => true,
        ]);

        $this->guruUser2 = User::factory()->create([
            'name' => 'Ustadzah Nurul',
            'email' => 'nurul@tkit-alkautsar.sch.id',
            'role' => 'guru',
        ]);
        $this->guru2 = Guru::create([
            'user_id' => $this->guruUser2->id,
            'nip' => '199102022020022002',
            'nama_lengkap' => 'Ustadzah Nurul Hidayah, S.Pd',
            'jenis_kelamin' => 'P',
            'email' => $this->guruUser2->email,
            'status' => 'aktif',
            'is_active' => true,
        ]);
    }

    public function test_01_teacher_list_defaults_to_active_teachers(): void
    {
        // Add one inactive teacher
        $inactiveUser = User::factory()->create(['role' => 'guru']);
        $inactiveGuru = Guru::create([
            'user_id' => $inactiveUser->id,
            'nip' => '199203032020032003',
            'nama_lengkap' => 'Ustadzah Mantan Guru',
            'jenis_kelamin' => 'P',
            'email' => $inactiveUser->email,
            'status' => 'tidak_aktif',
            'is_active' => false,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(GuruIndex::class)
            ->assertSet('statusFilter', 'aktif')
            ->assertSee($this->guru1->nama_lengkap)
            ->assertSee($this->guru2->nama_lengkap)
            ->assertDontSee($inactiveGuru->nama_lengkap);
    }

    public function test_02_deactivate_teacher_updates_status_and_records_reason(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(GuruIndex::class)
            ->call('confirmDeactivate', $this->guru2->id)
            ->assertSet('showDeactivateModal', true)
            ->set('alasanNonaktif', 'Cuti melahirkan selama 3 bulan')
            ->call('deactivateGuru')
            ->assertSet('showDeactivateModal', false)
            ->assertSee('berhasil dinonaktifkan');

        $this->guru2->refresh();
        $this->assertEquals('tidak_aktif', $this->guru2->status);
        $this->assertFalse((bool) $this->guru2->is_active);
        $this->assertEquals('Cuti melahirkan selama 3 bulan', $this->guru2->alasan_nonaktif);
        $this->assertNotNull($this->guru2->tanggal_nonaktif);
    }

    public function test_03_deactivating_active_wali_kelas_requires_mitigation(): void
    {
        $kelas = Kelas::create([
            'nama_kelas' => 'TK-A Ar-Rahman',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
            'wali_kelas_id' => $this->guru1->id,
        ]);

        $this->actingAs($this->adminUser);

        // Deactivate guru1 and reassign wali to guru2
        Livewire::test(GuruIndex::class)
            ->call('confirmDeactivate', $this->guru1->id)
            ->assertSet('showDeactivateModal', true)
            ->set('alasanNonaktif', 'Pindah tugas dinas')
            ->set('replacementWaliId', $this->guru2->id)
            ->call('deactivateGuru')
            ->assertSet('showDeactivateModal', false)
            ->assertSee('berhasil dinonaktifkan');

        $kelas->refresh();
        $this->assertEquals($this->guru2->id, $kelas->wali_kelas_id);

        $this->guru1->refresh();
        $this->assertEquals('tidak_aktif', $this->guru1->status);
        $this->assertFalse((bool) $this->guru1->is_active);
    }

    public function test_04_archiving_teacher_moves_to_archive_status(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(GuruIndex::class)
            ->call('archiveGuru', $this->guru2->id)
            ->assertSee('berhasil dipindahkan ke Arsip');

        $this->guru2->refresh();
        $this->assertEquals('arsip', $this->guru2->status);
        $this->assertFalse((bool) $this->guru2->is_active);

        // Switching to 'arsip' filter should display the teacher
        Livewire::test(GuruIndex::class)
            ->set('statusFilter', 'arsip')
            ->assertSee($this->guru2->nama_lengkap)
            ->assertDontSee($this->guru1->nama_lengkap);
    }

    public function test_05_reactivate_teacher_restores_active_status(): void
    {
        $this->guru2->update([
            'status' => 'tidak_aktif',
            'is_active' => false,
            'alasan_nonaktif' => 'Istirahat medis',
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(GuruIndex::class)
            ->call('restoreGuru', $this->guru2->id)
            ->assertSee('berhasil diaktifkan kembali');

        $this->guru2->refresh();
        $this->assertEquals('aktif', $this->guru2->status);
        $this->assertTrue((bool) $this->guru2->is_active);
        $this->assertNull($this->guru2->alasan_nonaktif);
    }

    public function test_06_deactivated_teacher_session_is_invalidated_by_rolemiddleware(): void
    {
        // Deactivate guru1
        $this->guru1->update([
            'status' => 'tidak_aktif',
            'is_active' => false,
        ]);

        // Attempt accessing guru route while authenticated as inactive teacher
        $response = $this->actingAs($this->guruUser1)->get(route('absensi.index'));

        // Middleware should log out, invalidate session, and redirect to login
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_07_safe_delete_strictly_rejects_teacher_with_historical_relationships(): void
    {
        // Create an announcement authored by guru1
        Pengumuman::create([
            'user_id' => $this->guruUser1->id,
            'judul' => 'Pengumuman Penting TKIT',
            'isi' => 'Pengumuman oleh ustadzah Fatimah',
            'kategori' => 'Umum',
            'target' => 'Semua',
            'status' => 'published',
            'tanggal_publish' => now(),
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(GuruIndex::class)
            ->call('deletePermanently', $this->guru1->id)
            ->assertSee('Penghapusan ditolak');

        // Guru1 must not be deleted
        $this->assertDatabaseHas('gurus', ['id' => $this->guru1->id]);
    }

    public function test_08_safe_delete_allows_unlinked_teacher(): void
    {
        $unlinkedUser = User::factory()->create(['role' => 'guru']);
        $unlinkedGuru = Guru::create([
            'user_id' => $unlinkedUser->id,
            'nip' => '199999999999999999',
            'nama_lengkap' => 'Guru Tanpa Riwayat',
            'jenis_kelamin' => 'L',
            'email' => $unlinkedUser->email,
            'status' => 'tidak_aktif',
            'is_active' => false,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(GuruIndex::class)
            ->call('deletePermanently', $unlinkedGuru->id)
            ->assertSee('berhasil dihapus permanen');

        $this->assertDatabaseMissing('gurus', ['id' => $unlinkedGuru->id]);
    }

    public function test_09_quick_stat_cards_count_accurately(): void
    {
        // guru1 is active and has 1 class
        Kelas::create([
            'nama_kelas' => 'TK-A Ar-Rahman',
            'tingkat' => 'TK-A',
            'kapasitas' => 20,
            'status' => 'aktif',
            'tahun_ajaran_id' => $this->activeTa->id,
            'tahun_ajaran' => $this->activeTa->nama,
            'wali_kelas_id' => $this->guru1->id,
        ]);

        // guru2 is inactive
        $this->guru2->update(['status' => 'tidak_aktif', 'is_active' => false]);

        // create 1 archived teacher
        $archivedUser = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $archivedUser->id,
            'nip' => '198888888888888888',
            'nama_lengkap' => 'Guru Sudah Pensiun',
            'jenis_kelamin' => 'P',
            'email' => $archivedUser->email,
            'status' => 'arsip',
            'is_active' => false,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(GuruIndex::class)
            ->assertViewHas('totalGurus', 3)
            ->assertViewHas('totalAktif', 1)
            ->assertViewHas('totalTidakAktif', 1)
            ->assertViewHas('totalArsip', 1)
            ->assertViewHas('totalWaliKelas', 1);
    }
}
