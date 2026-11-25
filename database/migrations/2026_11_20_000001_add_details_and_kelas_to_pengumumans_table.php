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
        if (Schema::hasTable('pengumumans')) {
            Schema::table('pengumumans', function (Blueprint $table) {
                if (!Schema::hasColumn('pengumumans', 'kelas_id')) {
                    $table->foreignId('kelas_id')->nullable()->after('target')->constrained('kelas')->nullOnDelete();
                }
                if (!Schema::hasColumn('pengumumans', 'tanggal_kegiatan')) {
                    $table->date('tanggal_kegiatan')->nullable()->after('tanggal_publish');
                }
                if (!Schema::hasColumn('pengumumans', 'waktu_kegiatan')) {
                    $table->string('waktu_kegiatan', 50)->nullable()->after('tanggal_kegiatan');
                }
                if (!Schema::hasColumn('pengumumans', 'tempat_kegiatan')) {
                    $table->string('tempat_kegiatan', 255)->nullable()->after('waktu_kegiatan');
                }
                if (!Schema::hasColumn('pengumumans', 'lampiran')) {
                    $table->string('lampiran', 255)->nullable()->after('isi');
                }
            });
        }

        if (!Schema::hasTable('pengumuman_kelas')) {
            Schema::create('pengumuman_kelas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pengumuman_id')->constrained('pengumumans')->cascadeOnDelete();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['pengumuman_id', 'kelas_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumuman_kelas');

        if (Schema::hasTable('pengumumans')) {
            Schema::table('pengumumans', function (Blueprint $table) {
                if (Schema::hasColumn('pengumumans', 'kelas_id')) {
                    $table->dropForeign(['kelas_id']);
                    $table->dropColumn('kelas_id');
                }
                if (Schema::hasColumn('pengumumans', 'tempat_kegiatan')) {
                    $table->dropColumn('tempat_kegiatan');
                }
                if (Schema::hasColumn('pengumumans', 'waktu_kegiatan')) {
                    $table->dropColumn('waktu_kegiatan');
                }
                if (Schema::hasColumn('pengumumans', 'tanggal_kegiatan')) {
                    $table->dropColumn('tanggal_kegiatan');
                }
                if (Schema::hasColumn('pengumumans', 'lampiran')) {
                    $table->dropColumn('lampiran');
                }
            });
        }
    }
};
