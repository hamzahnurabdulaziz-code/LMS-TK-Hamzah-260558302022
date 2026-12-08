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

        // 1. Tambahkan lookup index yang belum tersedia
        $this->addIndexIfMissing('siswas', 'siswas_status_idx', function (Blueprint $table) {
            $table->index('status', 'siswas_status_idx');
        });

        $this->addIndexIfMissing('perkembangan_siswas', 'perkembangan_siswa_status_tgl_idx', function (Blueprint $table) {
            $table->index(['siswa_id', 'status_bagikan', 'tanggal'], 'perkembangan_siswa_status_tgl_idx');
        });

        $this->addIndexIfMissing('jadwals', 'jadwals_tanggal_idx', function (Blueprint $table) {
            $table->index('tanggal', 'jadwals_tanggal_idx');
        });

        // 2. Ubah 4 FK riwayat akademik tersisa ke ON DELETE RESTRICT di MySQL/MariaDB
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->replaceForeignKey('riwayat_mengajar_gurus', 'guru_id', 'gurus', 'RESTRICT');
            $this->replaceForeignKey('siswa_kelas', 'siswa_id', 'siswas', 'RESTRICT');
            $this->replaceForeignKey('siswa_kelas', 'kelas_id', 'kelas', 'RESTRICT');
            $this->replaceForeignKey('penilaian_siswas', 'guru_id', 'gurus', 'RESTRICT');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->replaceForeignKey('riwayat_mengajar_gurus', 'guru_id', 'gurus', 'CASCADE');
            $this->replaceForeignKey('siswa_kelas', 'siswa_id', 'siswas', 'CASCADE');
            $this->replaceForeignKey('siswa_kelas', 'kelas_id', 'kelas', 'CASCADE');
            $this->replaceForeignKey('penilaian_siswas', 'guru_id', 'gurus', 'CASCADE');
        }

        $this->dropIndexIfExists('jadwals', 'jadwals_tanggal_idx');
        $this->dropIndexIfExists('perkembangan_siswas', 'perkembangan_siswa_status_tgl_idx');
        $this->dropIndexIfExists('siswas', 'siswas_status_idx');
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
        Schema::table($table, function (Blueprint $table) use ($indexName) {
            $table->dropIndex($indexName);
        });
    }

    private function replaceForeignKey(string $table, string $column, string $refTable, string $deleteRule): void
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

        $suffix = strtolower($deleteRule) === 'restrict' ? 'restrict_fk' : 'foreign';
        $newName = "{$table}_{$column}_{$suffix}";
        DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$newName}` FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}`(`id`) ON DELETE {$deleteRule}");
    }
};
