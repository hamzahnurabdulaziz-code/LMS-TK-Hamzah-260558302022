{{-- TOPBAR (AdminLTE 3 Style Navbar) --}}
<header class="sticky top-0 z-30 bg-white border-b border-slate-200/90 shadow-xs transition-all no-print">
    <div class="px-4 sm:px-6 py-2.5 flex items-center justify-between gap-4">
        
        <!-- Left: Hamburger & Header Title -->
        <div class="flex items-center gap-3">
            <!-- Hamburger Toggle (Works on Mobile and Desktop) -->
            <button type="button"
                    onclick="toggleSidebar()"
                    aria-label="Buka atau tutup menu navigasi"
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
            @include('layouts.partials.notification-menu')
            @include('layouts.partials.profile-menu')
        </div>
    </div>
</header>
