<div>
    <div class="mb-4 text-center">
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">Lupa Kata Sandi</h2>
        <p class="text-xs text-slate-500 mt-1">Masukkan alamat email Anda untuk menerima instruksi pengaturan ulang kata sandi.</p>
    </div>

    @if($status)
        <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-bold">
            {{ $status }}
        </div>
    @endif

    <form wire:submit="sendResetLink" class="space-y-4">
        @csrf
        <div>
            <label for="forgot-email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Alamat Email Akun Terdaftar <span class="text-rose-500">*</span>
            </label>
            <input id="forgot-email" type="email"
                   wire:model="email"
                   name="email"
                   required
                   autofocus
                   class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('email') border-rose-500 @enderror">
            @error('email') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
                wire:loading.attr="disabled"
                wire:target="sendResetLink"
                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2 disabled:opacity-50">
            <span wire:loading.remove wire:target="sendResetLink">Kirim Tautan Reset Sandi →</span>
            <span wire:loading wire:target="sendResetLink">Mengirim Email...</span>
        </button>

        <div class="text-center pt-2">
            <a href="{{ route('login') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                ← Kembali ke Halaman Masuk
            </a>
        </div>
    </form>
</div>
