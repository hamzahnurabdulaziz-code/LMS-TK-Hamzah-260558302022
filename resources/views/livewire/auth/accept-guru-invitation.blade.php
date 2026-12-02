<div class="space-y-5">
    <div class="text-center">
        <h2 class="text-lg font-extrabold text-slate-800">Aktivasi Akun Tenaga Pendidik</h2>
        @if($guruName !== '')
            <p class="text-xs text-slate-500 mt-1">{{ $guruName }} ({{ $email }})</p>
        @endif
    </div>

    @if($statusState === 'valid')
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
            Silakan buat kata sandi pribadi Anda (minimal 8 karakter) untuk menyelesaikan verifikasi email dan mengaktifkan akun.
        </div>

        <form wire:submit="activateAccount" class="space-y-4">
            <div>
                <label for="invitePassword" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                <input id="invitePassword" type="password" wire:model="password" autocomplete="new-password" required minlength="8"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                @error('password') <span class="text-xs text-rose-600 font-semibold">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="invitePasswordConfirm" class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input id="invitePasswordConfirm" type="password" wire:model="password_confirmation" autocomplete="new-password" required minlength="8"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <button type="submit" wire:loading.attr="disabled"
                    class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md transition cursor-pointer">
                Simpan Kata Sandi &amp; Aktifkan Akun
            </button>
        </form>
    @else
        <div role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-semibold">
            {{ $errorMessage }}
        </div>
        <a href="{{ route('login') }}" class="block w-full text-center py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">
            Kembali ke Halaman Login
        </a>
    @endif
</div>
