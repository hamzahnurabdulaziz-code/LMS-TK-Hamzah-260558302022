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

        // 1. Bersihkan duplikat secara aman sebelum menambahkan UNIQUE constraint (hanya jika ada)
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->deduplicateAbsensis();
            $this->deduplicateSiswaWali();
            $this->deduplicateNotifikasisPengumuman();
        }

        // 2. Tambahkan UNIQUE constraints dan composite indexes yang hilang (P1-17)
        $this->addIndexIfMissing('absensis', 'absensis_siswa_tanggal_unique', function (Blueprint $table) {
            $table->unique(['siswa_id', 'tanggal'], 'absensis_siswa_tanggal_unique');
        });
        $this->addIndexIfMissing('absensis', 'absensis_tanggal_status_idx', function (Blueprint $table) {
            $table->index(['tanggal', 'status_hadir'], 'absensis_tanggal_status_idx');
        });

        if (Schema::hasTable('siswa_wali_murid')) {
            $this->addIndexIfMissing('siswa_wali_murid', 'siswa_wali_murid_unique', function (Blueprint $table) {
                $table->unique(['wali_murid_id', 'siswa_id'], 'siswa_wali_murid_unique');
            });
        }

        if (Schema::hasTable('notifikasis')) {
            $this->addIndexIfMissing('notifikasis', 'notifikasis_wali_pengumuman_unique', function (Blueprint $table) {
                $table->unique(['wali_murid_id', 'pengumuman_id'], 'notifikasis_wali_pengumuman_unique');
            });
            $this->addIndexIfMissing('notifikasis', 'notifikasis_wali_dibaca_idx', function (Blueprint $table) {
                $table->index(['wali_murid_id', 'dibaca_pada'], 'notifikasis_wali_dibaca_idx');
            });
            $this->addIndexIfMissing('notifikasis', 'notifikasis_user_dibaca_idx', function (Blueprint $table) {
                $table->index(['user_id', 'dibaca_pada'], 'notifikasis_user_dibaca_idx');
            });
        }

        if (Schema::hasTable('pengumumans')) {
            $this->addIndexIfMissing('pengumumans', 'pengumumans_status_publish_idx', function (Blueprint $table) {
                $table->index(['status', 'is_active', 'tanggal_publish'], 'pengumumans_status_publish_idx');
            });
        }

        if (Schema::hasTable('perkembangan_siswas')) {
            $this->addIndexIfMissing('perkembangan_siswas', 'perkembangan_siswa_tanggal_idx', function (Blueprint $table) {
                $table->index(['siswa_id', 'tanggal'], 'perkembangan_siswa_tanggal_idx');
            });
        }

        if (Schema::hasTable('kegiatans')) {
            $this->addIndexIfMissing('kegiatans', 'kegiatans_kelas_ta_sem_idx', function (Blueprint $table) {
                $table->index(['kelas_id', 'tahun_ajaran_id', 'semester'], 'kegiatans_kelas_ta_sem_idx');
            });
        }

        // 3. Lindungi riwayat akademik dari cascadeOnDelete destruktif pada MySQL (P1-18)
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->replaceForeignKey('rapor_siswas', 'siswa_id', 'siswas', 'RESTRICT');
            $this->replaceForeignKey('rapor_siswas', 'kelas_id', 'kelas', 'RESTRICT');
            $this->replaceForeignKey('penilaian_siswas', 'siswa_id', 'siswas', 'RESTRICT');
            $this->replaceForeignKey('penilaian_siswas', 'kegiatan_id', 'kegiatans', 'RESTRICT');
            $this->replaceForeignKey('kegiatans', 'kelas_id', 'kelas', 'RESTRICT');
            $this->replaceForeignKey('kegiatans', 'guru_id', 'gurus', 'RESTRICT');
            $this->replaceForeignKey('absensis', 'siswa_id', 'siswas', 'RESTRICT');
            $this->replaceForeignKey('perkembangan_siswas', 'siswa_id', 'siswas', 'RESTRICT');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->replaceForeignKey('rapor_siswas', 'siswa_id', 'siswas', 'CASCADE', true);
            $this->replaceForeignKey('rapor_siswas', 'kelas_id', 'kelas', 'CASCADE', true);
            $this->replaceForeignKey('penilaian_siswas', 'siswa_id', 'siswas', 'CASCADE', true);
            $this->replaceForeignKey('penilaian_siswas', 'kegiatan_id', 'kegiatans', 'CASCADE', true);
            $this->replaceForeignKey('kegiatans', 'kelas_id', 'kelas', 'CASCADE', true);
            $this->replaceForeignKey('kegiatans', 'guru_id', 'gurus', 'CASCADE', true);
            $this->replaceForeignKey('absensis', 'siswa_id', 'siswas', 'CASCADE', true);
            $this->replaceForeignKey('perkembangan_siswas', 'siswa_id', 'siswas', 'CASCADE', true);
        }

        $this->dropIndexIfExists('absensis', 'absensis_tanggal_status_idx');
        $this->dropIndexIfExists('absensis', 'absensis_siswa_tanggal_unique');
        $this->dropIndexIfExists('siswa_wali_murid', 'siswa_wali_murid_unique');
        $this->dropIndexIfExists('notifikasis', 'notifikasis_wali_pengumuman_unique');
        $this->dropIndexIfExists('notifikasis', 'notifikasis_wali_dibaca_idx');
        $this->dropIndexIfExists('notifikasis', 'notifikasis_user_dibaca_idx');
        $this->dropIndexIfExists('pengumumans', 'pengumumans_status_publish_idx');
        $this->dropIndexIfExists('perkembangan_siswas', 'perkembangan_siswa_tanggal_idx');
        $this->dropIndexIfExists('kegiatans', 'kegiatans_kelas_ta_sem_idx');
    }

    private function deduplicateAbsensis(): void
    {
        $dups = DB::select('SELECT siswa_id, tanggal, MIN(id) AS keep_id FROM absensis GROUP BY siswa_id, tanggal HAVING COUNT(*) > 1');
        foreach ($dups as $dup) {
            DB::table('absensis')
                ->where('siswa_id', $dup->siswa_id)
                ->where('tanggal', $dup->tanggal)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }
    }

    private function deduplicateSiswaWali(): void
    {
        if (!Schema::hasTable('siswa_wali_murid')) {
            return;
        }
        $dups = DB::select('SELECT wali_murid_id, siswa_id, MIN(id) AS keep_id FROM siswa_wali_murid GROUP BY wali_murid_id, siswa_id HAVING COUNT(*) > 1');
        foreach ($dups as $dup) {
            DB::table('siswa_wali_murid')
                ->where('wali_murid_id', $dup->wali_murid_id)
                ->where('siswa_id', $dup->siswa_id)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }
    }

    private function deduplicateNotifikasisPengumuman(): void
    {
        if (!Schema::hasTable('notifikasis') || !Schema::hasColumn('notifikasis', 'pengumuman_id')) {
            return;
        }
        $dups = DB::select('SELECT wali_murid_id, pengumuman_id, MIN(id) AS keep_id FROM notifikasis WHERE wali_murid_id IS NOT NULL AND pengumuman_id IS NOT NULL GROUP BY wali_murid_id, pengumuman_id HAVING COUNT(*) > 1');
        foreach ($dups as $dup) {
            DB::table('notifikasis')
                ->where('wali_murid_id', $dup->wali_murid_id)
                ->where('pengumuman_id', $dup->pengumuman_id)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }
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
        Schema::table($table, function (Blueprint $blueprint) use ($table, $indexName) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                // Pastikan jika MySQL memanfaatkan index ini sebagai backing index FK, lewati dengan aman saat rollback parsial
                $fkCols = DB::select(
                    'SELECT DISTINCT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? AND SEQ_IN_INDEX = 1',
                    [$table, $indexName]
                );
                foreach ($fkCols as $col) {
                    $hasOtherIdx = DB::select(
                        'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND SEQ_IN_INDEX = 1 AND INDEX_NAME != ? LIMIT 1',
                        [$table, $col->COLUMN_NAME, $indexName]
                    );
                    $hasFkOnCol = DB::select(
                        'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1',
                        [$table, $col->COLUMN_NAME]
                    );
                    if (!empty($hasFkOnCol) && empty($hasOtherIdx)) {
                        $blueprint->index($col->COLUMN_NAME, "{$table}_{$col->COLUMN_NAME}_idx");
                    }
                }
            }
            $blueprint->dropIndex($indexName);
        });
    }

    private function replaceForeignKey(string $table, string $column, string $refTable, string $deleteRule, bool $useDefaultName = false): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return;
        }

        $fks = DB::select(
            "SELECT kcu.CONSTRAINT_NAME, rc.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE kcu
             JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
               ON rc.CONSTRAINT_SCHEMA = kcu.TABLE_SCHEMA AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE kcu.TABLE_SCHEMA = DATABASE()
               AND kcu.TABLE_NAME = ?
               AND kcu.COLUMN_NAME = ?
               AND kcu.REFERENCED_TABLE_NAME = ?",
            [$table, $column, $refTable]
        );

        foreach ($fks as $fk) {
            if (strtoupper((string) $fk->DELETE_RULE) === strtoupper($deleteRule)) {
                return;
            }
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }

        $newName = $useDefaultName ? "{$table}_{$column}_foreign" : "{$table}_{$column}_restrict_fk";
        DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$newName}` FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}`(`id`) ON DELETE {$deleteRule}");
    }
};
