<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        $isMysqlFamily = in_array($driver, ['mysql', 'mariadb'], true);

        // 1. Perluas siswas.status agar mendukung 'pindah' & tambahkan nama_panggilan
        if (Schema::hasTable('siswas')) {
            Schema::table('siswas', function (Blueprint $table) {
                if (!Schema::hasColumn('siswas', 'nama_panggilan')) {
                    $table->string('nama_panggilan', 100)->nullable()->after('nama_lengkap');
                }
            });

            if ($isMysqlFamily) {
                DB::statement("ALTER TABLE `siswas` MODIFY COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'aktif'");
            }
        }

        // 2. Hapus default statis tanggal migrasi ('2026-11-24') pada pengumumans.tanggal_publish
        if ($isMysqlFamily && Schema::hasTable('pengumumans') && Schema::hasColumn('pengumumans', 'tanggal_publish')) {
            DB::statement('ALTER TABLE `pengumumans` MODIFY COLUMN `tanggal_publish` DATE NULL DEFAULT NULL');
        }

        // 3. Ganti ON DELETE CASCADE menjadi ON DELETE SET NULL pada arsip pengumuman, laporan aktivitas & notifikasi
        if ($isMysqlFamily) {
            $this->makeNullableAndSetNull('pengumumans', 'user_id', 'users');
            $this->makeNullableAndSetNull('laporan_aktivitas', 'user_id', 'users');
            $this->makeNullableAndSetNull('notifikasis', 'wali_murid_id', 'walis');

            // 4. Hapus tabel sisa wali_murids jika ada & tidak diacu tabel lain (data aktif ada di tabel 'walis')
            if (Schema::hasTable('wali_murids')) {
                $refs = DB::select(
                    'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = ? LIMIT 1',
                    ['wali_murids']
                );
                if (empty($refs)) {
                    Schema::dropIfExists('wali_murids');
                }
            }
        }

        // 5. Tambahkan composite lookup indexes pada jalur kueri panas
        $this->addIndexIfMissing('siswa_kelas', 'siswa_kelas_siswa_status_idx', function (Blueprint $table) {
            $table->index(['siswa_id', 'status'], 'siswa_kelas_siswa_status_idx');
        });
        $this->addIndexIfMissing('penilaian_siswas', 'penilaian_kegiatan_tgl_idx', function (Blueprint $table) {
            $table->index(['kegiatan_id', 'tanggal_penilaian'], 'penilaian_kegiatan_tgl_idx');
        });
        $this->addIndexIfMissing('notifikasis', 'notifikasis_guru_dibaca_idx', function (Blueprint $table) {
            $table->index(['guru_id', 'dibaca_pada'], 'notifikasis_guru_dibaca_idx');
        });
        $this->addIndexIfMissing('notifikasis', 'notifikasis_tipe_created_idx', function (Blueprint $table) {
            $table->index(['tipe', 'created_at'], 'notifikasis_tipe_created_idx');
        });
        $this->addIndexIfMissing('perkembangan_siswas', 'perkembangan_tanggal_idx', function (Blueprint $table) {
            $table->index('tanggal', 'perkembangan_tanggal_idx');
        });
        $this->addIndexIfMissing('siswas', 'siswas_kelas_status_idx', function (Blueprint $table) {
            $table->index(['kelas_id', 'status'], 'siswas_kelas_status_idx');
        });
        $this->addIndexIfMissing('kelas', 'kelas_ta_status_idx', function (Blueprint $table) {
            $table->index(['tahun_ajaran_id', 'status'], 'kelas_ta_status_idx');
        });
    }

    public function down(): void
    {
        $this->dropIndexIfExists('kelas', 'kelas_ta_status_idx');
        $this->dropIndexIfExists('siswas', 'siswas_kelas_status_idx');
        $this->dropIndexIfExists('perkembangan_siswas', 'perkembangan_tanggal_idx');
        $this->dropIndexIfExists('notifikasis', 'notifikasis_tipe_created_idx');
        $this->dropIndexIfExists('notifikasis', 'notifikasis_guru_dibaca_idx');
        $this->dropIndexIfExists('penilaian_siswas', 'penilaian_kegiatan_tgl_idx');
        $this->dropIndexIfExists('siswa_kelas', 'siswa_kelas_siswa_status_idx');

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->restoreCascadeIfSafe('notifikasis', 'wali_murid_id', 'walis');
            $this->restoreCascadeIfSafe('laporan_aktivitas', 'user_id', 'users');
            $this->restoreCascadeIfSafe('pengumumans', 'user_id', 'users');

            if (Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'nama_panggilan')) {
                Schema::table('siswas', function (Blueprint $table) {
                    $table->dropColumn('nama_panggilan');
                });
            }
        }
    }

    private function makeNullableAndSetNull(string $table, string $column, string $refTable): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return;
        }

        $fks = DB::select(
            "SELECT kcu.CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE kcu
             WHERE kcu.TABLE_SCHEMA = DATABASE()
               AND kcu.TABLE_NAME = ?
               AND kcu.COLUMN_NAME = ?
               AND kcu.REFERENCED_TABLE_NAME = ?",
            [$table, $column, $refTable]
        );

        foreach ($fks as $fk) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$table}_{$column}_setnull_fk` FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}`(`id`) ON DELETE SET NULL");
    }

    private function restoreCascadeIfSafe(string $table, string $column, string $refTable): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return;
        }

        $fks = DB::select(
            "SELECT kcu.CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE kcu
             WHERE kcu.TABLE_SCHEMA = DATABASE()
               AND kcu.TABLE_NAME = ?
               AND kcu.COLUMN_NAME = ?
               AND kcu.REFERENCED_TABLE_NAME = ?",
            [$table, $column, $refTable]
        );

        foreach ($fks as $fk) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }

        DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$table}_{$column}_foreign` FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}`(`id`) ON DELETE CASCADE");
    }

    private function addIndexIfMissing(string $table, string $indexName, callable $callback): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $exists = DB::select(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$table, $indexName]
            );
            if (!empty($exists)) {
                return;
            }
        }
        Schema::table($table, $callback);
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $exists = DB::select(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$table, $indexName]
            );
            if (empty($exists)) {
                return;
            }
        }
        Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
            $blueprint->dropIndex($indexName);
        });
    }
};
