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
        // 1. TAHUN_AJARANS (Untuk manajemen riwayat multi-tahun ajaran jangka panjang)
        if (!Schema::hasTable('tahun_ajarans')) {
            Schema::create('tahun_ajarans', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 60)->unique(); // Contoh: 2026/2027 atau 2026/2027 Semester Ganjil
                $table->string('status', 20)->default('aktif'); // aktif, arsip, mendatang
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->timestamps();
            });
        }

        // 2. KELAS: Hubungkan ke tahun_ajaran_id
        if (Schema::hasTable('kelas')) {
            Schema::table('kelas', function (Blueprint $table) {
                if (!Schema::hasColumn('kelas', 'tahun_ajaran_id')) {
                    $table->foreignId('tahun_ajaran_id')->nullable()->after('nama_kelas')->constrained('tahun_ajarans')->nullOnDelete();
                }
            });
        }

        // 3. SISWA_KELAS (Pivot riwayat penempatan siswa per kelas & tahun ajaran)
        if (!Schema::hasTable('siswa_kelas')) {
            Schema::create('siswa_kelas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajarans')->nullOnDelete();
                $table->string('status', 20)->default('aktif'); // aktif, selesai, pindah
                $table->timestamps();

                $table->unique(['siswa_id', 'kelas_id', 'tahun_ajaran_id'], 'siswa_kelas_ta_unique');
            });
        }

        // 4. WALI_MURIDS (Kompatibilitas ERD 100% untuk nama tabel wali_murids & walis)
        if (!Schema::hasTable('wali_murids')) {
            Schema::create('wali_murids', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
                $table->string('nama', 120);
                $table->string('no_hp', 25)->nullable();
                $table->text('alamat')->nullable();
                $table->string('pekerjaan', 100)->nullable();
                $table->timestamps();
            });
        }

        // 5. ABSENSIS: Tambahkan siswa_kelas_id & guru_id
        if (Schema::hasTable('absensis')) {
            Schema::table('absensis', function (Blueprint $table) {
                if (!Schema::hasColumn('absensis', 'siswa_kelas_id')) {
                    $table->foreignId('siswa_kelas_id')->nullable()->after('siswa_id')->constrained('siswa_kelas')->nullOnDelete();
                }
                if (!Schema::hasColumn('absensis', 'guru_id')) {
                    $table->foreignId('guru_id')->nullable()->after('siswa_kelas_id')->constrained('gurus')->nullOnDelete();
                }
            });
        }

        // 6. PERKEMBANGAN_SISWAS: Tambahkan siswa_kelas_id
        if (Schema::hasTable('perkembangan_siswas')) {
            Schema::table('perkembangan_siswas', function (Blueprint $table) {
                if (!Schema::hasColumn('perkembangan_siswas', 'siswa_kelas_id')) {
                    $table->foreignId('siswa_kelas_id')->nullable()->after('siswa_id')->constrained('siswa_kelas')->nullOnDelete();
                }
            });
        }

        // 7. LAPORAN_AKTIVITAS: Tambahkan tahun_ajaran_id
        if (Schema::hasTable('laporan_aktivitas')) {
            Schema::table('laporan_aktivitas', function (Blueprint $table) {
                if (!Schema::hasColumn('laporan_aktivitas', 'tahun_ajaran_id')) {
                    $table->foreignId('tahun_ajaran_id')->nullable()->after('user_id')->constrained('tahun_ajarans')->nullOnDelete();
                }
            });
        }

        // 8. NOTIFIKASIS: Tambahkan pengumuman_id
        if (Schema::hasTable('notifikasis')) {
            Schema::table('notifikasis', function (Blueprint $table) {
                if (!Schema::hasColumn('notifikasis', 'pengumuman_id')) {
                    $table->foreignId('pengumuman_id')->nullable()->after('guru_id')->constrained('pengumumans')->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('notifikasis') && Schema::hasColumn('notifikasis', 'pengumuman_id')) {
            Schema::table('notifikasis', function (Blueprint $table) {
                $table->dropForeign(['pengumuman_id']);
                $table->dropColumn('pengumuman_id');
            });
        }

        if (Schema::hasTable('laporan_aktivitas') && Schema::hasColumn('laporan_aktivitas', 'tahun_ajaran_id')) {
            Schema::table('laporan_aktivitas', function (Blueprint $table) {
                $table->dropForeign(['tahun_ajaran_id']);
                $table->dropColumn('tahun_ajaran_id');
            });
        }

        if (Schema::hasTable('perkembangan_siswas') && Schema::hasColumn('perkembangan_siswas', 'siswa_kelas_id')) {
            Schema::table('perkembangan_siswas', function (Blueprint $table) {
                $table->dropForeign(['siswa_kelas_id']);
                $table->dropColumn('siswa_kelas_id');
            });
        }

        if (Schema::hasTable('absensis')) {
            Schema::table('absensis', function (Blueprint $table) {
                if (Schema::hasColumn('absensis', 'guru_id')) {
                    $table->dropForeign(['guru_id']);
                    $table->dropColumn('guru_id');
                }
                if (Schema::hasColumn('absensis', 'siswa_kelas_id')) {
                    $table->dropForeign(['siswa_kelas_id']);
                    $table->dropColumn('siswa_kelas_id');
                }
            });
        }

        Schema::dropIfExists('wali_murids');
        Schema::dropIfExists('siswa_kelas');

        if (Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'tahun_ajaran_id')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->dropForeign(['tahun_ajaran_id']);
                $table->dropColumn('tahun_ajaran_id');
            });
        }

        Schema::dropIfExists('tahun_ajarans');
    }
};

