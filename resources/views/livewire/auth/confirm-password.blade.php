<div>
    <div class="mb-4 text-xs text-slate-600 leading-relaxed">
        Ini adalah area aman aplikasi. Silakan konfirmasikan kata sandi Anda sebelum melanjutkan.
    </div>

    <form wire:submit="confirmPassword" class="space-y-4">
        @csrf
        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Kata Sandi <span class="text-rose-500">*</span>
            </label>
            <x-forms.password-input
                id="password"
                name="password"
                wire:model="password"
                required
                autocomplete="current-password"
                placeholder="Masukkan kata sandi..."
                :error="$errors->has('password')"
            />
            @error('password') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
                wire:loading.attr="disabled"
                wire:target="confirmPassword"
                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2 disabled:opacity-50">
            <span wire:loading.remove wire:target="confirmPassword">Konfirmasi Sandi →</span>
            <span wire:loading wire:target="confirmPassword">Memverifikasi...</span>
        </button>
    </form>
</div>
