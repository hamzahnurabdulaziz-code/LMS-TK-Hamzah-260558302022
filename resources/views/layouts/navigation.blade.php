<!-- SIDEBAR TKIT AL-KAUTSAR (AdminLTE 3 / Modern Islamic Responsive) -->
<aside id="appSidebar"
       class="sidebar-container fixed top-0 left-0 h-screen w-72 z-50 flex flex-col text-slate-100 transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-slate-900 border-r border-slate-800 shadow-2xl">

    <!-- Subtle Islamic Geometry / Glow Background -->
    <div class="sidebar-bg absolute inset-0 pointer-events-none overflow-hidden">
        <div class="absolute -top-24 -left-24 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 -right-24 w-60 h-60 bg-teal-400/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-20 left-10 w-60 h-60 bg-blue-500/10 rounded-full blur-3xl"></div>
    </div>

    <!-- Header Brand (Matches Gambar 2) -->
    <div class="relative z-10 px-5 pt-5 pb-4 border-b border-slate-800 flex items-center justify-between">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <!-- Emblem Logo -->
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 via-teal-500 to-emerald-400 flex items-center justify-center text-white shadow-md flex-shrink-0">
                <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-sm font-extrabold tracking-wider text-white uppercase truncate">
                    TKIT AL-KAUTSAR
                </h1>
                <p class="text-[11px] text-emerald-400 font-medium truncate">
                    Sistem Informasi Sekolah
                </p>
            </div>
        </a>

        <!-- Mobile Close Button -->
        <button type="button"
                onclick="toggleSidebar()"
                aria-label="Tutup menu navigasi"
                class="lg:hidden min-w-[40px] min-h-[40px] p-2 rounded-lg bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 flex items-center justify-center transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- User Profile Strip (Gambar 2 Header/Profile) -->
    <div class="relative z-10 px-5 py-3.5 border-b border-slate-800 bg-slate-950/40">
        <div class="flex items-center gap-3">
            <img src="{{ Auth::user()->foto_url }}" alt="{{ Auth::user()->name }}" class="w-9 h-9 rounded-xl object-cover shadow-sm flex-shrink-0 border border-emerald-400/40">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-white truncate">
                    {{ Auth::user()->name ?? 'Pengguna' }}
                </p>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="w-2 h-2 rounded-full {{ Auth::user()->isWaliMurid() ? 'bg-amber-400' : 'bg-emerald-400' }} animate-pulse"></span>
                    <span class="text-[11px] text-slate-400 capitalize font-medium">
                        @if(Auth::user()->isAdmin())
                            Administrator
                        @elseif(Auth::user()->isGuru())
                            Tenaga Pendidik
                        @else
                            Wali Santri
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Menu Items (Exact structure as Gambar 2 & Flowchart) -->
    <nav class="relative z-10 flex-1 px-3 py-3 space-y-5 overflow-y-auto custom-sidebar-scroll text-sm">

        @if(!Auth::user()->isWaliMurid())
            <!-- GROUP 1: MENU UTAMA (Sesuai Gambar 2 Jurnal) -->
            <div>
                <div class="px-3 mb-1.5 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">
                    MENU UTAMA
                </div>

                <div class="space-y-1">
                    <!-- 1. Dashboard -->
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span class="truncate">Dashboard</span>
                    </a>

                    <!-- 2. Data Guru -->
                    <a href="{{ route('gurus.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('gurus.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span class="truncate">Data Guru</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-blue-300 border border-slate-700">
                            {{ $sidebarCounts['guru'] ?? 0 }}
                        </span>
                    </a>

                    <!-- 3. Data Siswa -->
                    <a href="{{ route('siswa.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.*') || request()->routeIs('siswas.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span class="truncate">Data Siswa</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-emerald-300 border border-slate-700">
                            {{ $sidebarCounts['siswa'] ?? 0 }}
                        </span>
                    </a>

                    <!-- 4. Perkembangan Siswa -->
                    <a href="{{ route('perkembangan.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('perkembangan.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span class="truncate">Perkembangan Siswa</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-teal-300 border border-slate-700">
                            {{ $sidebarCounts['perkembangan'] ?? 0 }}
                        </span>
                    </a>

                    <!-- 5. Pengumuman -->
                    <a href="{{ route('pengumuman.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('pengumuman.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                            </svg>
                            <span class="truncate">Pengumuman</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-amber-300 border border-slate-700">
                            {{ $sidebarCounts['pengumuman'] ?? 0 }}
                        </span>
                    </a>

                    <!-- 6. Laporan Administrasi -->
                    <a href="{{ route('laporan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('laporan.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span class="truncate">Laporan Administrasi</span>
                    </a>
                </div>
            </div>

            <!-- GROUP 2: PEMBELAJARAN GURU (Sesuai Flowchart PDF) -->
            <div>
                <div class="px-3 mb-1.5 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">
                    AKADEMIK & KEGIATAN
                </div>

                <div class="space-y-1">
                    <!-- Data Kelas / Rombel -->
                    <a href="{{ route('kelas.index') }}"
                       class="flex items-center justify-between px-3 py-2 rounded-xl transition {{ request()->routeIs('kelas.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                            <span class="truncate">Data Kelas</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-indigo-300 border border-slate-700">
                            {{ $sidebarCounts['kelas'] ?? 0 }}
                        </span>
                    </a>

                    <!-- Tahun Ajaran -->
                    <a href="{{ route('tahun-ajaran.index') }}"
                       class="flex items-center justify-between px-3 py-2 rounded-xl transition {{ request()->routeIs('tahun-ajaran.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="truncate">Tahun Ajaran</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-sky-300 border border-slate-700">
                            {{ $sidebarCounts['tahun_ajaran'] ?? 0 }}
                        </span>
                    </a>

                    <!-- Absensi Siswa -->
                    <a href="{{ route('absensi.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('absensi.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="truncate">Absensi Harian</span>
                    </a>

                    <!-- Jadwal Kegiatan Sekolah -->
                    <a href="{{ route('jadwal.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('jadwal.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="truncate">Jadwal Kegiatan</span>
                    </a>

                    <!-- Pelajaran & Kegiatan TK -->
                    <a href="{{ route('kegiatan.index') }}"
                       class="flex items-center justify-between px-3 py-2 rounded-xl transition {{ request()->routeIs('kegiatan.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span class="truncate">Kelola Pelajaran &amp; Kegiatan</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-800 text-violet-300 border border-slate-700">
                            {{ $sidebarCounts['kegiatan'] ?? 0 }}
                        </span>
                    </a>

                    <!-- Penilaian Perkembangan Siswa -->
                    <a href="{{ route('penilaian.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('penilaian.index') || request()->routeIs('penilaian.riwayat') || request()->routeIs('penilaian.edit') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                        <span class="truncate">Penilaian Santri (BB-BSB)</span>
                    </a>

                    <!-- Rekapitulasi Nilai -->
                    <a href="{{ route('penilaian.rekap') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('penilaian.rekap') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="truncate">Rekapitulasi Nilai</span>
                    </a>

                    <!-- Rapor Siswa -->
                    <a href="{{ route('rapor.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('rapor.*') ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-900/40' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <span class="truncate">Rapor Santri</span>
                    </a>

                    <!-- AI Asisten Rapikan Catatan -->
                    <a href="{{ route('ai-asisten.index') }}"
                       class="flex items-center justify-between px-3 py-2 rounded-xl transition {{ request()->routeIs('ai-asisten.*') ? 'bg-gradient-to-r from-amber-500 to-emerald-600 text-white font-bold shadow-md shadow-amber-900/40' : 'text-amber-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="text-base flex-shrink-0">✨</span>
                            <span class="truncate font-semibold">AI Asisten Catatan</span>
                        </div>
                        <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-amber-400 text-slate-950">
                            AI
                        </span>
                    </a>
                </div>
            </div>

        @else
            <!-- GROUP KHUSUS WALI MURID (Sesuai Flowchart: Dashboard Wali Murid) -->
            <div>
                <div class="px-3 mb-1.5 text-[10px] font-extrabold uppercase tracking-widest text-amber-400">
                    PORTAL WALI MURID
                </div>

                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>Dashboard Wali</span>
                    </a>

                    <a href="{{ route('wali.anak') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.anak') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Data Anak (Profil)</span>
                    </a>

                    <a href="{{ route('wali.absensi') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.absensi') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Absensi Anak</span>
                    </a>

                    <a href="{{ route('wali.surat-izin') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.surat-izin') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <div class="flex items-center justify-between w-full">
                            <span>Surat Izin AI</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">AI</span>
                        </div>
                    </a>

                    <a href="{{ route('wali.perkembangan') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.perkembangan') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span>Perkembangan Anak</span>
                    </a>

                    <a href="{{ route('wali.rapor') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.rapor*') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <span>Rapor Santri</span>
                    </a>

                    <a href="{{ route('wali.jadwal') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.jadwal') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Jadwal Agenda Sekolah</span>
                    </a>

                    <a href="{{ route('wali.pengumuman') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.pengumuman') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                        </svg>
                        <span>Pengumuman</span>
                    </a>

                    <a href="{{ route('wali.notifikasi') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali.notifikasi') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-4 h-4 flex-shrink-0 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span>Notifikasi Pesan</span>
                        </div>
                    </a>
                </div>
            </div>
        @endif

        <!-- GROUP 3: PENGATURAN (Sesuai Gambar 2 Jurnal) -->
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">
                PENGATURAN
            </div>

            <div class="space-y-1">
                @if(Auth::user()->isAdmin())
                    <a href="{{ route('wali-management.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('wali-management.*') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Manajemen Wali Murid</span>
                    </a>

                    <a href="{{ route('kelas.promosi') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('kelas.promosi') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                        <span>Kenaikan Kelas</span>
                    </a>

                    <a href="{{ route('kategori-kegiatan.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('kategori-kegiatan.*') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                        <span>Kategori Kegiatan</span>
                    </a>

                    <a href="{{ route('system.audit') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('system.audit') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Audit &amp; Backup</span>
                    </a>

                    <a href="{{ route('settings.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('settings.*') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span>Pengaturan &amp; SMTP</span>
                    </a>

                    <a href="{{ route('setup.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('setup.*') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 flex-shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Setup Awal Sekolah</span>
                    </a>
                @endif

                <!-- Profile -->
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('profile.*') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span>Profil Saya</span>
                </a>

                <!-- Change Password -->
                <a href="{{ route('password.change') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('password.change') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                    <span>Ubah Kata Sandi</span>
                </a>

                <!-- Logout -->
                <form method="POST" action="{{ route('logout', [], false) }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-rose-300 hover:bg-rose-500/20 hover:text-white transition text-left cursor-pointer">
                        <svg class="w-4 h-4 flex-shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>

    </nav>

    <!-- Sidebar Footer -->
    <div class="relative z-10 p-3.5 border-t border-slate-800 text-[11px] text-slate-400 text-center bg-slate-950/60">
        <p class="font-semibold text-slate-300">TKIT Al-Kautsar Kab. Bekasi</p>
        <p class="text-[10px] text-slate-500">Framework Laravel 13 & Livewire 4</p>
    </div>
</aside>

<!-- Backdrop overlay for mobile -->
<div id="sidebarBackdrop"
     onclick="toggleSidebar()"
     class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-40 lg:hidden hidden transition-opacity duration-300">
</div>
