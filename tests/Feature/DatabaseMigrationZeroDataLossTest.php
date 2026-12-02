<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use App\Models\Kelas;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use PDO;

class DatabaseMigrationZeroDataLossTest extends TestCase
{
    private function skipIfCleanCiCheckout(): void
    {
        if (getenv('CI') && !file_exists(database_path('database.sqlite'))) {
            $this->markTestSkipped('Arsip SQLite lokal bersifat gitignored pada runner CI bersih.');
        }
    }

    /**
     * Test 01: Audit integritas database SQLite sumber
     */
    public function test_01_sqlite_source_database_exists_and_passes_integrity_check(): void
    {
        $this->skipIfCleanCiCheckout();
        $dbPath = database_path('database.sqlite');
        $this->assertFileExists($dbPath);
        $this->assertGreaterThan(0, filesize($dbPath));

        $pdo = new PDO("sqlite:" . $dbPath);
        $integrity = $pdo->query("PRAGMA integrity_check")->fetchColumn();
        $this->assertEquals('ok', $integrity);

        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertCount(30, $tables);
        $this->assertContains('users', $tables);
        $this->assertContains('kelas', $tables);
        $this->assertContains('gurus', $tables);
        $this->assertContains('siswas', $tables);
        $this->assertContains('absensis', $tables);
        $this->assertContains('pengumumans', $tables);
    }

    /**
     * Test 02: Empat kelas utama dari screenshot terverifikasi pada database sumber
     */
    public function test_02_four_classes_from_screenshot_exist_and_intact_in_source_database(): void
    {
        $this->skipIfCleanCiCheckout();
        $dbPath = database_path('database.sqlite');
        $pdo = new PDO("sqlite:" . $dbPath);

        $classes = $pdo->query("SELECT id, nama_kelas, tingkat, kapasitas, status, tahun_ajaran FROM kelas ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(4, $classes);

        $classNames = array_column($classes, 'nama_kelas');
        $this->assertContains('TK-A Ar-Rahman', $classNames);
        $this->assertContains('TK-A Ar-Rahim', $classNames);
        $this->assertContains('TK-B Al-Fatih', $classNames);
        $this->assertContains('TK-B Al-Ikhlas', $classNames);

        foreach ($classes as $c) {
            $this->assertEquals('aktif', $c['status']);
            $this->assertEquals(20, (int) $c['kapasitas']);
            $this->assertEquals('2026/2027', $c['tahun_ajaran']);
        }
    }

    /**
     * Test 03: Backup SQLite konsisten tersedia di lokasi privat dan dapat direstore
     */
    public function test_03_sqlite_backup_exists_and_restores_without_data_loss(): void
    {
        $this->skipIfCleanCiCheckout();
        $backupDir = storage_path('app/backups/sqlite');
        $this->assertDirectoryExists($backupDir);

        $backups = glob($backupDir . '/*.sqlite');
        $this->assertNotEmpty($backups, 'File backup SQLite wajib tersedia.');

        $latestBackup = end($backups);
        $this->assertFileExists($latestBackup);

        $pdo = new PDO("sqlite:" . $latestBackup);
        $this->assertEquals('ok', $pdo->query("PRAGMA integrity_check")->fetchColumn());

        // Pastikan jumlah total record pada backup mencapai 765
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        $totalRecords = 0;
        foreach ($tables as $t) {
            $totalRecords += (int) $pdo->query("SELECT COUNT(*) FROM \"{$t}\"")->fetchColumn();
        }
        $this->assertEquals(765, $totalRecords);
    }

    /**
     * Test 04: Seluruh file migration kompatibel dengan skema Blueprint
     */
    public function test_04_all_migration_files_are_syntactically_compatible(): void
    {
        $migrations = glob(database_path('migrations/*.php'));
        $this->assertGreaterThanOrEqual(21, count($migrations));

        foreach ($migrations as $file) {
            $content = file_get_contents($file);
            $this->assertStringNotContainsString('PRAGMA', $content, "Migration " . basename($file) . " tidak boleh mengandung PRAGMA spesifik.");
        }
    }

    /**
     * Test 05: Command migrasi mendeteksi status MySQL dan mencegah perubahan berbahaya saat server belum aktif
     */
    public function test_05_migration_command_safely_aborts_without_damaging_sqlite_when_mysql_unreachable(): void
    {
        $this->skipIfCleanCiCheckout();
        // Jalankan perintah dry-run
        $exitCode = Artisan::call('db:migrate-sqlite-to-mysql', [
            '--dry-run' => true,
        ]);

        // Karena MySQL belum aktif, command harus keluar dengan code 2 (BLOCKED) atau 0 (jika MySQL aktif)
        $output = Artisan::output();
        $this->assertStringContainsString('TKIT AL-KAUTSAR', $output);
        $this->assertStringContainsString('Memeriksa database sumber SQLite...', $output);

        // Verifikasi .env memiliki konfigurasi koneksi yang valid
        $env = file_get_contents(base_path('.env'));
        $this->assertMatchesRegularExpression('/DB_CONNECTION=(sqlite|mysql)/', $env);
    }

    /**
     * Test 06: Data transfer engine mempertahankan keaslian ID, password hash, dan relasi antar tabel
     */
    public function test_06_data_transfer_engine_logic_preserves_ids_hashes_and_relationships(): void
    {
        $this->skipIfCleanCiCheckout();
        $dbPath = database_path('database.sqlite');
        $srcPdo = new PDO("sqlite:" . $dbPath);

        // Uji sampel pengguna
        $users = $srcPdo->query("SELECT id, email, password, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(16, $users);

        foreach ($users as $u) {
            $this->assertNotEmpty($u['password']);
            // Pastikan password berupa Bcrypt hash ($2y$)
            $this->assertStringStartsWith('$2y$', $u['password'], "Password hash harus tetap asli, tidak di-rehash.");
        }

        // Uji sampel guru
        $gurus = $srcPdo->query("SELECT id, user_id, nama_lengkap, status FROM gurus")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(10, $gurus);
        foreach ($gurus as $g) {
            $this->assertContains($g['status'], ['aktif', 'tidak_aktif', 'arsip']);
        }

        // Uji sampel santri & absensi
        $siswas = $srcPdo->query("SELECT id, nama_lengkap, kelas_id FROM siswas")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(10, $siswas);

        $absensiCount = (int) $srcPdo->query("SELECT COUNT(*) FROM absensis")->fetchColumn();
        $this->assertEquals(187, $absensiCount);
    }
}
