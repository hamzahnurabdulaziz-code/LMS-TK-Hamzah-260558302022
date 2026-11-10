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
       Schema::create('siswas', function (Blueprint $table) {
    $table->id();
    $table->string('nis')->unique();
    $table->string('nik')->nullable()->unique();
    $table->string('nama_lengkap');
    $table->enum('jenis_kelamin', ['L', 'P']);
    $table->string('tempat_lahir')->nullable();
    $table->date('tanggal_lahir')->nullable();
    $table->string('agama')->default('Islam');
    $table->text('alamat')->nullable();
    $table->string('nama_ayah')->nullable();
    $table->string('nama_ibu')->nullable();
    $table->string('nama_wali')->nullable();
    $table->string('no_telepon_orang_tua')->nullable();
    $table->string('kelas')->nullable();
    $table->string('tahun_ajaran')->nullable();
    $table->date('tanggal_masuk')->nullable();
    $table->string('foto')->nullable();
    $table->enum('status', ['aktif', 'lulus', 'keluar'])
        ->default('aktif');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('siswas');
    }
};
