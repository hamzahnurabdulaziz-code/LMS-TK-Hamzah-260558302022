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

        // 1. Kegiatans: dukung pembuatan kegiatan langsung oleh Administrator (tanpa guru palsu)
        if (Schema::hasTable('kegiatans')) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->dropForeignKeysOnColumn('kegiatans', 'guru_id');
                DB::statement('ALTER TABLE `kegiatans` MODIFY COLUMN `guru_id` BIGINT UNSIGNED NULL');
                DB::statement('ALTER TABLE `kegiatans` ADD CONSTRAINT `kegiatans_guru_id_restrict_fk` FOREIGN KEY (`guru_id`) REFERENCES `gurus`(`id`) ON DELETE RESTRICT');
            } else {
                Schema::table('kegiatans', function (Blueprint $table) {
                    $table->unsignedBigInteger('guru_id')->nullable()->change();
                });
            }

            if (!Schema::hasColumn('kegiatans', 'created_by_user_id')) {
                Schema::table('kegiatans', function (Blueprint $table) {
                    $table->foreignId('created_by_user_id')
                        ->nullable()
                        ->after('guru_id')
                        ->constrained('users')
                        ->nullOnDelete();
                });
            }
        }

        // 1b. Penilaian Siswas: izinkan guru_id nullable agar Admin dapat menyimpan rapor kelas tanpa wali kelas
        if (Schema::hasTable('penilaian_siswas')) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->dropForeignKeysOnColumn('penilaian_siswas', 'guru_id');
                DB::statement('ALTER TABLE `penilaian_siswas` MODIFY COLUMN `guru_id` BIGINT UNSIGNED NULL');
                DB::statement('ALTER TABLE `penilaian_siswas` ADD CONSTRAINT `penilaian_siswas_guru_id_null_fk` FOREIGN KEY (`guru_id`) REFERENCES `gurus`(`id`) ON DELETE SET NULL');
            } else {
                Schema::table('penilaian_siswas', function (Blueprint $table) {
                    $table->unsignedBigInteger('guru_id')->nullable()->change();
                });
            }
        }

        // 2. Siswas: NISN opsional unik (string agar leading zero terjaga) & email_wali terpercaya dari sekolah
        if (Schema::hasTable('siswas')) {
            Schema::table('siswas', function (Blueprint $table) {
                if (!Schema::hasColumn('siswas', 'nisn')) {
                    $table->string('nisn', 20)->nullable()->unique()->after('nis');
                }
                if (!Schema::hasColumn('siswas', 'email_wali')) {
                    $table->string('email_wali', 150)->nullable()->index()->after('no_hp_orang_tua');
                }
            });
        }

        // 2b. Walis: status verifikasi akun & catatan klaim anak saat pendaftaran mandiri
        if (Schema::hasTable('walis')) {
            Schema::table('walis', function (Blueprint $table) {
                if (!Schema::hasColumn('walis', 'verification_status')) {
                    $table->string('verification_status', 30)->default('terverifikasi')->index()->after('pekerjaan');
                }
                if (!Schema::hasColumn('walis', 'catatan_pengajuan')) {
                    $table->text('catatan_pengajuan')->nullable()->after('verification_status');
                }
            });
        }

        // 3. Siswa-Wali Pivot: status verifikasi hubungan agar wali mendaftar mandiri tanpa akses data anak sebelum terbukti
        if (Schema::hasTable('siswa_wali_murid')) {
            Schema::table('siswa_wali_murid', function (Blueprint $table) {
                if (!Schema::hasColumn('siswa_wali_murid', 'status')) {
                    // Data lama bawaan sekolah tetap 'terverifikasi'
                    $table->string('status', 30)->default('terverifikasi')->index()->after('hubungan');
                }
                if (!Schema::hasColumn('siswa_wali_murid', 'verification_method')) {
                    $table->string('verification_method', 50)->nullable()->after('status');
                }
                if (!Schema::hasColumn('siswa_wali_murid', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable()->after('verification_method');
                }
                if (!Schema::hasColumn('siswa_wali_murid', 'verified_by')) {
                    $table->foreignId('verified_by')
                        ->nullable()
                        ->after('verified_at')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('siswa_wali_murid', 'catatan_admin')) {
                    $table->string('catatan_admin', 255)->nullable()->after('verified_by');
                }
            });

            DB::table('siswa_wali_murid')
                ->whereNull('verified_at')
                ->where('status', 'terverifikasi')
                ->update([
                    'verified_at' => now(),
                    'verification_method' => 'legacy_verified',
                ]);
        }

        // 4. Siswa Invites: dukung pencabutan kode undangan opsional
        if (Schema::hasTable('siswa_invites') && !Schema::hasColumn('siswa_invites', 'revoked_at')) {
            Schema::table('siswa_invites', function (Blueprint $table) {
                $table->timestamp('revoked_at')->nullable()->index()->after('used_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('siswa_invites') && Schema::hasColumn('siswa_invites', 'revoked_at')) {
            Schema::table('siswa_invites', function (Blueprint $table) {
                $table->dropColumn('revoked_at');
            });
        }

        if (Schema::hasTable('siswa_wali_murid')) {
            Schema::table('siswa_wali_murid', function (Blueprint $table) {
                if (Schema::hasColumn('siswa_wali_murid', 'verified_by')) {
                    $table->dropConstrainedForeignId('verified_by');
                }
                foreach (['catatan_admin', 'verified_at', 'verification_method', 'status'] as $col) {
                    if (Schema::hasColumn('siswa_wali_murid', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('walis')) {
            Schema::table('walis', function (Blueprint $table) {
                foreach (['catatan_pengajuan', 'verification_status'] as $col) {
                    if (Schema::hasColumn('walis', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('siswas')) {
            Schema::table('siswas', function (Blueprint $table) {
                if (Schema::hasColumn('siswas', 'email_wali')) {
                    $table->dropColumn('email_wali');
                }
                if (Schema::hasColumn('siswas', 'nisn')) {
                    $table->dropColumn('nisn');
                }
            });
        }

        if (Schema::hasTable('penilaian_siswas') && in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $fallbackGuruId = DB::table('gurus')->min('id');
            if ($fallbackGuruId !== null) {
                DB::table('penilaian_siswas')->whereNull('guru_id')->update(['guru_id' => $fallbackGuruId]);
                $this->dropForeignKeysOnColumn('penilaian_siswas', 'guru_id');
                DB::statement('ALTER TABLE `penilaian_siswas` MODIFY COLUMN `guru_id` BIGINT UNSIGNED NOT NULL');
                DB::statement('ALTER TABLE `penilaian_siswas` ADD CONSTRAINT `penilaian_siswas_guru_id_foreign` FOREIGN KEY (`guru_id`) REFERENCES `gurus`(`id`) ON DELETE CASCADE');
            }
        }

        if (Schema::hasTable('kegiatans')) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $fallbackGuruId = DB::table('gurus')->min('id');
                if ($fallbackGuruId !== null) {
                    DB::table('kegiatans')->whereNull('guru_id')->update(['guru_id' => $fallbackGuruId]);
                    $this->dropForeignKeysOnColumn('kegiatans', 'guru_id');
                    DB::statement('ALTER TABLE `kegiatans` MODIFY COLUMN `guru_id` BIGINT UNSIGNED NOT NULL');
                    DB::statement('ALTER TABLE `kegiatans` ADD CONSTRAINT `kegiatans_guru_id_foreign` FOREIGN KEY (`guru_id`) REFERENCES `gurus`(`id`) ON DELETE CASCADE');
                }
            }
            if (Schema::hasColumn('kegiatans', 'created_by_user_id')) {
                Schema::table('kegiatans', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('created_by_user_id');
                });
            }
        }
    }

    private function dropForeignKeysOnColumn(string $table, string $column): void
    {
        $fks = DB::select(
            'SELECT DISTINCT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, $column]
        );

        foreach ($fks as $fk) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }
    }
};
