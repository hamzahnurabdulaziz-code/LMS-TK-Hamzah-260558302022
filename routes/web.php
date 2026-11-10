<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\PerkembanganSiswaController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\TahunAjaranController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\RekapNilaiController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\AiAsistenController;
use App\Http\Controllers\WaliMuridController;
use App\Http\Controllers\ChangePasswordController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Quick demo switch for testing on Mobile / PC
Route::get('/demo-login/{role}', function ($role) {
    if ($role === 'admin') {
        $user = User::where('email', 'admin@tkit-alkautsar.sch.id')->first();
    } elseif ($role === 'guru') {
        $user = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->first();
    } elseif ($role === 'wali') {
        $user = User::where('email', 'wali@tkit-alkautsar.sch.id')->first();
    }

    if (!empty($user)) {
        Auth::login($user);
        return redirect()->route('dashboard')->with('success', 'Berhasil masuk sebagai demo: ' . $user->name);
    }
    return redirect()->route('login');
})->name('demo.login');

Route::middleware(['auth'])->group(function () {
    // DASHBOARD (Otomatis menyesuaikan peran Guru vs Wali Murid)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // PROFILE & CHANGE PASSWORD
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/email/change', [ProfileController::class, 'updateEmail'])->name('profile.email.change');
    Route::post('/profile/email/cancel', [ProfileController::class, 'cancelEmailChange'])->name('profile.email.cancel');
    Route::post('/profile/email/resend', [ProfileController::class, 'resendEmailChange'])->name('profile.email.resend');

    Route::get('/change-password', [ChangePasswordController::class, 'edit'])->name('password.change');
    Route::put('/change-password', [ChangePasswordController::class, 'update'])->name('password.change.update');

    // NOTIFIKASI READ ACTIONS (AJAX / Form)
    Route::post('/notifikasi/{id}/read', [WaliMuridController::class, 'markAsRead'])->name('notifikasi.read');
    Route::post('/notifikasi/read-all', [WaliMuridController::class, 'markAllRead'])->name('notifikasi.readAll');

    // PENGUMUMAN PUBLIK INTERNAL (Bisa dibaca oleh seluruh civitas sekolah)
    Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
    Route::get('/pengumuman/{pengumuman}', [PengumumanController::class, 'show'])->name('pengumuman.show');

    // ==========================================
    // MODUL KHUSUS GURU & ADMINISTRATOR
    // Sesuai Flowchart: Kelola Siswa, Absensi, Perkembangan, Kelas, Pengumuman, AI Asisten, Laporan
    // ==========================================
    Route::middleware(['role:guru,admin'])->group(function () {
        // Master Data Guru & Siswa
        Route::resource('gurus', GuruController::class);
        Route::resource('siswa', SiswaController::class);
        Route::get('/siswas', function () {
            return redirect()->route('siswa.index');
        })->name('siswas.index');

        // Data Kelas / Rombel
        Route::resource('kelas', KelasController::class);

        // Pengelolaan Tahun Ajaran Multi-Tahun
        Route::resource('tahun-ajaran', TahunAjaranController::class);
        Route::post('/tahun-ajaran/{tahunAjaran}/activate', [TahunAjaranController::class, 'activate'])
            ->name('tahun-ajaran.activate');

        // Modul Manajemen Pelajaran & Kegiatan TK (Hak Akses Guru Sah)
        Route::resource('kegiatan', KegiatanController::class);
        Route::post('/kegiatan/{kegiatan}/toggle', [KegiatanController::class, 'toggleStatus'])
            ->name('kegiatan.toggle');

        // Modul Penilaian Perkembangan Siswa (BB, MB, BSH, BSB)
        Route::get('/penilaian', [PenilaianController::class, 'index'])->name('penilaian.index');
        Route::post('/penilaian', [PenilaianController::class, 'store'])->name('penilaian.store');
        Route::get('/penilaian/riwayat', [PenilaianController::class, 'riwayat'])->name('penilaian.riwayat');
        Route::get('/penilaian/{penilaian}/edit', [PenilaianController::class, 'edit'])->name('penilaian.edit');
        Route::put('/penilaian/{penilaian}', [PenilaianController::class, 'update'])->name('penilaian.update');
        Route::delete('/penilaian/{penilaian}', [PenilaianController::class, 'destroy'])->name('penilaian.destroy');

        // Rekapitulasi Nilai Seluruh Siswa Per Kelas & Semester
        Route::get('/rekap-nilai', [RekapNilaiController::class, 'index'])->name('penilaian.rekap');

        // Modul Rapor Siswa & Rekap Presensi Hadir, Sakit, Izin, Alpa
        Route::get('/rapor', [RaporController::class, 'index'])->name('rapor.index');
        Route::post('/rapor/generate', [RaporController::class, 'generate'])->name('rapor.generate');
        Route::get('/rapor/{rapor}', [RaporController::class, 'show'])->name('rapor.show');
        Route::get('/rapor/{rapor}/edit', [RaporController::class, 'edit'])->name('rapor.edit');
        Route::put('/rapor/{rapor}', [RaporController::class, 'update'])->name('rapor.update');
        Route::get('/rapor/{rapor}/print', [RaporController::class, 'print'])->name('rapor.print');
        Route::post('/rapor/{rapor}/publish', [RaporController::class, 'publish'])->name('rapor.publish');
        Route::post('/rapor/{rapor}/koreksi-presensi', [RaporController::class, 'koreksiPresensi'])
            ->name('rapor.koreksi-presensi');
        Route::get('/rapor/{rapor}/presensi-list', [RaporController::class, 'presensiList'])
            ->name('rapor.presensi-list');
        Route::post('/rapor/{rapor}/revisi', [RaporController::class, 'revisi'])
            ->name('rapor.revisi');

        // Perkembangan Siswa (Catat Observasi & Rekomendasi)
        Route::resource('perkembangan', PerkembanganSiswaController::class);

        // Absensi Siswa (Catat Kehadiran Harian)
        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi/batch', [AbsensiController::class, 'storeBatch'])->name('absensi.batch');

        // Pengelolaan Pengumuman (Buat, Edit, Hapus)
        Route::get('/pengumuman/create', [PengumumanController::class, 'create'])->name('pengumuman.create');
        Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::get('/pengumuman/{pengumuman}/edit', [PengumumanController::class, 'edit'])->name('pengumuman.edit');
        Route::put('/pengumuman/{pengumuman}', [PengumumanController::class, 'update'])->name('pengumuman.update');
        Route::delete('/pengumuman/{pengumuman}', [PengumumanController::class, 'destroy'])->name('pengumuman.destroy');

        // Laporan Administrasi Sekolah
        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [LaporanController::class, 'index'])->name('index');
            Route::get('/guru', [LaporanController::class, 'guru'])->name('guru');
            Route::get('/siswa', [LaporanController::class, 'siswa'])->name('siswa');
            Route::get('/perkembangan', [LaporanController::class, 'perkembangan'])->name('perkembangan');
            Route::get('/absensi', [LaporanController::class, 'absensi'])->name('absensi');
        });

        // AI Asisten Guru (Rapikan Catatan Observasi, Asisten Pengumuman & FAQ Gemini API)
        Route::get('/ai-asisten', [AiAsistenController::class, 'index'])->name('ai-asisten.index');
        Route::post('/ai-asisten/generate', [AiAsistenController::class, 'generate'])->name('ai-asisten.generate');
        Route::post('/ai-asisten/generate-pengumuman', [AiAsistenController::class, 'generatePengumuman'])
            ->name('ai-asisten.generate-pengumuman');
        Route::post('/ai-asisten/tanya-faq', [AiAsistenController::class, 'tanyaFaq'])->name('ai-asisten.tanya-faq');
        Route::post('/ai-asisten/test-connection', [AiAsistenController::class, 'testConnection'])
            ->name('ai-asisten.test-connection');
        Route::post('/ai-asisten/save-key', [AiAsistenController::class, 'saveApiKey'])->name('ai-asisten.save-key');
    });

    // ==========================================
    // MODUL KHUSUS WALI MURID
    // Sesuai Flowchart: Pantau Informasi Anak Secara Pribadi
    // ==========================================
    Route::middleware(['role:wali_murid,admin'])->prefix('wali')->name('wali.')->group(function () {
        Route::get('/anak', [WaliMuridController::class, 'anak'])->name('anak');
        Route::get('/absensi', [WaliMuridController::class, 'absensiAnak'])->name('absensi');
        Route::post('/kirim-izin', [WaliMuridController::class, 'kirimIzin'])->name('kirim-izin');
        Route::get('/perkembangan', [WaliMuridController::class, 'perkembanganAnak'])->name('perkembangan');
        Route::get('/rapor', [WaliMuridController::class, 'raporAnak'])->name('rapor');
        Route::get('/rapor/{rapor}', [WaliMuridController::class, 'raporDetail'])->name('rapor.detail');
        Route::get('/jadwal', [WaliMuridController::class, 'jadwal'])->name('jadwal');
        Route::get('/pengumuman', [WaliMuridController::class, 'pengumuman'])->name('pengumuman');
        Route::get('/notifikasi', [WaliMuridController::class, 'notifikasi'])->name('notifikasi');
    });
});

// Verifikasi perubahan alamat email (Signed URL - dapat diakses langsung dari tautan inbox email)
Route::get('/profile/email/verify/{user}', [ProfileController::class, 'verifyEmailChange'])
    ->middleware(['signed'])
    ->name('profile.email.verify');

require __DIR__ . '/auth.php';
