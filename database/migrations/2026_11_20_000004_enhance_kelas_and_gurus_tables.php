<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom pendukung pada tabel kelas dan gurus
     * secara aman dan non-destruktif.
     */
    public function up(): void
    {
        // 1. Perkaya tabel kelas
        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'tingkat')) {
                $table->string('tingkat', 20)->nullable()->after('nama_kelas');
            }
            if (!Schema::hasColumn('kelas', 'kapasitas')) {
                $table->unsignedSmallInteger('kapasitas')->default(20)->after('tingkat');
            }
            if (!Schema::hasColumn('kelas', 'status')) {
                $table->string('status', 20)->default('aktif')->after('kapasitas');
            }
        });

        // 2. Perkaya tabel gurus untuk pelacakan nonaktif & arsip
        Schema::table('gurus', function (Blueprint $table) {
            if (!Schema::hasColumn('gurus', 'alasan_nonaktif')) {
                $table->string('alasan_nonaktif', 255)->nullable()->after('status');
            }
            if (!Schema::hasColumn('gurus', 'tanggal_nonaktif')) {
                $table->date('tanggal_nonaktif')->nullable()->after('alasan_nonaktif');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (Schema::hasColumn('kelas', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('kelas', 'kapasitas')) {
                $table->dropColumn('kapasitas');
            }
            if (Schema::hasColumn('kelas', 'tingkat')) {
                $table->dropColumn('tingkat');
            }
        });

        Schema::table('gurus', function (Blueprint $table) {
            if (Schema::hasColumn('gurus', 'tanggal_nonaktif')) {
                $table->dropColumn('tanggal_nonaktif');
            }
            if (Schema::hasColumn('gurus', 'alasan_nonaktif')) {
                $table->dropColumn('alasan_nonaktif');
            }
        });
    }
};
