<?php

use App\Livewire\Guru;
use App\Livewire\KategoriKegiatan;
use App\Livewire\Kelas;
use App\Livewire\Settings;
use App\Livewire\Setup\InitialSetup;
use App\Livewire\System\AuditMonitor;
use App\Livewire\TahunAjaran;
use App\Livewire\WaliManagement;
use App\Livewire\Actions\GuruAction;
use App\Livewire\Actions\KelasAction;
use App\Livewire\Actions\SiswaAction;
use App\Livewire\Actions\TahunAjaranAction;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin & Master Data Routes (TKIT Al-Kautsar)
|--------------------------------------------------------------------------
| Memisahkan jalur baca (guru & admin) dari jalur tulis sensitif (admin /
| policy terverifikasi) sesuai prinsip least privilege.
*/

// Rute Baca & Aksi Terproteksi Policy (Guru Pengelola dengan permission atau Admin)
Route::middleware(['auth', 'role:guru,admin'])->group(function () {
    // Master Data Guru (baca & aksi yang divalidasi ketat via GuruPolicy)
    Route::get('/gurus', Guru\Index::class)->name('gurus.index');
    Route::get('/gurus/create', Guru\Create::class)->name('gurus.create');
    Route::get('/gurus/import', Guru\Import::class)->name('gurus.import');
    Route::get('/gurus/template', [GuruAction::class, 'downloadTemplate'])->name('gurus.template.clean');
    Route::get('/gurus/export', [GuruAction::class, 'exportExcel'])->name('gurus.export.clean');
    Route::get('/gurus/pdf', [GuruAction::class, 'downloadPdf'])->name('gurus.pdf.clean');
    Route::get('/gurus-template', [GuruAction::class, 'downloadTemplate'])->name('gurus.template');
    Route::get('/gurus-export', [GuruAction::class, 'exportExcel'])->name('gurus.export');
    Route::get('/gurus-pdf', [GuruAction::class, 'downloadPdf'])->name('gurus.pdf');
    Route::get('/gurus/{guru}', Guru\Show::class)->whereNumber('guru')->name('gurus.show');
    Route::get('/gurus/{guru}/edit', Guru\Edit::class)->whereNumber('guru')->name('gurus.edit');
    Route::get('/gurus/{guru}/riwayat-mengajar', Guru\RiwayatMengajar::class)
        ->whereNumber('guru')
        ->name('gurus.riwayat');
    Route::post('/gurus', [GuruAction::class, 'store'])->name('gurus.store');
    Route::put('/gurus/{guru}', [GuruAction::class, 'update'])->whereNumber('guru')->name('gurus.update');

    // Data Kelas / Rombel (baca + tambah kelas via KelasPolicy)
    Route::get('/kelas', Kelas\Index::class)->name('kelas.index');
    Route::get('/kelas/create', Kelas\Create::class)->name('kelas.create');
    Route::get('/kelas/{kelas}', Kelas\Show::class)->whereNumber('kelas')->name('kelas.show');
    Route::post('/kelas', [KelasAction::class, 'store'])->name('kelas.store');

    // Tahun Ajaran (daftar baca untuk guru/admin)
    Route::get('/tahun-ajaran', TahunAjaran\Index::class)->name('tahun-ajaran.index');
});

// Rute Eksklusif Administrator dengan Penolakan HTTP 403 Ketat di Level Middleware
Route::middleware(['auth', 'can:admin-only'])->group(function () {
    Route::get('/setup-sekolah', InitialSetup::class)->name('setup.index');
    Route::get('/kelas-promosi', Kelas\Promosi::class)->name('kelas.promosi');
    Route::get('/kategori-kegiatan', KategoriKegiatan\Index::class)->name('kategori-kegiatan.index');
    Route::get('/audit-monitoring', AuditMonitor::class)->name('system.audit');
    Route::get('/pengaturan-sekolah', Settings\Index::class)->name('settings.index');
});

// Rute Administrasi Sensitif — Eksklusif Administrator
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Hapus permanen Guru & Siswa hanya oleh Administrator
    Route::delete('/gurus/{guru}', [GuruAction::class, 'destroy'])->whereNumber('guru')->name('gurus.destroy');
    Route::delete('/siswa/{siswa}', [SiswaAction::class, 'destroy'])->whereNumber('siswa')->name('siswa.destroy');

    // Manajemen Wali Murid & Verifikasi Tautan Anak (Eksklusif Administrator)
    Route::get('/wali-management', WaliManagement\Index::class)->name('wali-management.index');

    // Ubah & Hapus Kelas (cegah guru mengambil alih wali_kelas_id kelas lain)
    Route::get('/kelas/{kelas}/edit', Kelas\Edit::class)->whereNumber('kelas')->name('kelas.edit');
    Route::put('/kelas/{kelas}', [KelasAction::class, 'update'])->whereNumber('kelas')->name('kelas.update');
    Route::delete('/kelas/{kelas}', [KelasAction::class, 'destroy'])->whereNumber('kelas')->name('kelas.destroy');

    // Pengelolaan Tahun Ajaran (tulis/aktivasi/hapus eksklusif Administrator)
    Route::get('/tahun-ajaran/create', TahunAjaran\Create::class)->name('tahun-ajaran.create');
    Route::get('/tahun-ajaran/{tahunAjaran}/edit', TahunAjaran\Edit::class)->whereNumber('tahunAjaran')->name('tahun-ajaran.edit');
    Route::post('/tahun-ajaran', [TahunAjaranAction::class, 'store'])->name('tahun-ajaran.store');
    Route::put('/tahun-ajaran/{tahunAjaran}', [TahunAjaranAction::class, 'update'])->whereNumber('tahunAjaran')->name('tahun-ajaran.update');
    Route::delete('/tahun-ajaran/{tahunAjaran}', [TahunAjaranAction::class, 'destroy'])->whereNumber('tahunAjaran')->name('tahun-ajaran.destroy');
    Route::post('/tahun-ajaran/{tahunAjaran}/activate', [TahunAjaranAction::class, 'activate'])
        ->whereNumber('tahunAjaran')
        ->name('tahun-ajaran.activate');
});
