<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gurus')) {
            DB::table('gurus')->where('nip', '')->update(['nip' => null]);
            DB::table('gurus')->where('email', '')->update(['email' => null]);
            DB::table('gurus')->where('status', 'nonaktif')->update([
                'status' => 'tidak_aktif',
                'is_active' => false,
            ]);

            Schema::table('gurus', function (Blueprint $table) {
                if (Schema::hasColumn('gurus', 'no_hp')) {
                    $table->string('no_hp', 30)->nullable()->change();
                }
                if (!Schema::hasColumn('gurus', 'tanggal_mulai_mengajar')) {
                    $table->date('tanggal_mulai_mengajar')->nullable()->after('jabatan');
                }
                if (!Schema::hasColumn('gurus', 'can_manage_teachers')) {
                    $table->boolean('can_manage_teachers')->default(false)->after('is_active');
                }
            });

            if (!$this->indexExists('gurus', 'gurus_email_unique')) {
                Schema::table('gurus', function (Blueprint $table) {
                    $table->unique('email', 'gurus_email_unique');
                });
            }

            if (!$this->indexExists('gurus', 'gurus_status_active_idx')) {
                Schema::table('gurus', function (Blueprint $table) {
                    $table->index(['status', 'is_active'], 'gurus_status_active_idx');
                });
            }
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'account_status')) {
                    $table->string('account_status', 30)->default('active')->after('role');
                }
            });

            if (Schema::hasTable('gurus')) {
                $inactiveUserIds = DB::table('gurus')
                    ->whereNotNull('user_id')
                    ->where(function ($q) {
                        $q->where('is_active', false)
                            ->orWhereIn('status', ['tidak_aktif', 'arsip', 'nonaktif']);
                    })
                    ->pluck('user_id')
                    ->filter()
                    ->all();

                if (!empty($inactiveUserIds)) {
                    DB::table('users')
                        ->whereIn('id', $inactiveUserIds)
                        ->where('role', 'guru')
                        ->update(['account_status' => 'inactive']);
                }
            }
        }

        if (!Schema::hasTable('guru_invitations')) {
            Schema::create('guru_invitations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('email', 191)->index();
                $table->string('token_hash', 64)->unique();
                $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('expires_at');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('last_sent_at')->nullable();
                $table->string('send_error', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('riwayat_mengajar_gurus')) {
            Schema::create('riwayat_mengajar_gurus', function (Blueprint $table) {
                $table->id();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
                $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajarans')->nullOnDelete();
                $table->string('nama_kelas', 150);
                $table->string('tahun_ajaran', 60);
                $table->string('jabatan', 100)->default('Wali Kelas');
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('status', 30)->default('aktif');
                $table->string('catatan', 255)->nullable();
                $table->timestamps();

                $table->index(['guru_id', 'tahun_ajaran_id', 'status'], 'riwayat_guru_ta_status_idx');
            });

            if (Schema::hasTable('kelas')) {
                $kelasWithWali = DB::table('kelas')
                    ->whereNotNull('wali_kelas_id')
                    ->get();

                $taNames = Schema::hasTable('tahun_ajarans')
                    ? DB::table('tahun_ajarans')->pluck('nama', 'id')->toArray()
                    : [];

                foreach ($kelasWithWali as $kls) {
                    $taNama = $taNames[$kls->tahun_ajaran_id] ?? ($kls->tahun_ajaran ?? '2026/2027');
                    $exists = DB::table('riwayat_mengajar_gurus')
                        ->where('guru_id', $kls->wali_kelas_id)
                        ->where('kelas_id', $kls->id)
                        ->where('tahun_ajaran_id', $kls->tahun_ajaran_id)
                        ->exists();

                    if (!$exists) {
                        DB::table('riwayat_mengajar_gurus')->insert([
                            'guru_id' => $kls->wali_kelas_id,
                            'kelas_id' => $kls->id,
                            'tahun_ajaran_id' => $kls->tahun_ajaran_id,
                            'nama_kelas' => $kls->nama_kelas,
                            'tahun_ajaran' => $taNama,
                            'jabatan' => 'Wali Kelas',
                            'tanggal_mulai' => now()->toDateString(),
                            'status' => ($kls->status ?? 'aktif') === 'aktif' ? 'aktif' : 'selesai',
                            'catatan' => 'Sinkronisasi awal penugasan wali kelas',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }

        if (!Schema::hasTable('school_settings')) {
            Schema::create('school_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('group', 50)->default('general')->index();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
        Schema::dropIfExists('riwayat_mengajar_gurus');
        Schema::dropIfExists('guru_invitations');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'account_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('account_status');
            });
        }

        if (Schema::hasTable('gurus')) {
            if ($this->indexExists('gurus', 'gurus_email_unique')) {
                Schema::table('gurus', function (Blueprint $table) {
                    $table->dropUnique('gurus_email_unique');
                });
            }
            if ($this->indexExists('gurus', 'gurus_status_active_idx')) {
                Schema::table('gurus', function (Blueprint $table) {
                    $table->dropIndex('gurus_status_active_idx');
                });
            }

            Schema::table('gurus', function (Blueprint $table) {
                if (Schema::hasColumn('gurus', 'can_manage_teachers')) {
                    $table->dropColumn('can_manage_teachers');
                }
                if (Schema::hasColumn('gurus', 'tanggal_mulai_mengajar')) {
                    $table->dropColumn('tanggal_mulai_mengajar');
                }
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        try {
            $indexes = Schema::getIndexes($table);
            foreach ($indexes as $index) {
                if (($index['name'] ?? '') === $indexName) {
                    return true;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
};
