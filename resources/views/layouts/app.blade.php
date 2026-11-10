<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'TKIT Al-Kautsar') }} - Sistem Informasi Sekolah</title>

    <!-- Google Fonts: Plus Jakarta Sans & Amiri -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <!-- Tailwind CDN with fallback configuration -->
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                            arabic: ['"Amiri"', 'serif'],
                        },
                        colors: {
                            emerald: {
                                50: '#ecfdf5',
                                100: '#d1fae5',
                                200: '#a7f3d0',
                                300: '#6ee7b7',
                                400: '#34d399',
                                500: '#10b981',
                                600: '#059669',
                                700: '#047857',
                                800: '#065f46',
                                900: '#064e3b',
                                950: '#022c22',
                            }
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            margin: 0;
            overflow-x: hidden;
        }

        /* Sidebar Glass & Luxury Emerald Styling */
        .sidebar-container {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            box-shadow: 4px 0 24px -2px rgba(15, 23, 42, 0.45);
        }

        .custom-sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .custom-sidebar-scroll::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }

        .custom-sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(16, 185, 129, 0.3);
            border-radius: 4px;
        }

        /* Main Content wrapper matching AdminLTE responsive layout */
        .main-wrapper {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        @media (min-width: 1024px) {
            .main-wrapper {
                margin-left: 18rem; /* 72 = 18rem */
            }
        }

        @media print {
            .main-wrapper {
                margin-left: 0 !important;
            }
            #appSidebar, header, footer, .no-print, .mobile-bottom-nav {
                display: none !important;
            }
        }
    </style>
    @livewireStyles
</head>

<body class="h-full bg-slate-100 antialiased selection:bg-emerald-500 selection:text-white">
    <!-- SIDEBAR -->
    @include('layouts.navigation')

    <!-- MAIN PAGE WRAPPER -->
    <div class="main-wrapper">
        <!-- TOPBAR (AdminLTE 3 Style Navbar) -->
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200/90 shadow-xs transition-all no-print">
            <div class="px-4 sm:px-6 py-2.5 flex items-center justify-between gap-4">
                
                <!-- Left: Hamburger & Header Title -->
                <div class="flex items-center gap-3">
                    <!-- Hamburger Toggle (Works on Mobile and Desktop) -->
                    <button type="button"
                            onclick="toggleSidebar()"
                            class="p-2 rounded-xl text-slate-600 hover:text-emerald-700 hover:bg-slate-100 transition border border-slate-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <div>
                        @isset($header)
                            {{ $header }}
                        @else
                            <h1 class="text-base sm:text-lg font-bold text-slate-800 tracking-tight">
                                {{ config('app.name', 'TKIT Al-Kautsar') }}
                            </h1>
                        @endisset
                    </div>
                </div>

                <!-- Right: Notification Bell, Profile & Logout -->
                <div class="flex items-center gap-2 sm:gap-3">
                    
                    <!-- NOTIFICATION BELL (Fitur Notifikasi Langsung & Informasi Terkini) -->
                    <div class="relative">
                        <button type="button"
                                onclick="toggleNotifDropdown()"
                                class="relative p-2 rounded-xl text-slate-600 hover:text-emerald-700 hover:bg-slate-100 transition border border-slate-200">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if(($unreadNotifCount ?? 0) > 0 || (isset($headerPengumumans) && $headerPengumumans->isNotEmpty()))
                                <span class="absolute top-1.5 right-1.5 flex h-2.5 w-2.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
                                </span>
                            @endif
                        </button>

                        <!-- Notification Dropdown Menu -->
                        <div id="notifDropdown"
                             class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white shadow-2xl border border-slate-200 py-2 z-50 text-xs divide-y divide-slate-100">
                            <div class="px-4 py-2.5 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm">🔔</span>
                                    <span class="font-extrabold text-slate-800">Pemberitahuan & Informasi</span>
                                </div>
                                @if(($unreadNotifCount ?? 0) > 0)
                                    <form method="POST" action="{{ route('notifikasi.readAll') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-bold text-emerald-600 hover:underline">
                                            Tandai Semua Dibaca
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <!-- List Notifikasi Khusus (Wali Santri & Dewan Guru) -->
                            <div class="px-4 py-1.5 bg-slate-50 text-[10px] font-bold text-slate-500 uppercase tracking-wider flex items-center justify-between">
                                <span>{{ Auth::user()->isWaliMurid() ? 'Pemberitahuan Wali Santri' : 'Pemberitahuan Guru & Surat Masuk' }}</span>
                                @if(($unreadNotifCount ?? 0) > 0)
                                    <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold bg-rose-500 text-white">
                                        {{ $unreadNotifCount }} Baru
                                    </span>
                                @endif
                            </div>
                            <div class="max-h-64 overflow-y-auto divide-y divide-slate-100">
                                @forelse($headerNotifikasis ?? [] as $ntf)
                                    @php
                                        $isLink = !empty($ntf->link_url);
                                    @endphp
                                    <{{ $isLink ? 'a href='.$ntf->link_url : 'div' }} class="block p-3 hover:bg-slate-50 transition flex items-start gap-2.5 {{ is_null($ntf->dibaca_pada) ? 'bg-emerald-50/50' : '' }}">
                                        <span class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ is_null($ntf->dibaca_pada) ? 'bg-rose-500 animate-pulse' : 'bg-slate-300' }}"></span>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-1">
                                                <p class="font-bold text-slate-800 text-[11px] leading-tight truncate">{{ $ntf->judul }}</p>
                                                @if($ntf->tipe === 'izin_sakit')
                                                    <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200 flex-shrink-0">
                                                        Surat Masuk
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-slate-600 text-[10px] mt-0.5 line-clamp-2 leading-relaxed">{{ $ntf->isi }}</p>
                                            <div class="flex items-center justify-between mt-1">
                                                <span class="text-[9px] text-slate-400">{{ $ntf->created_at->diffForHumans() }}</span>
                                                @if($isLink)
                                                    <span class="text-[9px] font-bold text-emerald-600 flex items-center gap-0.5 hover:underline">
                                                        <span>Buka Detail</span>
                                                        <span>→</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </{{ $isLink ? 'a' : 'div' }}>
                                @empty
                                    <div class="p-4 text-center text-slate-400 text-[11px]">
                                        Belum ada pesan pemberitahuan baru.
                                    </div>
                                @endforelse
                            </div>

                            <!-- List Pengumuman Sekolah Terkini -->
                            <div class="px-4 py-2 bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                Pengumuman Sekolah Terbaru
                            </div>
                            <div class="max-h-52 overflow-y-auto divide-y divide-slate-100">
                                @forelse($headerPengumumans ?? [] as $hp)
                                    <a href="{{ route('pengumuman.show', $hp) }}" class="block p-3 hover:bg-emerald-50/60 transition">
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800">
                                                {{ $hp->kategori ?? 'Umum' }}
                                            </span>
                                            <span class="text-[9px] text-slate-400">{{ $hp->tanggal_publish->translatedFormat('d M Y') }}</span>
                                        </div>
                                        <p class="font-bold text-slate-800 text-[11px] line-clamp-1">{{ $hp->judul }}</p>
                                        <p class="text-slate-500 text-[10px] mt-0.5 line-clamp-1">{{ Str::limit(strip_tags($hp->isi), 80) }}</p>
                                    </a>
                                @empty
                                    <div class="p-3 text-center text-slate-400 text-[11px]">
                                        Belum ada pengumuman baru.
                                    </div>
                                @endforelse
                            </div>

                            <div class="p-2 text-center bg-slate-50">
                                <a href="{{ route('pengumuman.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                                    Buka Papan Pengumuman Lengkap →
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- User Profile Dropdown Pill -->
                    <div class="relative">
                        <button type="button"
                                onclick="toggleUserDropdown()"
                                class="flex items-center gap-2 p-1 sm:px-2.5 sm:py-1 rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50 transition">
                            <img src="{{ Auth::user()->foto_url }}" alt="{{ Auth::user()->name }}" class="w-8 h-8 rounded-lg object-cover shadow-xs border border-emerald-500/30">
                            <span class="hidden md:inline text-xs font-bold text-slate-700">
                                {{ Str::limit(Auth::user()->name ?? 'Pengguna', 16) }}
                            </span>
                            <svg class="w-3.5 h-3.5 text-slate-400 hidden sm:inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div id="userDropdown"
                             class="hidden absolute right-0 mt-2 w-48 rounded-2xl bg-white shadow-xl border border-slate-200 py-1.5 z-50 text-xs">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="font-bold text-slate-800 truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ Auth::user()->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-slate-50 text-slate-700 font-medium">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                Profile
                            </a>
                            <a href="{{ route('password.change') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-slate-50 text-slate-700 font-medium">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                </svg>
                                Change Password
                            </a>
                            <div class="border-t border-slate-100 my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 hover:bg-rose-50 text-rose-600 font-semibold text-left">
                                    <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </header>

        <!-- FLASH NOTIFICATIONS -->
        <div class="px-4 sm:px-6 lg:px-8 pt-4 no-print">
            @if(session('success'))
                <div class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 text-lg leading-none">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 text-lg leading-none">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-xs">
                    <p class="font-bold mb-1">Terdapat kesalahan pengisian data:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs text-rose-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- MAIN BODY CONTENT (extra bottom padding on mobile for sticky navigation bar) -->
        <main class="flex-1 px-3 sm:px-6 lg:px-8 py-4 sm:py-6 pb-24 lg:pb-8">
            {{ $slot }}
        </main>

        <!-- FOOTER (Matches Gambar 2: "© 2025 TKIT Al-Kautsar. All rights reserved. | Sistem Informasi Sekolah") -->
        <footer class="bg-white border-t border-slate-200/90 py-4 px-4 sm:px-6 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2 no-print">
            <div>
                <span>© {{ date('Y') }} <strong>TKIT Al-Kautsar</strong>. All rights reserved.</span>
            </div>
            <div class="text-slate-400 font-medium">
                Sistem Informasi Sekolah • Framework Laravel 13 & Livewire 4
            </div>
        </footer>
    </div>

    <!-- MOBILE BOTTOM NAVIGATION BAR (Khusus Smartphone & Tablet agar nyaman digunakan dengan satu tangan) -->
    <nav class="mobile-bottom-nav lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 px-2 py-2 flex items-center justify-around shadow-[0_-4px_20px_rgba(0,0,0,0.06)] no-print">
        @if(!Auth::user()->isWaliMurid())
            <!-- GURU / ADMIN MOBILE TABS -->
            <a href="{{ route('dashboard') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('dashboard') ? 'text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('siswa.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('siswa.*') || request()->routeIs('siswas.*') ? 'text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span>Santri</span>
            </a>

            <a href="{{ route('absensi.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('absensi.*') ? 'text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Presensi</span>
            </a>

            <a href="{{ route('ai-asisten.index') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('ai-asisten.*') ? 'text-amber-600' : 'text-slate-500 hover:text-amber-600' }}">
                <span class="text-lg leading-none mb-0.5">✨</span>
                <span>AI Asisten</span>
            </a>

            <button type="button"
                    onclick="toggleSidebar()"
                    class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold text-slate-500 hover:text-slate-800">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <span>Menu</span>
            </button>
        @else
            <!-- WALI MURID MOBILE TABS -->
            <a href="{{ route('dashboard') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('dashboard') ? 'text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('wali.anak') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('wali.anak') ? 'text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>Anak</span>
            </a>

            <a href="{{ route('wali.absensi') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('wali.absensi') ? 'text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Presensi</span>
            </a>

            <a href="{{ route('wali.perkembangan') }}"
               class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold transition {{ request()->routeIs('wali.perkembangan') ? 'text-emerald-700' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span>Catatan</span>
            </a>

            <button type="button"
                    onclick="toggleSidebar()"
                    class="flex flex-col items-center justify-center flex-1 py-1 text-[10px] font-bold text-slate-500 hover:text-slate-800">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <span>Menu</span>
            </button>
        @endif
    </nav>

    <!-- Mobile Drawer & UI Javascript -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function toggleNotifDropdown() {
            const dd = document.getElementById('notifDropdown');
            if (dd) dd.classList.toggle('hidden');
        }

        function toggleUserDropdown() {
            const dd = document.getElementById('userDropdown');
            if (dd) dd.classList.toggle('hidden');
        }

        // Close dropdowns on outside click
        window.addEventListener('click', function(e) {
            if (!e.target.closest('#notifDropdown') && !e.target.closest('button[onclick="toggleNotifDropdown()"]')) {
                const dd = document.getElementById('notifDropdown');
                if (dd) dd.classList.add('hidden');
            }
            if (!e.target.closest('#userDropdown') && !e.target.closest('button[onclick="toggleUserDropdown()"]')) {
                const dd = document.getElementById('userDropdown');
                if (dd) dd.classList.add('hidden');
            }
        });
    </script>
    @livewireScripts
</body>
</html>
