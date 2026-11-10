<section>
    <header class="border-b border-slate-100 pb-4">
        <div class="flex items-center gap-2">
            <span class="text-xl">🛡️</span>
            <h2 class="text-base font-bold text-slate-800">
                Ubah Alamat Email Akun
            </h2>
        </div>
        <p class="mt-1 text-xs text-slate-500">
            Perubahan alamat email utama memerlukan konfirmasi kata sandi dan verifikasi dua arah untuk melindungi akun Anda.
        </p>
    </header>

    {{-- Status Notifikasi --}}
    @if (session('status') === 'pending-email-sent')
        <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs shadow-xs">
            <div class="flex items-start gap-2">
                <span class="text-base flex-shrink-0">📬</span>
                <div>
                    <p class="font-bold">Tautan Konfirmasi Terkirim!</p>
                    <p class="mt-0.5">Kami telah mengirimkan tautan konfirmasi ke <strong>{{ $user->pending_email }}</strong>. Silakan periksa inbox atau spam email baru Anda untuk menyelesaikan perubahan.</p>
                </div>
            </div>
        </div>
    @elseif (session('status') === 'pending-email-resent')
        <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs shadow-xs">
            <p class="font-bold">Tautan konfirmasi berhasil dikirim ulang ke {{ $user->pending_email }}.</p>
        </div>
    @elseif (session('status') === 'pending-email-cancelled')
        <div class="mt-4 p-4 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 text-xs shadow-xs">
            <p class="font-bold">Pengajuan perubahan alamat email telah dibatalkan.</p>
        </div>
    @elseif (session('status') === 'email-changed-successfully')
        <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs shadow-xs">
            <p class="font-bold">Alhamdulillah! Alamat email akun Anda telah berhasil diperbarui dan diverifikasi.</p>
        </div>
    @endif

    {{-- Menunggu Verifikasi Box --}}
    @if ($user->pending_email)
        <div class="mt-5 p-4 rounded-xl bg-amber-50 border-2 border-dashed border-amber-300 text-amber-900">
            <div class="flex items-center gap-2 mb-2 font-bold text-sm">
                <span>⏳</span>
                <span>Menunggu Konfirmasi Email Baru</span>
            </div>
            <p class="text-xs text-amber-800 leading-relaxed">
                Anda telah mengajukan perubahan alamat email menjadi: <span class="font-bold underline text-amber-950">{{ $user->pending_email }}</span>.
                Email utama Anda saat ini tetap: <span class="font-semibold">{{ $user->email }}</span> sampai konfirmasi selesai.
            </p>

            <div class="mt-4 flex flex-wrap gap-2 items-center">
                <form method="POST" action="{{ route('profile.email.resend') }}">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-xs transition cursor-pointer">
                        Kirim Ulang Tautan Konfirmasi
                    </button>
                </form>

                <form method="POST" action="{{ route('profile.email.cancel') }}">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-lg bg-white border border-rose-300 hover:bg-rose-50 text-rose-700 font-bold text-xs shadow-xs transition cursor-pointer">
                        Batalkan Pengajuan
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Form Ajukan Perubahan Email --}}
    <form method="POST" action="{{ route('profile.email.change') }}" class="mt-5 space-y-4">
        @csrf

        <div>
            <label for="change_email_current_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                Kata Sandi Saat Ini <span class="text-rose-500">*</span>
            </label>
            <input id="change_email_current_password"
                   name="current_password"
                   type="password"
                   required
                   autocomplete="current-password"
                   placeholder="Masukkan kata sandi login saat ini..."
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 @error('current_password') border-rose-400 bg-rose-50/30 @enderror">
            @error('current_password')
                <p class="text-xs text-rose-600 font-semibold mt-1 flex items-center gap-1">
                    <span>⚠️</span> <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div>
            <label for="change_email_new" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                Alamat Email Baru <span class="text-rose-500">*</span>
            </label>
            <input id="change_email_new"
                   name="email"
                   type="email"
                   required
                   autocomplete="email"
                   placeholder="contoh: email.baru@gmail.com"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 @error('email') border-rose-400 bg-rose-50/30 @enderror">
            @error('email')
                <p class="text-xs text-rose-600 font-semibold mt-1 flex items-center gap-1">
                    <span>⚠️</span> <span>{{ $message }}</span>
                </p>
            @enderror
            <p class="text-[11px] text-slate-500 mt-1">
                Tautan konfirmasi aman akan dikirimkan ke alamat email baru ini dan berlaku selama 60 menit.
            </p>
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="py-2.5 px-5 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold text-xs shadow-md shadow-emerald-700/20 transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span>Ajukan Perubahan Email</span>
            </button>
        </div>
    </form>
</section>
