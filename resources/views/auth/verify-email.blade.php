<x-guest-layout>
    <div class="mb-5 text-center">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 text-xl font-bold mb-3 shadow-inner">
            ✉️
        </div>
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">
            Verifikasi Alamat Email Anda
        </h2>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
            Terima kasih telah mendaftar di <strong>Sistem Informasi TKIT Al-Kautsar</strong>. Sebelum memulai, silakan klik tautan verifikasi yang baru saja kami kirimkan ke kotak masuk email Anda.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start gap-2 shadow-xs">
            <span class="text-base flex-shrink-0">📬</span>
            <div class="leading-relaxed">
                <p class="font-bold">Tautan Verifikasi Baru Terkirim!</p>
                <p class="mt-0.5">Tautan verifikasi baru telah dikirimkan ke alamat email yang Anda daftarkan. Silakan periksa inbox atau folder spam Anda.</p>
            </div>
        </div>
    @endif

    <div class="space-y-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold text-sm shadow-lg shadow-emerald-700/25 transition flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <span>Kirim Ulang Email Verifikasi</span>
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center pt-2">
            @csrf
            <button type="submit"
                    class="text-xs font-bold text-slate-500 hover:text-rose-600 underline cursor-pointer transition">
                Keluar dari Sesi (Log Out)
            </button>
        </form>
    </div>
</x-guest-layout>
