<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('notifikasis')) {
            Schema::table('notifikasis', function (Blueprint $table) {
                if (!Schema::hasColumn('notifikasis', 'pengumuman_id')) {
                    $table->foreignId('pengumuman_id')
                          ->nullable()
                          ->after('wali_murid_id')
                          ->constrained('pengumumans')
                          ->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kolom pengumuman_id sudah dibuat lebih awal pada migrasi 2026_11_04_000002;
        // jangan hapus paksa saat rollback parsial agar tidak merusak migrasi sebelumnya.
        if (Schema::hasTable('notifikasis') && Schema::hasColumn('notifikasis', 'pengumuman_id')) {
            if (!\Illuminate\Support\Facades\DB::table('migrations')->where('migration', 'like', '%create_tahun_ajaran_and_siswa_kelas_tables%')->exists()) {
                Schema::table('notifikasis', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('pengumuman_id');
                });
            }
        }
    }
};
