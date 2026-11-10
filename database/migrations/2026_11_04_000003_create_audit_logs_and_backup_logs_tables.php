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
        // 14. AUDIT_LOGS (Pencatatan Jejak Aktivitas Penting Sistem)
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 60); // login, logout, create, update, delete, backup, restore
                $table->string('nama_tabel', 80)->nullable();
                $table->unsignedBigInteger('record_id')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'aksi']);
                $table->index('created_at');
            });
        }

        // 15. BACKUP_LOGS (Pencatatan Metadata & Status Pencadangan Data Permanen)
        if (!Schema::hasTable('backup_logs')) {
            Schema::create('backup_logs', function (Blueprint $table) {
                $table->id();
                $table->string('jenis', 20)->default('database'); // database, files, full
                $table->string('status', 20)->default('pending'); // pending, success, failed
                $table->dateTime('started_at')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->string('file_path', 512)->nullable();
                $table->unsignedBigInteger('file_size')->nullable(); // Dalam bytes
                $table->string('checksum', 128)->nullable(); // SHA-256 hash
                $table->text('error_message')->nullable();
                $table->timestamps();

                $table->index(['jenis', 'status']);
                $table->index('created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
        Schema::dropIfExists('audit_logs');
    }
};

