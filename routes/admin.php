<?php

use App\Livewire\Guru;
use App\Livewire\Kelas;
use App\Livewire\TahunAjaran;
use App\Livewire\Actions\GuruAction;
use App\Livewire\Actions\KelasAction;
use App\Livewire\Actions\TahunAjaranAction;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes (TKIT Al-Kautsar)
|--------------------------------------------------------------------------
|
| Rute administrasi institusi dan tata kelola master data sekolah
| menggunakan Full-Page Livewire Components:
| - Master Data Tenaga Pendidik / Guru
| - Data Kelas / Rombongan Belajar
| - Pengaturan Tahun Ajaran Multi-Tahun & Aktivasi Periode Aktif
|
*/

Route::middleware(['auth', 'role:guru,admin'])->group(function () {
    // Master Data Guru (Full-Page Livewire Components)
    Route::get('/gurus', Guru\Index::class)->name('gurus.index');
    Route::get('/gurus/create', Guru\Create::class)->name('gurus.create');
    Route::get('/gurus/{guru}', Guru\Show::class)->name('gurus.show');
    Route::get('/gurus/{guru}/edit', Guru\Edit::class)->name('gurus.edit');
    Route::post('/gurus', [GuruAction::class, 'store'])->name('gurus.store');
    Route::put('/gurus/{guru}', [GuruAction::class, 'update'])->name('gurus.update');
    Route::delete('/gurus/{guru}', [GuruAction::class, 'destroy'])->name('gurus.destroy');

    // Data Kelas / Rombel (Full-Page Livewire Components)
    Route::get('/kelas', Kelas\Index::class)->name('kelas.index');
    Route::get('/kelas/create', Kelas\Create::class)->name('kelas.create');
    Route::get('/kelas/{kela}', Kelas\Show::class)->name('kelas.show');
    Route::get('/kelas/{kela}/edit', Kelas\Edit::class)->name('kelas.edit');
    Route::post('/kelas', [KelasAction::class, 'store'])->name('kelas.store');
    Route::put('/kelas/{kela}', [KelasAction::class, 'update'])->name('kelas.update');
    Route::delete('/kelas/{kela}', [KelasAction::class, 'destroy'])->name('kelas.destroy');

    // Pengelolaan Tahun Ajaran Multi-Tahun (Full-Page Livewire Components)
    Route::get('/tahun-ajaran', TahunAjaran\Index::class)->name('tahun-ajaran.index');
    Route::get('/tahun-ajaran/create', TahunAjaran\Create::class)->name('tahun-ajaran.create');
    Route::get('/tahun-ajaran/{tahunAjaran}/edit', TahunAjaran\Edit::class)->name('tahun-ajaran.edit');
    Route::post('/tahun-ajaran', [TahunAjaranAction::class, 'store'])->name('tahun-ajaran.store');
    Route::put('/tahun-ajaran/{tahunAjaran}', [TahunAjaranAction::class, 'update'])->name('tahun-ajaran.update');
    Route::delete('/tahun-ajaran/{tahunAjaran}', [TahunAjaranAction::class, 'destroy'])->name('tahun-ajaran.destroy');
    Route::post('/tahun-ajaran/{tahunAjaran}/activate', [TahunAjaranAction::class, 'activate'])
        ->name('tahun-ajaran.activate');
});
