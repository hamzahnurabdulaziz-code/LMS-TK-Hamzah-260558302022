<div class="space-y-6">
    <!-- INTRO BANNER -->
    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl font-bold flex-shrink-0">
                🖨️
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-800">Pusat Cetak & Rekapitulasi Dokumen</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Semua laporan dirancang dengan format resmi (Kop Surat TKIT Al-Kautsar) dan siap dicetak langsung via browser atau disimpan sebagai PDF (Ctrl + P).
                </p>
            </div>
        </div>
    </div>

    <!-- 4 LAPORAN CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <!-- 1. Laporan Data Guru -->
        @if($canExportGuru ?? true)
        <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-blue-400 hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xl mb-3">
                    👨‍🏫
                </div>
                <h3 class="text-base font-bold text-slate-800">Laporan Tenaga Pendidik (Guru)</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Rekapitulasi lengkap profil dewan guru, NIP, tanggal lahir, kontak, alamat, serta penugasan jabatan/wali kelas.
                </p>
                <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    <span>Total: <strong>{{ $totalGuru }} Guru Terdaftar</strong></span>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-400">Format Resmi</span>
                <a href="{{ route('laporan.guru') }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Buka & Cetak Laporan</span>
                </a>
            </div>
        </div>
        @endif

        <!-- 2. Laporan Data Siswa -->
        <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-emerald-400 hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xl mb-3">
                    🧒
                </div>
                <h3 class="text-base font-bold text-slate-800">Laporan Data Peserta Didik</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Rekapitulasi santri cilik aktif TK-A dan TK-B, NIS, NIK, tanggal lahir, nama orang tua, serta kontak wali santri.
                </p>
                <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Total: <strong>{{ $totalSiswa }} Santri Aktif</strong></span>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-400">Format Resmi</span>
                <a href="{{ route('laporan.siswa') }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Buka & Cetak Laporan</span>
                </a>
            </div>
        </div>

        <!-- 3. Laporan Perkembangan Siswa -->
        <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-purple-400 hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold text-xl mb-3">
                    📈
                </div>
                <h3 class="text-base font-bold text-slate-800">Laporan Perkembangan Karakter</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Rekapitulasi berkala catatan observasi akhlak, kemandirian, motorik, hafalan Al-Qur'an, dan rekomendasi guru.
                </p>
                <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                    <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                    <span>Total: <strong>{{ $totalPerkembangan }} Catatan Observasi</strong></span>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-400">Format Resmi</span>
                <a href="{{ route('laporan.perkembangan') }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Buka & Cetak Laporan</span>
                </a>
            </div>
        </div>

        <!-- 4. Laporan Absensi Siswa -->
        <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-amber-400 hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-xl mb-3">
                    📋
                </div>
                <h3 class="text-base font-bold text-slate-800">Laporan Presensi & Kehadiran Santri</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Rekapitulasi tingkat kehadiran harian santri cilik (Hadir, Sakit, Izin, Alpa) per bulan dan semester.
                </p>
                <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span>Total: <strong>{{ $totalAbsensi }} Log Absensi Tercatat</strong></span>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-400">Format Resmi</span>
                <a href="{{ route('laporan.absensi') }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Buka & Cetak Laporan</span>
                </a>
            </div>
        </div>
    </div>
</div>
