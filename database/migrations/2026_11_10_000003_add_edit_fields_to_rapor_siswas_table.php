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
        Schema::table('rapor_siswas', function (Blueprint $table) {
            if (!Schema::hasColumn('rapor_siswas', 'narasi_capaian')) {
                $table->text('narasi_capaian')->nullable()->after('catatan_wali_kelas');
            }
            if (!Schema::hasColumn('rapor_siswas', 'rekomendasi')) {
                $table->text('rekomendasi')->nullable()->after('narasi_capaian');
            }
            if (!Schema::hasColumn('rapor_siswas', 'published_by')) {
                $table->foreignId('published_by')->nullable()->after('tanggal_terbit')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('rapor_siswas', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('published_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('rapor_siswas', 'catatan_revisi')) {
                $table->text('catatan_revisi')->nullable()->after('updated_by');
            }
            if (!Schema::hasColumn('rapor_siswas', 'riwayat_revisi')) {
                $table->json('riwayat_revisi')->nullable()->after('data_snapshot');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rapor_siswas', function (Blueprint $table) {
            if (Schema::hasColumn('rapor_siswas', 'published_by')) {
                $table->dropConstrainedForeignId('published_by');
            }
            if (Schema::hasColumn('rapor_siswas', 'updated_by')) {
                $table->dropConstrainedForeignId('updated_by');
            }

            $columnsToDrop = [];
            foreach (['narasi_capaian', 'rekomendasi', 'catatan_revisi', 'riwayat_revisi'] as $col) {
                if (Schema::hasColumn('rapor_siswas', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
