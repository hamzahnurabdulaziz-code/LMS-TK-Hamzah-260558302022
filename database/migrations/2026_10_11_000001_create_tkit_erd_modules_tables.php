<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for TKIT Al-Kautsar ERD modules.
     */
    public function up(): void
    {
        // 1. KELAS
        if (!Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id();
                $table->string('nama_kelas');
                $table->string('tahun_ajaran')->default('2026/2027');
                $table->foreignId('wali_kelas_id')->nullable()->constrained('gurus')->nullOnDelete();
                $table->text('deskripsi')->nullable();
                $table->timestamps();
            });
        }

        // 2. Add kelas_id to siswas if not present
        if (Schema::hasTable('siswas') && !Schema::hasColumn('siswas', 'kelas_id')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->foreignId('kelas_id')->nullable()->after('id')->constrained('kelas')->nullOnDelete();
            });
        }

        // 3. WALI (Wali Murid)
        if (!Schema::hasTable('walis')) {
            Schema::create('walis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
                $table->string('nama');
                $table->string('no_hp')->nullable();
                $table->text('alamat')->nullable();
                $table->string('pekerjaan')->nullable();
                $table->timestamps();
            });
        }

        // 4. PIVOT: SISWA_WALI_MURID
        if (!Schema::hasTable('siswa_wali_murid')) {
            Schema::create('siswa_wali_murid', function (Blueprint $table) {
                $table->id();
                $table->foreignId('wali_murid_id')->constrained('walis')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->string('hubungan')->default('Orang Tua'); // Ayah, Ibu, Wali
                $table->timestamps();
            });
        }

        // 5. PERKEMBANGAN_SISWAS (PERK)
        if (!Schema::hasTable('perkembangan_siswas')) {
            Schema::create('perkembangan_siswas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->foreignId('guru_id')->nullable()->constrained('gurus')->nullOnDelete();
                $table->date('tanggal');
                $table->string('aspek_perkembangan'); // Nilai Agama & Moral, Motorik, Kognitif, Bahasa, Sosial Emosional, Seni
                $table->text('catatan');
                $table->text('rekomendasi')->nullable();
                $table->timestamps();
            });
        }

        // 6. ABSENSIS (ABSEN)
        if (!Schema::hasTable('absensis')) {
            Schema::create('absensis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->date('tanggal');
                $table->enum('status_hadir', ['hadir', 'sakit', 'izin', 'alpa'])->default('hadir');
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }

        // 7. PENGUMUMANS (PENGUMUMAN)
        if (!Schema::hasTable('pengumumans')) {
            Schema::create('pengumumans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('judul');
                $table->text('isi');
                $table->date('tanggal_publish')->default(now());
                $table->string('kategori')->default('Umum'); // Umum, Akademik, Kegiatan, Parenting
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 8. NOTIFIKASIS (NOTIF)
        if (!Schema::hasTable('notifikasis')) {
            Schema::create('notifikasis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('wali_murid_id')->constrained('walis')->cascadeOnDelete();
                $table->string('judul');
                $table->text('isi');
                $table->timestamp('dibaca_pada')->nullable();
                $table->timestamps();
            });
        }

        // 9. JADWALS (Jadwal Kegiatan / Agenda Sekolah untuk Wali Murid)
        if (!Schema::hasTable('jadwals')) {
            Schema::create('jadwals', function (Blueprint $table) {
                $table->id();
                $table->string('kegiatan');
                $table->date('tanggal');
                $table->string('waktu')->nullable();
                $table->string('lokasi')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('sasaran')->default('Semua Siswa'); // TK-A, TK-B, Semua Siswa
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwals');
        Schema::dropIfExists('notifikasis');
        Schema::dropIfExists('pengumumans');
        Schema::dropIfExists('absensis');
        Schema::dropIfExists('perkembangan_siswas');
        Schema::dropIfExists('siswa_wali_murid');
        Schema::dropIfExists('walis');
        
        if (Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'kelas_id')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->dropForeign(['kelas_id']);
                $table->dropColumn('kelas_id');
            });
        }

        Schema::dropIfExists('kelas');
    }
};
