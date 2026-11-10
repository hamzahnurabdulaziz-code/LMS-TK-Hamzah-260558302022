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
        Schema::create('gurus', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->unique()
        ->constrained()->nullOnDelete();
    $table->string('nip')->nullable()->unique();
    $table->string('nama_lengkap');
    $table->enum('jenis_kelamin', ['L', 'P']);
    $table->string('tempat_lahir')->nullable();
    $table->date('tanggal_lahir')->nullable();
    $table->string('email')->nullable();
    $table->string('no_telepon')->nullable();
    $table->text('alamat')->nullable();
   $table->string('jabatan')->default('Guru');
    $table->string('foto')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gurus');
    }
};
