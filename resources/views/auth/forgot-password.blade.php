<x-guest-layout>
    <div class="mb-5 text-center">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 text-xl font-bold mb-3 shadow-inner">
            🔑
        </div>
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">
            Lupa Kata Sandi?
        </h2>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
            Tidak masalah. Masukkan alamat email login Anda (Guru maupun Wali Murid). Kami akan mengirimkan tautan untuk membuat kata sandi baru secara instan.
        </p>
    </div>

    <!-- Session Status (Notifikasi Sukses Kirim Email) -->
    @if (session('status'))
        <div class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start gap-2 shadow-xs">
            <span class="text-base flex-shrink-0">📬</span>
            <div class="leading-relaxed">
                <p class="font-bold">Email Berhasil Dikirim!</p>
                <p class="mt-0.5">{{ session('status') }}</p>
                <p class="text-[11px] text-emerald-600 mt-1">Silakan buka kotak masuk (inbox) atau folder spam pada email Anda, lalu klik tombol verifikasi di dalamnya.</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                Alamat Email Akun Terdaftar <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       placeholder="nama@tkit-alkautsar.sch.id / email@gmail.com"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 placeholder-slate-400 @error('email') border-rose-400 bg-rose-50/30 @enderror">
            </div>
            @error('email')
                <p class="text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1">
                    <span>⚠️</span> <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold text-sm shadow-lg shadow-emerald-700/25 transition flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <span>Kirim Tautan Reset ke Email</span>
            </button>
        </div>

        <div class="text-center pt-3 border-t border-slate-100">
            <a href="{{ route('login') }}"
               class="text-xs font-bold text-slate-600 hover:text-emerald-700 hover:underline inline-flex items-center gap-1">
                <span>←</span>
                <span>Kembali ke Halaman Masuk (Login)</span>
            </a>
        </div>
    </form>
</x-guest-layout>
