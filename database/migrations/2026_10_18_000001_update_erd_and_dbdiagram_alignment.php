<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for full dbdiagram and ERD alignment.
     */
    public function up(): void
    {
        // 1. perkembangan_siswas: add status_bagikan
        if (Schema::hasTable('perkembangan_siswas')) {
            Schema::table('perkembangan_siswas', function (Blueprint $table) {
                if (!Schema::hasColumn('perkembangan_siswas', 'status_bagikan')) {
                    $table->enum('status_bagikan', ['sudah_dibagikan', 'draft', 'belum_dibagikan'])
                        ->default('sudah_dibagikan')
                        ->after('rekomendasi');
                }
            });
        }

        // 2. pengumumans: add target and status
        if (Schema::hasTable('pengumumans')) {
            Schema::table('pengumumans', function (Blueprint $table) {
                if (!Schema::hasColumn('pengumumans', 'target')) {
                    $table->string('target', 100)->default('Semua')->after('kategori');
                }
                if (!Schema::hasColumn('pengumumans', 'status')) {
                    $table->string('status', 30)->default('published')->after('tanggal_publish');
                }
            });
        }

        // 3. siswas: add nama_orang_tua and no_hp_orang_tua (from dbdiagram)
        if (Schema::hasTable('siswas')) {
            Schema::table('siswas', function (Blueprint $table) {
                if (!Schema::hasColumn('siswas', 'nama_orang_tua')) {
                    $table->string('nama_orang_tua', 255)->nullable()->after('alamat');
                }
                if (!Schema::hasColumn('siswas', 'no_hp_orang_tua')) {
                    $table->string('no_hp_orang_tua', 20)->nullable()->after('nama_orang_tua');
                }
            });
        }

        // 4. gurus: add status and no_hp (from dbdiagram)
        if (Schema::hasTable('gurus')) {
            Schema::table('gurus', function (Blueprint $table) {
                if (!Schema::hasColumn('gurus', 'no_hp')) {
                    $table->string('no_hp', 20)->nullable()->after('jabatan');
                }
                if (!Schema::hasColumn('gurus', 'status')) {
                    $table->enum('status', ['aktif', 'nonaktif'])->default('aktif')->after('no_hp');
                }
            });
        }

        // 5. laporan_aktivitas (from dbdiagram)
        if (!Schema::hasTable('laporan_aktivitas')) {
            Schema::create('laporan_aktivitas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('jenis_laporan', 100);
                $table->date('periode_mulai')->nullable();
                $table->date('periode_selesai')->nullable();
                $table->string('file_laporan', 255)->nullable();
                $table->timestamp('dicetak_pada')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_aktivitas');

        if (Schema::hasTable('gurus')) {
            Schema::table('gurus', function (Blueprint $table) {
                if (Schema::hasColumn('gurus', 'status')) {
                    $table->dropColumn('status');
                }
                if (Schema::hasColumn('gurus', 'no_hp')) {
                    $table->dropColumn('no_hp');
                }
            });
        }

        if (Schema::hasTable('siswas')) {
            Schema::table('siswas', function (Blueprint $table) {
                if (Schema::hasColumn('siswas', 'no_hp_orang_tua')) {
                    $table->dropColumn('no_hp_orang_tua');
                }
                if (Schema::hasColumn('siswas', 'nama_orang_tua')) {
                    $table->dropColumn('nama_orang_tua');
                }
            });
        }

        if (Schema::hasTable('pengumumans')) {
            Schema::table('pengumumans', function (Blueprint $table) {
                if (Schema::hasColumn('pengumumans', 'status')) {
                    $table->dropColumn('status');
                }
                if (Schema::hasColumn('pengumumans', 'target')) {
                    $table->dropColumn('target');
                }
            });
        }

        if (Schema::hasTable('perkembangan_siswas')) {
            Schema::table('perkembangan_siswas', function (Blueprint $table) {
                if (Schema::hasColumn('perkembangan_siswas', 'status_bagikan')) {
                    $table->dropColumn('status_bagikan');
                }
            });
        }
    }
};
