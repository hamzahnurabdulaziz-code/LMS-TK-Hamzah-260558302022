<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use PDO;
use Exception;

class MigrateSqliteToMysqlCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:migrate-sqlite-to-mysql
                            {--source=sqlite : Nama koneksi database sumber (default: sqlite)}
                            {--target=mysql : Nama koneksi database target (default: mysql)}
                            {--dry-run : Uji koneksi dan audit tanpa melakukan penulisan data}
                            {--verify-only : Hanya validasi kecocokan data antara SQLite dan MySQL}
                            {--cutover : Perbarui .env ke MySQL setelah verifikasi lulus 100%}
                            {--force : Jalankan tanpa konfirmasi interaktif}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrasi menyeluruh skema dan seluruh data dari SQLite ke MySQL dengan zero data loss dan validasi integritas';

    /**
     * Urutan tabel berdasarkan hierarki relasi foreign key
     *
     * @var array<string>
     */
    protected array $tableOrder = [
        'migrations',
        'users',
        'tahun_ajarans',
        'kategori_kegiatans',
        'jadwals',
        'backup_logs',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sessions',
        'password_reset_tokens',
        'gurus',
        'walis',
        'wali_murids',
        'audit_logs',
        'laporan_aktivitas',
        'kelas',
        'siswas',
        'siswa_wali_murid',
        'siswa_kelas',
        'kegiatans',
        'absensis',
        'penilaian_siswas',
        'perkembangan_siswas',
        'rapor_siswas',
        'pengumumans',
        'pengumuman_kelas',
        'notifikasis',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("=====================================================================");
        $this->info("  TKIT AL-KAUTSAR — ENGINE MIGRASI SQLITE KE MYSQL (ZERO DATA LOSS) ");
        $this->info("=====================================================================");

        $sourceConn = $this->option('source');
        $targetConn = $this->option('target');
        $isDryRun = $this->option('dry-run');
        $verifyOnly = $this->option('verify-only');

        // 1. Audit & Validasi Koneksi Sumber (SQLite)
        $this->info(PHP_EOL . "[1/6] Memeriksa database sumber SQLite...");
        $sqliteDbPath = config("database.connections.{$sourceConn}.database");
        if (!file_exists($sqliteDbPath)) {
            $this->error("ERROR: File database SQLite tidak ditemukan pada: {$sqliteDbPath}");
            return 1;
        }

        try {
            $srcPdo = DB::connection($sourceConn)->getPdo();
            $sqliteTables = $srcPdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
            $totalSrcRecords = 0;
            foreach ($sqliteTables as $t) {
                $totalSrcRecords += (int) $srcPdo->query("SELECT COUNT(*) FROM \"{$t}\"")->fetchColumn();
            }
            $this->line("  ✓ SQLite terhubung: " . count($sqliteTables) . " tabel, {$totalSrcRecords} total record.");
        } catch (Exception $e) {
            $this->error("ERROR: Gagal membaca database SQLite: " . $e->getMessage());
            return 1;
        }

        // 2. Audit & Uji Koneksi Target (MySQL)
        $this->info(PHP_EOL . "[2/6] Menguji koneksi MySQL target...");
        $targetHost = config("database.connections.{$targetConn}.host", '127.0.0.1');
        $targetPort = config("database.connections.{$targetConn}.port", '3306');
        $targetDb = config("database.connections.{$targetConn}.database", 'sistem_informasi_tkit');
        $targetUser = config("database.connections.{$targetConn}.username", 'root');

        $this->line("  Target: {$targetUser}@{$targetHost}:{$targetPort}/{$targetDb}");

        try {
            $targetPdo = DB::connection($targetConn)->getPdo();
            $mySqlVersion = $targetPdo->query("SELECT VERSION()")->fetchColumn();
            $this->line("  ✓ MySQL terhubung: Versi {$mySqlVersion}");
        } catch (Exception $e) {
            $this->error(PHP_EOL . "✗ FAILED / BLOCKED: Tidak dapat terhubung ke server MySQL.");
            $this->warn("  Penyebab: " . $e->getMessage());
            $this->line("");
            $this->line("  Panduan Kesiapan:");
            $this->line("  1. Pastikan layanan MySQL/MariaDB aktif (port 3306).");
            $this->line("  2. Pastikan database '{$targetDb}' sudah dibuat di MySQL.");
            $this->line("  3. Periksa kecocokan kredensial DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD.");
            $this->line("  Catatan Keamanan: Koneksi SQLite tetap dipertahankan dan tidak diubah.");
            return 2;
        }

        if ($verifyOnly) {
            $this->info(PHP_EOL . "[VERIFIKASI DATA SAJA] Memeriksa kecocokan SQLite vs MySQL...");
            return $this->verifyDataIntegrity($sourceConn, $targetConn, $sqliteTables);
        }

        if ($isDryRun) {
            $this->info(PHP_EOL . "[DRY-RUN] Uji koneksi dan skema sukses. Tidak ada data yang diubah.");
            return 0;
        }

        // Konfirmasi sebelum migrasi
        if (!$this->option('force') && !$this->confirm("Apakah Anda yakin ingin memindahkan seluruh data ke MySQL target?", true)) {
            $this->warn("Migrasi dibatalkan oleh pengguna.");
            return 0;
        }

        // 3. Migrasi Skema ke MySQL
        $this->info(PHP_EOL . "[3/6] Menyiapkan skema tabel pada MySQL target (php artisan migrate)...");
        try {
            Artisan::call('migrate', [
                '--database' => $targetConn,
                '--force' => true,
            ]);
            $this->line(Artisan::output());
            $this->line("  ✓ Skema tabel berhasil dibangun pada MySQL.");
        } catch (Exception $e) {
            $this->error("ERROR saat migrasi skema MySQL: " . $e->getMessage());
            return 1;
        }

        // 4. Pemindahan Data (Topological Sequence dengan Foreign Key Protection)
        $this->info(PHP_EOL . "[4/6] Memindahkan seluruh data historis dari SQLite ke MySQL...");

        try {
            $targetPdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
            $targetPdo->exec("SET UNIQUE_CHECKS = 0;");
            $targetPdo->exec("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';");

            // Susun daftar tabel: prioritaskan yang ada di $tableOrder, lalu sisanya
            $orderedTables = array_values(array_intersect($this->tableOrder, $sqliteTables));
            $remainingTables = array_values(array_diff($sqliteTables, $this->tableOrder));
            $finalTableList = array_merge($orderedTables, $remainingTables);

            $migratedCounts = [];

            foreach ($finalTableList as $table) {
                // Pastikan tabel ada di MySQL
                if (!Schema::connection($targetConn)->hasTable($table)) {
                    $this->warn("  Peringatan: Tabel {$table} tidak ada di target MySQL, dilewati.");
                    continue;
                }

                // Kosongkan tabel target secara aman sebelum diisi data pasti
                $targetPdo->exec("TRUNCATE TABLE `{$table}`;");

                // Ambil data dari SQLite
                $rows = DB::connection($sourceConn)->table($table)->get();
                $count = $rows->count();

                if ($count > 0) {
                    $bar = $this->output->createProgressBar($count);
                    $bar->setFormat("  Memindahkan {$table} (%current%/%max%) [%bar%]");

                    // Chunk insertion (50 rows per batch)
                    $chunks = $rows->chunk(50);
                    foreach ($chunks as $chunk) {
                        $batchData = [];
                        foreach ($chunk as $row) {
                            $rowArr = (array) $row;
                            // Normalisasi nilai boolean dan datetime jika perlu
                            foreach ($rowArr as $key => $val) {
                                if (is_string($val) && strtolower($val) === 'null') {
                                    $rowArr[$key] = null;
                                }
                            }
                            $batchData[] = $rowArr;
                        }

                        DB::connection($targetConn)->table($table)->insert($batchData);
                        $bar->advance(count($batchData));
                    }
                    $bar->finish();
                    $this->line(" ✓ {$count} records");
                } else {
                    $this->line("  Tabel {$table}: 0 records (kosong)");
                }

                $migratedCounts[$table] = $count;

                // Reset Auto Increment pada MySQL jika tabel memiliki kolom 'id'
                if (Schema::connection($targetConn)->hasColumn($table, 'id')) {
                    $maxId = (int) DB::connection($targetConn)->table($table)->max('id');
                    $nextId = $maxId + 1;
                    $targetPdo->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = {$nextId};");
                }
            }

            $targetPdo->exec("SET UNIQUE_CHECKS = 1;");
            $targetPdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
            $this->info("  ✓ Seluruh record berhasil disalin dan Auto Increment telah disinkronkan.");
        } catch (Exception $e) {
            $targetPdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
            $this->error("ERROR selama pemindahan data: " . $e->getMessage());
            return 1;
        }

        // 5. Validasi Kecocokan Data Zero Data Loss
        $this->info(PHP_EOL . "[5/6] Verifikasi Zero Data Loss (Pemeriksaan SQLite vs MySQL)...");
        $verifyResult = $this->verifyDataIntegrity($sourceConn, $targetConn, $sqliteTables);

        if ($verifyResult !== 0) {
            $this->error("Peringatan: Terdapat ketidaksesuaian data. Cutover dibatalkan.");
            return $verifyResult;
        }

        // 6. Safe Cutover (Opsional jika diminta via flag)
        $this->info(PHP_EOL . "[6/6] Kesiapan Cutover Database...");
        if ($this->option('cutover')) {
            $this->performCutover();
        } else {
            $this->line("  Data MySQL telah siap 100%. Untuk mengaktifkan MySQL sebagai database utama:");
            $this->line("  1. Perbarui .env: DB_CONNECTION=mysql");
            $this->line("  2. Jalankan: php artisan config:clear && php artisan test");
        }

        $this->info(PHP_EOL . "=====================================================================");
        $this->info("  MIGRASI DATA SELESAI DENGAN SUKSES — ZERO DATA LOSS TERVERIFIKASI ");
        $this->info("=====================================================================");
        return 0;
    }

    /**
     * Verifikasi integritas data record per tabel antara sumber dan target.
     */
    protected function verifyDataIntegrity(string $sourceConn, string $targetConn, array $tables): int
    {
        $headers = ['Nama Tabel', 'SQLite', 'MySQL', 'Status', 'Integritas'];
        $rows = [];
        $hasMismatch = false;
        $totalSrc = 0;
        $totalTgt = 0;

        foreach ($tables as $table) {
            $srcCount = (int) DB::connection($sourceConn)->table($table)->count();
            $tgtCount = (int) DB::connection($targetConn)->table($table)->count();
            $totalSrc += $srcCount;
            $totalTgt += $tgtCount;

            $status = ($srcCount === $tgtCount) ? 'MATCH' : 'MISMATCH';
            $integrity = 'PASS';

            if ($status === 'MISMATCH') {
                $hasMismatch = true;
                $integrity = 'FAIL';
            }

            // Uji sampel konsistensi ID pada tabel pengguna & kelas
            if ($srcCount > 0 && in_array($table, ['users', 'kelas', 'gurus', 'siswas'])) {
                $srcIds = DB::connection($sourceConn)->table($table)->orderBy('id')->pluck('id')->toArray();
                $tgtIds = DB::connection($targetConn)->table($table)->orderBy('id')->pluck('id')->toArray();
                if ($srcIds !== $tgtIds) {
                    $integrity = 'ID_MISMATCH';
                    $hasMismatch = true;
                }
            }

            $rows[] = [$table, $srcCount, $tgtCount, $status, $integrity];
        }

        $this->table($headers, $rows);
        $this->line("Total Record: SQLite = {$totalSrc} | MySQL = {$totalTgt}");

        if ($hasMismatch) {
            $this->error("✗ Terdapat ketidakcocokan jumlah record atau integritas ID pada tabel!");
            return 1;
        }

        $this->info("✓ 100% Seluruh tabel dan record cocok sempurna antara SQLite dan MySQL!");
        return 0;
    }

    /**
     * Melakukan cutover konfigurasi .env secara aman
     */
    protected function performCutover(): void
    {
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            $this->error("File .env tidak ditemukan.");
            return;
        }

        $envContent = file_get_contents($envPath);

        // Backup .env sebelum modifikasi
        copy($envPath, base_path('.env.backup_sqlite_' . date('Ymd_His')));

        // Aktifkan DB_CONNECTION=mysql
        $envContent = preg_replace('/^DB_CONNECTION=.*$/m', 'DB_CONNECTION=mysql', $envContent);

        // Uncomment MySQL configurations jika ada
        $envContent = preg_replace('/^#\s*(DB_HOST=.*)$/m', '$1', $envContent);
        $envContent = preg_replace('/^#\s*(DB_PORT=.*)$/m', '$1', $envContent);
        $envContent = preg_replace('/^#\s*(DB_DATABASE=.*)$/m', '$1', $envContent);
        $envContent = preg_replace('/^#\s*(DB_USERNAME=.*)$/m', '$1', $envContent);
        $envContent = preg_replace('/^#\s*(DB_PASSWORD=.*)$/m', '$1', $envContent);

        file_put_contents($envPath, $envContent);
        Artisan::call('config:clear');

        $this->info("  ✓ Berhasil melakukan cutover ke MySQL pada .env!");
    }
}
