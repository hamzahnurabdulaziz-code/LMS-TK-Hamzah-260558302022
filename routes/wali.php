<?php

use App\Livewire\Wali;
use App\Livewire\WaliMurid;
use App\Livewire\Actions\WaliMuridAction;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Wali Murid Routes (TKIT Al-Kautsar)
|--------------------------------------------------------------------------
|
| Portal khusus orang tua / wali murid (dilindungi peran wali_murid):
| - Informasi profil anak yang terhubung
| - Absensi harian anak & formulir pengajuan izin/sakit
| - Catatan observasi perkembangan ananda
| - Rapor digital dan lembar capaian hasil belajar
| - Jadwal kegiatan dan pengumuman sekolah
| - Notifikasi pemberitahuan dari pihak sekolah
|
*/

Route::middleware(['auth', 'role:wali_murid,admin'])->prefix('wali')->name('wali.')->group(function () {
    Route::get('/anak', Wali\Anak::class)->name('anak');
    Route::get('/absensi', Wali\Absensi::class)->name('absensi');
    Route::get('/surat-izin', WaliMurid\SuratIzinAi::class)->name('surat-izin');
    Route::redirect('/surat-izin-ai', '/wali/surat-izin')->name('surat-izin-ai');
    Route::post('/kirim-izin', [WaliMuridAction::class, 'kirimIzin'])->name('kirim-izin');
    Route::get('/perkembangan', Wali\Perkembangan::class)->name('perkembangan');
    Route::get('/rapor', Wali\Rapor::class)->name('rapor');
    Route::get('/rapor/{rapor}', [WaliMuridAction::class, 'raporDetail'])->whereNumber('rapor')->name('rapor.detail');
    Route::get('/rapor/{rapor}/print', [WaliMuridAction::class, 'raporPrint'])->whereNumber('rapor')->name('rapor.print');
    Route::get('/jadwal', Wali\Jadwal::class)->name('jadwal');
    Route::get('/pengumuman', Wali\Pengumuman::class)->name('pengumuman');
    Route::get('/notifikasi', Wali\Notifikasi::class)->name('notifikasi');
});
