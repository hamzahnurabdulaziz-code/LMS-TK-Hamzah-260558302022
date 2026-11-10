<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Dashboard
                </h2>
                <p class="text-xs text-slate-500">Sistem Informasi Manajemen TKIT Al-Kautsar</p>
            </div>
            
            <div class="flex items-center gap-2">
                <a href="{{ route('siswa.create') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Siswa</span>
                </a>
                <a href="{{ route('perkembangan.create') }}"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>+ Observasi</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- FITUR NOTIFIKASI LANGSUNG DI HALAMAN PERTAMA (Informasi Terkini Sekolah) -->
        @if(isset($recentPengumuman) && $recentPengumuman->isNotEmpty())
            @php $topPengumuman = $recentPengumuman->first(); @endphp
            <div id="firstPageNotifBanner" class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 text-white p-4 sm:p-5 shadow-lg border border-emerald-500/30">
                <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center font-bold text-lg flex-shrink-0 shadow-md">
                            📢
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-400/20 text-amber-300 border border-amber-400/40">
                                    Informasi Terkini Sekolah
                                </span>
                                <span class="text-xs text-slate-300">{{ $topPengumuman->tanggal_publish->translatedFormat('d F Y') }}</span>
                            </div>
                            <h4 class="text-sm sm:text-base font-bold text-white mt-0.5">
                                {{ $topPengumuman->judul }}
                            </h4>
                            <p class="text-xs text-slate-200 mt-0.5 line-clamp-1">
                                {{ Str::limit(strip_tags($topPengumuman->isi), 120) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-center">
                        <a href="{{ route('pengumuman.show', $topPengumuman) }}"
                           class="px-3.5 py-1.5 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold transition backdrop-blur-xs">
                            Baca Informasi
                        </a>
                        <button type="button"
                                onclick="document.getElementById('firstPageNotifBanner').remove()"
                                class="p-1.5 rounded-xl bg-black/20 hover:bg-black/40 text-slate-300 hover:text-white transition text-xs"
                                title="Tutup Pemberitahuan">
                            ✕
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- 1. TOP 4 INFO-BOXES (Sesuai Persis dengan Gambar 2 Halaman 7 Jurnal) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            
            <!-- Box 1: Data Guru (Blue) -->
            <a href="{{ route('gurus.index') }}"
               class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 to-blue-700 text-white p-5 shadow-md hover:shadow-lg hover:-translate-y-0.5 transition group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold tracking-wide uppercase text-blue-100">
                            Data Guru
                        </p>
                        <h3 class="mt-1 text-3xl font-extrabold tracking-tight">
                            Total {{ $totalGuru }}
                        </h3>
                        <p class="mt-2 text-xs text-blue-100 font-medium flex items-center gap-1">
                            <span>Kelola Pendidik</span>
                            <span class="group-hover:translate-x-1 transition">→</span>
                        </p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white flex-shrink-0 group-hover:scale-110 transition">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                </div>
            </a>

            <!-- Box 2: Data Siswa (Green) -->
            <a href="{{ route('siswa.index') }}"
               class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-600 to-emerald-700 text-white p-5 shadow-md hover:shadow-lg hover:-translate-y-0.5 transition group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold tracking-wide uppercase text-emerald-100">
                            Data Siswa
                        </p>
                        <h3 class="mt-1 text-3xl font-extrabold tracking-tight">
                            Total {{ $totalSiswa }}
                        </h3>
                        <p class="mt-2 text-xs text-emerald-100 font-medium flex items-center gap-1">
                            <span>Santri TK-A & TK-B</span>
                            <span class="group-hover:translate-x-1 transition">→</span>
                        </p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white flex-shrink-0 group-hover:scale-110 transition">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                </div>
            </a>

            <!-- Box 3: Pengumuman (Orange) -->
            <a href="{{ route('pengumuman.index') }}"
               class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 to-orange-600 text-white p-5 shadow-md hover:shadow-lg hover:-translate-y-0.5 transition group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold tracking-wide uppercase text-amber-100">
                            Pengumuman
                        </p>
                        <h3 class="mt-1 text-3xl font-extrabold tracking-tight">
                            Total {{ $totalPengumuman }}
                        </h3>
                        <p class="mt-2 text-xs text-amber-100 font-medium flex items-center gap-1">
                            <span>Informasi Sekolah</span>
                            <span class="group-hover:translate-x-1 transition">→</span>
                        </p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white flex-shrink-0 group-hover:scale-110 transition">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                        </svg>
                    </div>
                </div>
            </a>

            <!-- Box 4: Perkembangan Siswa (Teal) -->
            <a href="{{ route('perkembangan.index') }}"
               class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-teal-600 to-emerald-800 text-white p-5 shadow-md hover:shadow-lg hover:-translate-y-0.5 transition group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold tracking-wide uppercase text-teal-100">
                            Perkembangan Siswa
                        </p>
                        <h3 class="mt-1 text-3xl font-extrabold tracking-tight">
                            Total {{ $totalPerkembangan }}
                        </h3>
                        <p class="mt-2 text-xs text-teal-100 font-medium flex items-center gap-1">
                            <span>Catatan Observasi</span>
                            <span class="group-hover:translate-x-1 transition">→</span>
                        </p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white flex-shrink-0 group-hover:scale-110 transition">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                </div>
            </a>

        </div>

        <!-- 2. WELCOME BANNER (Sesuai Persis dengan Gambar 2 di Jurnal Halaman 7) -->
        <div class="relative overflow-hidden rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-8 shadow-xs">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                
                <!-- Left Content -->
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold mb-3">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>TKIT Al-Kautsar Kabupaten Bekasi</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight leading-tight">
                        Selamat Datang di Sistem Informasi <span class="text-emerald-700">TKIT Al-Kautsar</span>
                    </h1>

                    <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-xl">
                        Kelola data sekolah dengan lebih mudah, cepat, dan terintegrasi. Akses data pendidik, santri cilik, observasi perkembangan, presensi harian, dan pencetakan laporan dalam satu platform.
                    </p>

                    <!-- Quick Action Shortcuts -->
                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <a href="{{ route('siswa.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Data Siswa ({{ $totalSiswa }})</span>
                        </a>

                        <a href="{{ route('absensi.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 transition">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Presensi Hari Ini</span>
                        </a>

                        <a href="{{ route('ai-asisten.index') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-slate-950 font-bold text-xs shadow-sm transition">
                            <span>✨</span>
                            <span>AI Asisten Catatan</span>
                        </a>

                        <a href="{{ route('laporan.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 transition">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Cetak Laporan</span>
                        </a>
                    </div>
                </div>

                <!-- Right School Building Illustration (Matches Gambar 2 Artwork) -->
                <div class="lg:col-span-5 flex justify-center">
                    <div class="relative w-full max-w-sm rounded-2xl bg-gradient-to-br from-emerald-50 via-teal-50 to-blue-50 border border-emerald-100 p-5 shadow-inner text-center">
                        <!-- Islamic School Building Graphic -->
                        <div class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white shadow-lg mb-3">
                            <svg class="w-12 h-12 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11m16-11v11M8 14v4m4-4v4m4-4v4"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-slate-800 text-base">TKIT AL-KAUTSAR</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Membina Generasi Qur'ani, Cerdas & Berakhlak Mulia</p>

                        <div class="mt-4 pt-3 border-t border-emerald-200/50 flex items-center justify-around text-xs">
                            <div>
                                <p class="text-slate-400 text-[10px]">Tahun Ajaran</p>
                                <p class="font-bold text-slate-700">2026/2027</p>
                            </div>
                            <div class="w-px h-6 bg-emerald-200"></div>
                            <div>
                                <p class="text-slate-400 text-[10px]">Rombel</p>
                                <p class="font-bold text-emerald-700">4 Kelas</p>
                            </div>
                            <div class="w-px h-6 bg-emerald-200"></div>
                            <div>
                                <p class="text-slate-400 text-[10px]">Status</p>
                                <p class="font-bold text-teal-700">Terakreditasi</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FITUR NOTIFIKASI SURAT IZIN / SAKIT DARI WALI MURID (DIPROSES OTOMATIS OLEH AI) -->
        @if(isset($suratIzinMasukToday) && $suratIzinMasukToday->isNotEmpty())
            <div class="rounded-3xl bg-gradient-to-br from-amber-500/10 via-emerald-500/5 to-teal-500/10 border border-amber-300/80 p-5 sm:p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-amber-200/60">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-bold text-lg shadow-md flex-shrink-0">
                            📬
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-800">
                                    Surat Izin & Sakit Santri Masuk
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-700 text-white shadow-xs">
                                    Tercatat Otomatis
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">Pemberitahuan resmi dari wali murid yang langsung terverifikasi dan masuk ke presensi kelas tanpa perlu entri manual.</p>
                        </div>
                    </div>
                    <a href="{{ route('absensi.index', ['tanggal' => $today]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition self-start sm:self-auto">
                        <span>Buka Buku Presensi</span>
                        <span>→</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
                    @foreach($suratIzinMasukToday as $surat)
                        <div class="p-3.5 rounded-2xl bg-white border border-amber-200/90 shadow-xs hover:border-amber-400 transition flex items-start gap-3 relative">
                            <span class="w-2.5 h-2.5 rounded-full mt-1.5 flex-shrink-0 {{ is_null($surat->dibaca_pada) ? 'bg-rose-500 animate-pulse' : 'bg-slate-300' }}"></span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="font-extrabold text-slate-800 text-xs truncate">
                                        {{ $surat->judul }}
                                    </h4>
                                    <span class="text-[9px] text-slate-400 flex-shrink-0">
                                        {{ $surat->created_at->diffForHumans() }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                    {{ $surat->isi }}
                                </p>
                                <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                    <span class="inline-flex items-center gap-1 text-emerald-700 font-bold text-[10px]">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>Status Kehadiran Tercatat Otomatis</span>
                                    </span>
                                    @if(!empty($surat->link_url))
                                        <a href="{{ $surat->link_url }}" class="font-extrabold text-amber-700 hover:text-amber-800 hover:underline">
                                            Periksa Presensi →
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 2.5 STATISTIK KEHADIRAN SANTRI HARI INI (HADIR, IZIN, ALPHA, SAKIT) -->
        <div class="rounded-3xl bg-white border border-slate-200/90 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-sm">📅</span>
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-800">
                            Presensi Santri Hari Ini ({{ \Carbon\Carbon::parse($today)->translatedFormat('l, d F Y') }})
                        </h3>
                        <p class="text-xs text-slate-400">Ringkasan kehadiran harian santri TKIT Al-Kautsar</p>
                    </div>
                </div>
                <a href="{{ route('absensi.index', ['tanggal' => $today]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition self-start sm:self-auto">
                    <span>Kelola Presensi Hari Ini</span>
                    <span>→</span>
                </a>
            </div>

            <!-- 4 Presence Status Cards: Hadir, Izin, Alpha, Sakit -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <a href="{{ route('absensi.index', ['tanggal' => $today, 'status' => 'hadir']) }}"
                   class="p-4 rounded-2xl bg-emerald-50 hover:bg-emerald-100/80 border border-emerald-200 transition text-center group">
                    <div class="flex items-center justify-center gap-1.5 text-emerald-700 mb-1">
                        <span class="text-xs font-extrabold uppercase">✓ Hadir</span>
                    </div>
                    <p class="text-3xl font-black text-emerald-800">{{ $hadirToday }}</p>
                    <p class="text-[11px] text-emerald-600 mt-0.5 group-hover:underline">Santri di kelas</p>
                </a>

                <a href="{{ route('absensi.index', ['tanggal' => $today, 'status' => 'izin']) }}"
                   class="p-4 rounded-2xl bg-blue-50 hover:bg-blue-100/80 border border-blue-200 transition text-center group">
                    <div class="flex items-center justify-center gap-1.5 text-blue-700 mb-1">
                        <span class="text-xs font-extrabold uppercase">ℹ️ Izin</span>
                    </div>
                    <p class="text-3xl font-black text-blue-800">{{ $izinToday }}</p>
                    <p class="text-[11px] text-blue-600 mt-0.5 group-hover:underline">Ada keterangan</p>
                </a>

                <a href="{{ route('absensi.index', ['tanggal' => $today, 'status' => 'alpa']) }}"
                   class="p-4 rounded-2xl bg-rose-50 hover:bg-rose-100/80 border border-rose-200 transition text-center group {{ $alpaToday > 0 ? 'ring-2 ring-rose-400' : '' }}">
                    <div class="flex items-center justify-center gap-1.5 text-rose-700 mb-1">
                        <span class="text-xs font-extrabold uppercase">⚠️ Alpha</span>
                    </div>
                    <p class="text-3xl font-black text-rose-800">{{ $alpaToday }}</p>
                    <p class="text-[11px] text-rose-600 mt-0.5 group-hover:underline">Tanpa keterangan</p>
                </a>

                <a href="{{ route('absensi.index', ['tanggal' => $today, 'status' => 'sakit']) }}"
                   class="p-4 rounded-2xl bg-amber-50 hover:bg-amber-100/80 border border-amber-200 transition text-center group">
                    <div class="flex items-center justify-center gap-1.5 text-amber-700 mb-1">
                        <span class="text-xs font-extrabold uppercase">🩺 Sakit</span>
                    </div>
                    <p class="text-3xl font-black text-amber-800">{{ $sakitToday }}</p>
                    <p class="text-[11px] text-amber-600 mt-0.5 group-hover:underline">Istirahat di rumah</p>
                </a>
            </div>

            @if($alpaToday > 0)
                <div class="p-3.5 rounded-2xl bg-rose-100/80 border border-rose-300 text-rose-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-sm">⚠️</span>
                        <span>Pemberitahuan Guru: Terdapat <strong>{{ $alpaToday }} santri tercatat Alpha</strong> hari ini. Pastikan untuk menindaklanjuti dengan menghubungi wali murid.</span>
                    </div>
                    <a href="{{ route('absensi.index', ['tanggal' => $today, 'status' => 'alpa']) }}"
                       class="px-3 py-1 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs self-start sm:self-auto transition">
                        Buka Daftar Santri Alpha
                    </a>
                </div>
            @endif
        </div>

        <!-- 3. GURU WORKFLOW SHORTCUTS (Flowchart Sesuai PDF 2) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            
            <a href="{{ route('siswa.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-400 hover:shadow-sm transition text-center group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Data Siswa</h4>
                <p class="text-[10px] text-slate-400 mt-0.5">Lihat data kelas</p>
            </a>

            <a href="{{ route('absensi.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-400 hover:shadow-sm transition text-center group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Absensi Siswa</h4>
                <p class="text-[10px] text-slate-400 mt-0.5">Catat kehadiran</p>
            </a>

            <a href="{{ route('perkembangan.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-400 hover:shadow-sm transition text-center group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Perkembangan</h4>
                <p class="text-[10px] text-slate-400 mt-0.5">Catat observasi</p>
            </a>

            <a href="{{ route('kelas.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-400 hover:shadow-sm transition text-center group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Data Kelas</h4>
                <p class="text-[10px] text-slate-400 mt-0.5">Rombel & wali</p>
            </a>

            <a href="{{ route('pengumuman.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-400 hover:shadow-sm transition text-center group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Pengumuman</h4>
                <p class="text-[10px] text-slate-400 mt-0.5">Buat info sekolah</p>
            </a>

            <a href="{{ route('ai-asisten.index') }}" class="p-4 rounded-2xl bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/80 hover:border-amber-400 hover:shadow-sm transition text-center group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center mb-2 group-hover:scale-110 transition text-lg">
                    ✨
                </div>
                <h4 class="text-xs font-bold text-amber-900">AI Asisten</h4>
                <p class="text-[10px] text-amber-700 mt-0.5">Rapikan catatan</p>
            </a>

        </div>

        <!-- 4. RECENT DATA (TABLES & ACTIVITY) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Data Santri Cilik Terbaru -->
            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                            🧒
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Peserta Didik (Siswa)</h3>
                            <p class="text-[11px] text-slate-400">Santri terdaftar aktif</p>
                        </div>
                    </div>
                    <a href="{{ route('siswa.index') }}" class="text-xs font-bold text-emerald-600 hover:underline">
                        Lihat Semua →
                    </a>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($recentSiswas as $s)
                        <div class="p-3 sm:px-5 flex items-center justify-between gap-3 hover:bg-slate-50 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl {{ $s->jenis_kelamin === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700' }} flex items-center justify-center font-bold text-xs flex-shrink-0">
                                    {{ strtoupper(substr($s->nama_lengkap, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-slate-800 truncate">{{ $s->nama_lengkap }}</h4>
                                    <p class="text-[11px] text-slate-400 truncate">
                                        {{ $s->kelasModel->nama_kelas ?? ($s->kelas ?? 'Kelas -') }} • NIS: {{ $s->nis }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ ucfirst($s->status) }}
                                </span>
                                <a href="{{ route('siswa.edit', $s) }}" class="p-1 rounded text-slate-400 hover:text-emerald-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400">Belum ada data siswa.</div>
                    @endforelse
                </div>
            </div>

            <!-- Catatan Observasi Perkembangan Terbaru -->
            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center font-bold">
                            📝
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Catatan Observasi Guru</h3>
                            <p class="text-[11px] text-slate-400">Hasil pengamatan tumbuh kembang</p>
                        </div>
                    </div>
                    <a href="{{ route('perkembangan.index') }}" class="text-xs font-bold text-teal-600 hover:underline">
                        Lihat Semua →
                    </a>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($recentPerkembangan as $p)
                        <div class="p-3 sm:px-5 hover:bg-slate-50 transition">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="font-bold text-slate-800 truncate">{{ $p->siswa->nama_lengkap ?? 'Santri' }}</span>
                                <span class="text-[10px] text-slate-400">{{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d M Y') }}</span>
                            </div>
                            <div class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-800 border border-teal-200 mb-1">
                                {{ $p->aspek_perkembangan }}
                            </div>
                            <p class="text-slate-600 text-xs line-clamp-2 leading-relaxed">
                                {{ $p->catatan }}
                            </p>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400">Belum ada catatan observasi.</div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>
</x-app-layout>
