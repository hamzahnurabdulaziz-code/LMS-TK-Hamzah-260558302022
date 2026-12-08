<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wali_murids') && DB::table('wali_murids')->count() === 0) {
            $hasIncomingFk = false;

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $refs = DB::select(
                    'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = ? LIMIT 1',
                    ['wali_murids']
                );
                $hasIncomingFk = !empty($refs);
            }

            if (!$hasIncomingFk) {
                Schema::dropIfExists('wali_murids');
            }
        }

        if (Schema::hasTable('password_reset_tokens') && Schema::hasColumn('password_reset_tokens', 'code')) {
            Schema::table('password_reset_tokens', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }

    public function down(): void
    {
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

        if (Schema::hasTable('password_reset_tokens') && !Schema::hasColumn('password_reset_tokens', 'code')) {
            Schema::table('password_reset_tokens', function (Blueprint $table) {
                $table->string('code')->nullable()->after('token');
            });
        }
    }
};
