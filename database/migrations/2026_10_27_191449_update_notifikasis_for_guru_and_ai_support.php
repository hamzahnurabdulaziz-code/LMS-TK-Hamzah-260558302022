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
        Schema::table('notifikasis', function (Blueprint $table) {
            if (!Schema::hasColumn('notifikasis', 'guru_id')) {
                $table->foreignId('guru_id')->nullable()->after('user_id')->constrained('gurus')->nullOnDelete();
            }
            if (!Schema::hasColumn('notifikasis', 'tipe')) {
                $table->string('tipe', 50)->default('info')->after('isi');
            }
            if (!Schema::hasColumn('notifikasis', 'link_url')) {
                $table->string('link_url', 255)->nullable()->after('tipe');
            }
        });

        Schema::table('notifikasis', function (Blueprint $table) {
            $table->foreignId('wali_murid_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifikasis', function (Blueprint $table) {
            if (Schema::hasColumn('notifikasis', 'link_url')) {
                $table->dropColumn('link_url');
            }
            if (Schema::hasColumn('notifikasis', 'tipe')) {
                $table->dropColumn('tipe');
            }
            if (Schema::hasColumn('notifikasis', 'guru_id')) {
                $table->dropConstrainedForeignId('guru_id');
            }
        });

        if (
            Schema::hasColumn('notifikasis', 'wali_murid_id')
            && \Illuminate\Support\Facades\DB::table('notifikasis')->whereNull('wali_murid_id')->count() === 0
        ) {
            Schema::table('notifikasis', function (Blueprint $table) {
                $table->foreignId('wali_murid_id')->nullable(false)->change();
            });
        }
    }
};
