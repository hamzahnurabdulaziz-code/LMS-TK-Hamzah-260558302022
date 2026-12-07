<?php

use App\Livewire\Siswa;
use App\Livewire\Kegiatan;
use App\Livewire\Penilaian;
use App\Livewire\RekapNilai;
use App\Livewire\Rapor;
use App\Livewire\Perkembangan;
use App\Livewire\Absensi;
use App\Livewire\Pengumuman;
use App\Livewire\Laporan;
use App\Livewire\AiAsisten;
use App\Livewire\Actions\AbsensiAction;
use App\Livewire\Actions\AiAsistenAction;
use App\Livewire\Actions\KegiatanAction;
use App\Livewire\Actions\LaporanAction;
use App\Livewire\Actions\PengumumanAction;
use App\Livewire\Actions\PenilaianAction;
use App\Livewire\Actions\PerkembanganAction;
use App\Livewire\Actions\RaporAction;
use App\Livewire\Actions\SiswaAction;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guru Routes (TKIT Al-Kautsar)
|--------------------------------------------------------------------------
|
| Rute akademik dan operasional kegiatan belajar mengajar berbasis Livewire:
| - Master Data Siswa & Pengalihan Alias Rute
| - Modul Pelajaran & Jadwal Kegiatan TK
| - Penilaian Capaian Belajar Anak (BB, MB, BSH, BSB) & Rekap Nilai
| - Modul Rapor Siswa & Koreksi Kehadiran
| - Observasi Perkembangan Santri
| - Absensi Harian Siswa (Batch Input)
| - Manajemen Pembuatan Pengumuman
| - Laporan Administrasi Sekolah
| - Asisten Cerdas AI (Gemini AI API)
|
*/

Route::middleware(['auth', 'role:guru,admin'])->group(function () {
    // Master Data Siswa (Full-Page Livewire Components)
    Route::get('/siswa', Siswa\Index::class)->name('siswa.index');
    Route::get('/siswa/create', Siswa\Create::class)->name('siswa.create');
    Route::get('/siswa/import', Siswa\Import::class)->name('siswa.import');
    Route::get('/siswa-template', [SiswaAction::class, 'downloadTemplate'])->name('siswa.template');
    Route::get('/siswa/{siswa}', Siswa\Show::class)->name('siswa.show');
    Route::get('/siswa/{siswa}/edit', Siswa\Edit::class)->name('siswa.edit');
    Route::post('/siswa', [SiswaAction::class, 'store'])->name('siswa.store');
    Route::put('/siswa/{siswa}', [SiswaAction::class, 'update'])->name('siswa.update');

    Route::redirect('/siswas', '/siswa')->name('siswas.index');

    // Modul Manajemen Pelajaran & Kegiatan TK (Full-Page Livewire Components)
    Route::get('/kegiatan', Kegiatan\Index::class)->name('kegiatan.index');
    Route::get('/kegiatan/create', Kegiatan\Create::class)->name('kegiatan.create');
    Route::get('/kegiatan/{kegiatan}', Kegiatan\Show::class)->name('kegiatan.show');
    Route::get('/kegiatan/{kegiatan}/edit', Kegiatan\Edit::class)->name('kegiatan.edit');
    Route::post('/kegiatan', [KegiatanAction::class, 'store'])->name('kegiatan.store');
    Route::put('/kegiatan/{kegiatan}', [KegiatanAction::class, 'update'])->name('kegiatan.update');
    Route::delete('/kegiatan/{kegiatan}', [KegiatanAction::class, 'destroy'])->name('kegiatan.destroy');
    Route::post('/kegiatan/{kegiatan}/toggle', [KegiatanAction::class, 'toggleStatus'])
        ->name('kegiatan.toggle');

    // Modul Penilaian Perkembangan Siswa (BB, MB, BSH, BSB)
    Route::get('/penilaian', Penilaian\Index::class)->name('penilaian.index');
    Route::post('/penilaian', [PenilaianAction::class, 'store'])->name('penilaian.store');
    Route::get('/penilaian/riwayat', Penilaian\Riwayat::class)->name('penilaian.riwayat');
    Route::get('/penilaian/{penilaian}/edit', Penilaian\Edit::class)->name('penilaian.edit');
    Route::put('/penilaian/{penilaian}', [PenilaianAction::class, 'update'])->name('penilaian.update');
    Route::delete('/penilaian/{penilaian}', [PenilaianAction::class, 'destroy'])->name('penilaian.destroy');

    // Rekapitulasi Nilai Seluruh Siswa Per Kelas & Semester
    Route::get('/rekap-nilai', RekapNilai\Index::class)->name('penilaian.rekap');

    // Modul Rapor Siswa & Rekap Presensi Hadir, Sakit, Izin, Alpa
    Route::get('/rapor', Rapor\Index::class)->name('rapor.index');
    Route::post('/rapor/generate', [RaporAction::class, 'generate'])->name('rapor.generate');
    Route::get('/rapor/{rapor}', Rapor\Show::class)->name('rapor.show');
    Route::get('/rapor/{rapor}/edit', Rapor\Edit::class)->name('rapor.edit');
    Route::put('/rapor/{rapor}', [RaporAction::class, 'update'])->name('rapor.update');
    Route::get('/rapor/{rapor}/print', [RaporAction::class, 'print'])->name('rapor.print');
    Route::post('/rapor/{rapor}/publish', [RaporAction::class, 'publish'])->name('rapor.publish');
    Route::post('/rapor/{rapor}/koreksi-presensi', [RaporAction::class, 'koreksiPresensi'])
        ->name('rapor.koreksi-presensi');
    Route::get('/rapor/{rapor}/presensi-list', [RaporAction::class, 'presensiList'])
        ->name('rapor.presensi-list');
    Route::post('/rapor/{rapor}/revisi', [RaporAction::class, 'revisi'])
        ->name('rapor.revisi');

    // Perkembangan Siswa (Catat Observasi & Rekomendasi)
    Route::get('/perkembangan', Perkembangan\Index::class)->name('perkembangan.index');
    Route::get('/perkembangan/create', Perkembangan\Create::class)->name('perkembangan.create');
    Route::get('/perkembangan/{perkembangan}', Perkembangan\Index::class)->name('perkembangan.show');
    Route::get('/perkembangan/{perkembangan}/edit', Perkembangan\Edit::class)->name('perkembangan.edit');
    Route::post('/perkembangan', [PerkembanganAction::class, 'store'])->name('perkembangan.store');
    Route::put('/perkembangan/{perkembangan}', [PerkembanganAction::class, 'update'])->name('perkembangan.update');
    Route::delete('/perkembangan/{perkembangan}', [PerkembanganAction::class, 'destroy'])->name('perkembangan.destroy');

    // Absensi Siswa (Catat Kehadiran Harian - langsung Livewire tanpa double-fetch)
    Route::get('/absensi', Absensi\Index::class)->name('absensi.index');
    Route::post('/absensi/batch', [AbsensiAction::class, 'storeBatch'])->name('absensi.batch');

    // Pengelolaan Pengumuman (Buat, Edit, Hapus)
    Route::get('/pengumuman/create', Pengumuman\Create::class)->name('pengumuman.create');
    Route::post('/pengumuman', [PengumumanAction::class, 'store'])->name('pengumuman.store');
    Route::get('/pengumuman/{pengumuman}/edit', Pengumuman\Edit::class)->name('pengumuman.edit');
    Route::put('/pengumuman/{pengumuman}', [PengumumanAction::class, 'update'])->name('pengumuman.update');
    Route::delete('/pengumuman/{pengumuman}', [PengumumanAction::class, 'destroy'])->name('pengumuman.destroy');

    // Laporan Administrasi Sekolah
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', Laporan\Index::class)->name('index');
        Route::get('/guru', [LaporanAction::class, 'guru'])->name('guru');
        Route::get('/siswa', [LaporanAction::class, 'siswa'])->name('siswa');
        Route::get('/perkembangan', [LaporanAction::class, 'perkembangan'])->name('perkembangan');
        Route::get('/absensi', [LaporanAction::class, 'absensi'])->name('absensi');
    });

    // AI Asisten Guru (Rapikan Catatan Observasi, Asisten Pengumuman & FAQ Gemini API)
    Route::get('/ai-asisten', AiAsisten\Index::class)->name('ai-asisten.index');
    Route::middleware('throttle:30,1')->group(function () {
        Route::post('/ai-asisten/generate', [AiAsistenAction::class, 'generate'])->name('ai-asisten.generate');
        Route::post('/ai-asisten/generate-pengumuman', [AiAsistenAction::class, 'generatePengumuman'])
            ->name('ai-asisten.generate-pengumuman');
        Route::post('/ai-asisten/tanya-faq', [AiAsistenAction::class, 'tanyaFaq'])->name('ai-asisten.tanya-faq');
        Route::post('/ai-asisten/test-connection', [AiAsistenAction::class, 'testConnection'])
            ->name('ai-asisten.test-connection');
        Route::post('/ai-asisten/save-key', [AiAsistenAction::class, 'saveApiKey'])->name('ai-asisten.save-key');
    });
});
