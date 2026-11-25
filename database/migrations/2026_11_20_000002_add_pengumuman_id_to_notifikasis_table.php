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
        if (Schema::hasTable('notifikasis')) {
            Schema::table('notifikasis', function (Blueprint $table) {
                if (!Schema::hasColumn('notifikasis', 'pengumuman_id')) {
                    $table->foreignId('pengumuman_id')
                          ->nullable()
                          ->after('wali_murid_id')
                          ->constrained('pengumumans')
                          ->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('notifikasis')) {
            Schema::table('notifikasis', function (Blueprint $table) {
                if (Schema::hasColumn('notifikasis', 'pengumuman_id')) {
                    $table->dropForeign(['pengumuman_id']);
                    $table->dropColumn('pengumuman_id');
                }
            });
        }
    }
};
