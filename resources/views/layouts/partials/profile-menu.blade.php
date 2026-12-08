{{-- USER PROFILE DROPDOWN MENU --}}
<div class="relative">
    <button type="button"
            onclick="toggleUserDropdown()"
            aria-label="Buka menu profil pengguna"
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
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 hover:bg-slate-50 text-slate-700 font-medium">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Profil Saya
        </a>
        <a href="{{ route('password.change') }}" class="flex items-center gap-2 px-4 py-2.5 hover:bg-slate-50 text-slate-700 font-medium">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
            </svg>
            Ubah Kata Sandi
        </a>
        <div class="border-t border-slate-100 my-1"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2.5 hover:bg-rose-50 text-rose-600 font-semibold text-left cursor-pointer">
                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Keluar
            </button>
        </form>
    </div>
</div>
