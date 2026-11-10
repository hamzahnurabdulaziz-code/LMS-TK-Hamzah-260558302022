<x-guest-layout>
    <div class="mb-5 text-center">
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">Portal Masuk Sistem</h2>
        <p class="text-xs text-slate-500 mt-1">Silakan masuk menggunakan akun terdaftar</p>
    </div>

    <!-- Pilihan Portal: Guru vs Wali Murid -->
    <div class="mb-5 p-1 bg-slate-100 rounded-2xl border border-slate-200 grid grid-cols-2 gap-1">
        <button type="button"
                id="portalGuruBtn"
                onclick="pilihPortal('guru')"
                class="py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 bg-emerald-600 text-white shadow-sm">
            <span>👩‍🏫</span>
            <span>Portal Guru</span>
        </button>
        <button type="button"
                id="portalWaliBtn"
                onclick="pilihPortal('wali')"
                class="py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5">
            <span>👨‍👩‍👦</span>
            <span>Portal Wali Santri</span>
        </button>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div id="infoPortal" class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-[11px] text-emerald-900 flex items-center gap-2">
        <span class="text-base flex-shrink-0">🔐</span>
        <span id="infoPortalText">Khusus Tenaga Pendidik & Pengelola: Akses kelola kegiatan belajar, observasi siswa, dan administrasi sekolah.</span>
    </div>

    <form method="POST" action="{{ route('login', [], false) }}" class="space-y-4">
        @csrf

        <!-- Quick 1-Tap Login Pills for Testing on Mobile / PC -->
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider text-center mb-1.5">⚡ Masuk 1-Klik Akun Demo (HP & Laptop):</p>
            <div class="grid grid-cols-2 gap-1.5">
                <a href="{{ route('demo.login', 'guru') }}" class="py-1.5 px-2 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[11px] font-bold text-center transition flex items-center justify-center gap-1">
                    <span>👩‍🏫</span> <span>Demo Guru</span>
                </a>
                <a href="{{ route('demo.login', 'wali') }}" class="py-1.5 px-2 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-[11px] font-bold text-center transition flex items-center justify-center gap-1">
                    <span>👨‍👩‍👧</span> <span>Demo Wali Murid</span>
                </a>
            </div>
        </div>

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                Alamat Email Terdaftar <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="nama@tkit-alkautsar.sch.id"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 placeholder-slate-400">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-rose-600" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-emerald-700 hover:text-emerald-800 hover:underline" href="{{ route('password.request') }}">
                        Lupa sandi?
                    </a>
                @endif
            </div>

            <div class="relative">
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="••••••••"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 placeholder-slate-400">
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-rose-600" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me"
                       type="checkbox"
                       checked
                       name="remember"
                       class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span class="ms-2 text-xs text-slate-600 font-medium">Ingat Sesi Saya</span>
            </label>
        </div>

        <div class="pt-2">
            <button type="submit"
                    id="submitBtn"
                    class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold text-sm shadow-lg shadow-emerald-700/25 transition flex items-center justify-center gap-2">
                <span id="btnText">Masuk ke Sistem</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
        </div>

        <!-- Pendaftaran Akun -->
        <div class="text-center pt-3 border-t border-slate-100">
            <p class="text-xs text-slate-500">
                Belum memiliki akun terdaftar?
                <a href="{{ route('register') }}" class="font-bold text-emerald-700 hover:text-emerald-800 hover:underline ms-1">
                    Daftar Akun Baru (Wali Santri / Guru)
                </a>
            </p>
        </div>
    </form>

    <script>
        function pilihPortal(portal) {
            const btnGuru = document.getElementById('portalGuruBtn');
            const btnWali = document.getElementById('portalWaliBtn');
            const infoText = document.getElementById('infoPortalText');
            const emailInput = document.getElementById('email');
            const btnText = document.getElementById('btnText');

            if (portal === 'guru') {
                btnGuru.className = "py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 bg-emerald-600 text-white shadow-sm";
                btnWali.className = "py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5";
                infoText.innerText = "Khusus Tenaga Pendidik & Pengelola: Akses kelola kegiatan belajar, observasi siswa, dan administrasi sekolah.";
                emailInput.placeholder = "nama.guru@tkit-alkautsar.sch.id";
                btnText.innerText = "Masuk Portal Guru";
            } else {
                btnWali.className = "py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 bg-emerald-600 text-white shadow-sm";
                btnGuru.className = "py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5";
                infoText.innerText = "Portal Khusus Wali Santri: Pantau perkembangan dan catatan ananda secara pribadi dan aman.";
                emailInput.placeholder = "email.orangtua@email.com";
                btnText.innerText = "Masuk Portal Wali Santri";
            }
        }
    </script>
</x-guest-layout>
