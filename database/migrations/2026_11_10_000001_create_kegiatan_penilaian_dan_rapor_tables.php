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
        // 1. KATEGORI_KEGIATANS
        if (!Schema::hasTable('kategori_kegiatans')) {
            Schema::create('kategori_kegiatans', function (Blueprint $table) {
                $table->id();
                $table->string('nama_kategori', 120);
                $table->text('deskripsi')->nullable();
                $table->integer('urutan')->default(0);
                $table->string('status', 20)->default('aktif'); // aktif, nonaktif
                $table->timestamps();
            });
        }

        // 2. KEGIATANS (Pelajaran dan Kegiatan TKIT Al-Kautsar)
        if (!Schema::hasTable('kegiatans')) {
            Schema::create('kegiatans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kategori_kegiatan_id')->nullable()->constrained('kategori_kegiatans')->nullOnDelete();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajarans')->nullOnDelete();
                $table->string('semester', 20)->default('1'); // 1 (ganjil), 2 (genap)
                $table->string('nama_kegiatan', 150);
                $table->text('deskripsi')->nullable();
                $table->text('indikator_penilaian')->nullable();
                $table->string('status', 20)->default('aktif'); // aktif, nonaktif
                $table->timestamps();
                $table->softDeletes(); // Supaya kegiatan berriwayat nilai tidak musnah
            });
        }

        // 3. PENILAIAN_SISWAS (Observasi Capaian Siswa: BB, MB, BSH, BSB)
        if (!Schema::hasTable('penilaian_siswas')) {
            Schema::create('penilaian_siswas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->foreignId('kegiatan_id')->constrained('kegiatans')->cascadeOnDelete();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->foreignId('siswa_kelas_id')->nullable()->constrained('siswa_kelas')->nullOnDelete();
                $table->date('tanggal_penilaian');
                $table->string('skala_capaian', 10); // BB, MB, BSH, BSB
                $table->text('catatan_guru')->nullable();
                $table->string('status', 20)->default('final'); // draft, final
                $table->timestamps();

                // Multi-observasi permanen: index untuk performa pencarian riwayat
                $table->index(['siswa_id', 'kegiatan_id', 'tanggal_penilaian'], 'penilaian_lookup_idx');
            });
        }

        // 4. RAPOR_SISWAS (Rekap Nilai Perkembangan & Presensi Hadir, Sakit, Izin, Alpa)
        if (!Schema::hasTable('rapor_siswas')) {
            Schema::create('rapor_siswas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajarans')->nullOnDelete();
                $table->string('semester', 20)->default('1');
                $table->integer('total_hadir')->default(0);
                $table->integer('total_sakit')->default(0);
                $table->integer('total_izin')->default(0);
                $table->integer('total_alpa')->default(0);
                $table->text('catatan_wali_kelas')->nullable();
                $table->string('status', 30)->default('draft'); // draft, sudah_dibagikan
                $table->date('tanggal_terbit')->nullable();
                $table->unsignedInteger('versi')->default(1);
                $table->json('data_snapshot')->nullable(); // Freeze snapshot saat dipublikasikan
                $table->timestamps();

                $table->unique(['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester'], 'rapor_siswa_periode_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_siswas');
        Schema::dropIfExists('penilaian_siswas');
        Schema::dropIfExists('kegiatans');
        Schema::dropIfExists('kategori_kegiatans');
    }
};
