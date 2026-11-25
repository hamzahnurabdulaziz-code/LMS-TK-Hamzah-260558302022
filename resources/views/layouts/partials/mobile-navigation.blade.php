{{-- MOBILE BOTTOM NAVIGATION BAR --}}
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
