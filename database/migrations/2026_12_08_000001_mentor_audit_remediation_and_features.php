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
        $isMysqlFamily = in_array($driver, ['mysql', 'mariadb'], true);

        // 1. Perlebar kelas.tingkat ke VARCHAR(30) agar konsisten dengan tingkat kanonik & dinamis
        if ($isMysqlFamily && Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'tingkat')) {
            DB::statement("ALTER TABLE `kelas` MODIFY COLUMN `tingkat` VARCHAR(30) NULL DEFAULT 'TK-A'");
        }

        // 1b. Pastikan default users.role selalu least-privilege ('wali_murid', bukan 'admin')
        if ($isMysqlFamily && Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(255) NOT NULL DEFAULT 'wali_murid'");
        }

        // 2. Kolom persetujuan surat izin pada absensis (pending / approved / rejected)
        if (Schema::hasTable('absensis')) {
            Schema::table('absensis', function (Blueprint $table) {
                if (!Schema::hasColumn('absensis', 'approval_status')) {
                    $table->string('approval_status', 20)->nullable()->index()->after('keterangan');
                }
                if (!Schema::hasColumn('absensis', 'approved_by')) {
                    $table->foreignId('approved_by')
                        ->nullable()
                        ->after('approval_status')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('absensis', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
                if (!Schema::hasColumn('absensis', 'catatan_persetujuan')) {
                    $table->string('catatan_persetujuan', 255)->nullable()->after('approved_at');
                }
            });
        }

        // 3. Pengayaan jadwals untuk CRUD Agenda Sekolah (target kelas, pembuat, kategori, publish)
        if (Schema::hasTable('jadwals')) {
            Schema::table('jadwals', function (Blueprint $table) {
                if (!Schema::hasColumn('jadwals', 'kategori')) {
                    $table->string('kategori', 50)->default('Akademik')->after('kegiatan');
                }
                if (!Schema::hasColumn('jadwals', 'kelas_id')) {
                    $table->foreignId('kelas_id')
                        ->nullable()
                        ->after('sasaran')
                        ->constrained('kelas')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('jadwals', 'created_by')) {
                    $table->foreignId('created_by')
                        ->nullable()
                        ->after('kelas_id')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('jadwals', 'is_published')) {
                    $table->boolean('is_published')->default(true)->index()->after('created_by');
                }
            });
        }

        // 4. Kolom tipe_aktivitas pada laporan_aktivitas (preview vs print_request vs download)
        if (Schema::hasTable('laporan_aktivitas') && !Schema::hasColumn('laporan_aktivitas', 'tipe_aktivitas')) {
            Schema::table('laporan_aktivitas', function (Blueprint $table) {
                $table->string('tipe_aktivitas', 30)->default('preview')->index()->after('jenis_laporan');
            });
        }

        // 5. Composite indexes notifikasis sesuai pola query ownedBy()->latest() & unread count
        if (Schema::hasTable('notifikasis')) {
            $this->addIndexIfMissing('notifikasis', 'notifikasis_user_created_idx', function (Blueprint $table) {
                $table->index(['user_id', 'created_at'], 'notifikasis_user_created_idx');
            });
            $this->addIndexIfMissing('notifikasis', 'notifikasis_wali_created_idx', function (Blueprint $table) {
                $table->index(['wali_murid_id', 'created_at'], 'notifikasis_wali_created_idx');
            });
            if (Schema::hasColumn('notifikasis', 'guru_id')) {
                $this->addIndexIfMissing('notifikasis', 'notifikasis_guru_created_idx', function (Blueprint $table) {
                    $table->index(['guru_id', 'created_at'], 'notifikasis_guru_created_idx');
                });
            }
            $this->addIndexIfMissing('notifikasis', 'notifikasis_owner_scope_idx', function (Blueprint $table) {
                $table->index(['user_id', 'wali_murid_id', 'dibaca_pada'], 'notifikasis_owner_scope_idx');
            });

            // 6. Koreksi aman idempoten BUG-01: perbaiki user_id pada notifikasi milik wali_murid_id
            // Hanya jika wali_murid_id terbukti merujuk ke tabel walis; tidak mereset dibaca_pada.
            if (Schema::hasTable('walis')) {
                $waliMap = DB::table('walis')->pluck('user_id', 'id');
                if ($waliMap->isNotEmpty()) {
                    DB::table('notifikasis')
                        ->whereNotNull('wali_murid_id')
                        ->select(['id', 'user_id', 'wali_murid_id'])
                        ->orderBy('id')
                        ->chunkById(500, function ($rows) use ($waliMap) {
                            foreach ($rows as $row) {
                                if (!$waliMap->has($row->wali_murid_id)) {
                                    continue;
                                }
                                $expectedUserId = $waliMap->get($row->wali_murid_id);
                                $current = $row->user_id !== null ? (int) $row->user_id : null;
                                $expected = $expectedUserId !== null ? (int) $expectedUserId : null;
                                if ($current !== $expected) {
                                    DB::table('notifikasis')
                                        ->where('id', $row->id)
                                        ->update(['user_id' => $expected]);
                                }
                            }
                        });
                }
            }
        }

        // 7. Backfill sinkronisasi kolom legacy ganda secara non-destruktif
        $this->backfillLegacyColumns();
    }

    public function down(): void
    {
        if (Schema::hasTable('notifikasis')) {
            $this->dropIndexIfExists('notifikasis', 'notifikasis_owner_scope_idx');
            $this->dropIndexIfExists('notifikasis', 'notifikasis_guru_created_idx');
            $this->dropIndexIfExists('notifikasis', 'notifikasis_wali_created_idx');
            $this->dropIndexIfExists('notifikasis', 'notifikasis_user_created_idx');
        }

        if (Schema::hasTable('laporan_aktivitas') && Schema::hasColumn('laporan_aktivitas', 'tipe_aktivitas')) {
            Schema::table('laporan_aktivitas', function (Blueprint $table) {
                $table->dropColumn('tipe_aktivitas');
            });
        }

        if (Schema::hasTable('jadwals')) {
            Schema::table('jadwals', function (Blueprint $table) {
                if (Schema::hasColumn('jadwals', 'created_by')) {
                    $table->dropConstrainedForeignId('created_by');
                }
                if (Schema::hasColumn('jadwals', 'kelas_id')) {
                    $table->dropConstrainedForeignId('kelas_id');
                }
                foreach (['is_published', 'kategori'] as $col) {
                    if (Schema::hasColumn('jadwals', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('absensis')) {
            Schema::table('absensis', function (Blueprint $table) {
                if (Schema::hasColumn('absensis', 'approved_by')) {
                    $table->dropConstrainedForeignId('approved_by');
                }
                foreach (['catatan_persetujuan', 'approved_at', 'approval_status'] as $col) {
                    if (Schema::hasColumn('absensis', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }

    private function backfillLegacyColumns(): void
    {
        if (Schema::hasTable('siswas')) {
            if (Schema::hasColumn('siswas', 'foto') && Schema::hasColumn('siswas', 'foto_profil')) {
                DB::table('siswas')
                    ->whereNull('foto_profil')
                    ->whereNotNull('foto')
                    ->update(['foto_profil' => DB::raw('foto')]);
                DB::table('siswas')
                    ->whereNull('foto')
                    ->whereNotNull('foto_profil')
                    ->update(['foto' => DB::raw('foto_profil')]);
            }
            if (
                Schema::hasColumn('siswas', 'no_telepon_orang_tua')
                && Schema::hasColumn('siswas', 'no_hp_orang_tua')
            ) {
                DB::table('siswas')
                    ->whereNull('no_hp_orang_tua')
                    ->whereNotNull('no_telepon_orang_tua')
                    ->update(['no_hp_orang_tua' => DB::raw('no_telepon_orang_tua')]);
                DB::table('siswas')
                    ->whereNull('no_telepon_orang_tua')
                    ->whereNotNull('no_hp_orang_tua')
                    ->update(['no_telepon_orang_tua' => DB::raw('no_hp_orang_tua')]);
            }
        }

        if (Schema::hasTable('gurus')) {
            if (Schema::hasColumn('gurus', 'no_telepon') && Schema::hasColumn('gurus', 'no_hp')) {
                DB::table('gurus')
                    ->whereNull('no_hp')
                    ->whereNotNull('no_telepon')
                    ->update(['no_hp' => DB::raw('no_telepon')]);
                DB::table('gurus')
                    ->whereNull('no_telepon')
                    ->whereNotNull('no_hp')
                    ->update(['no_telepon' => DB::raw('no_hp')]);
            }
        }

        if (
            Schema::hasTable('tahun_ajarans')
            && Schema::hasColumn('tahun_ajarans', 'tanggal_mulai')
            && Schema::hasColumn('tahun_ajarans', 'tanggal_selesai')
        ) {
            $missingDates = DB::table('tahun_ajarans')
                ->where(function ($q) {
                    $q->whereNull('tanggal_mulai')->orWhereNull('tanggal_selesai');
                })
                ->get(['id', 'nama', 'tanggal_mulai', 'tanggal_selesai']);

            foreach ($missingDates as $ta) {
                if (preg_match('/^(\d{4})\s*\/\s*(\d{4})$/', trim((string) $ta->nama), $matches)) {
                    $startYear = (int) $matches[1];
                    $endYear = (int) $matches[2];
                    if ($endYear >= $startYear) {
                        DB::table('tahun_ajarans')
                            ->where('id', $ta->id)
                            ->update([
                                'tanggal_mulai' => $ta->tanggal_mulai ?: sprintf('%04d-07-01', $startYear),
                                'tanggal_selesai' => $ta->tanggal_selesai ?: sprintf('%04d-06-30', $endYear),
                            ]);
                    }
                }
            }
        }
    }

    private function addIndexIfMissing(string $table, string $indexName, callable $callback): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        if (Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, $callback);
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        if (!Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($indexName) {
            $table->dropIndex($indexName);
        });
    }
};
