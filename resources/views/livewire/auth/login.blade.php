<div>
    <div class="mb-5 text-center">
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">Portal Masuk Sistem</h2>
        <p class="text-xs text-slate-500 mt-1">Silakan masuk menggunakan akun terdaftar</p>
    </div>

    @php
        $showDemoTools = \App\Livewire\Actions\AuthAction::isDemoModeEnabled();
    @endphp

    @if($showDemoTools)
        <!-- Pilihan Portal: Guru vs Wali Murid (Hanya Lokal/Testing) -->
        <div class="mb-5 p-1 bg-slate-100 rounded-2xl border border-slate-200 grid grid-cols-2 gap-1" role="tablist" aria-label="Pilih portal masuk">
            <button type="button"
                    role="tab"
                    aria-selected="{{ $selectedPortal === 'guru' ? 'true' : 'false' }}"
                    wire:click="selectPortal('guru')"
                    class="py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer {{ $selectedPortal === 'guru' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <span>👩‍🏫</span>
                <span>Portal Guru</span>
            </button>
            <button type="button"
                    role="tab"
                    aria-selected="{{ $selectedPortal === 'wali' ? 'true' : 'false' }}"
                    wire:click="selectPortal('wali')"
                    class="py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer {{ $selectedPortal === 'wali' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <span>👨‍👩‍👦</span>
                <span>Portal Wali Santri</span>
            </button>
        </div>
    @endif

    <form wire:submit="login" class="space-y-4">
        @csrf
        @if($showDemoTools)
            <!-- Quick 1-Tap Login Pills for Testing on Mobile / PC (Tersembunyi di Produksi) -->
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
        @endif

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                Alamat Email Terdaftar <span class="text-rose-500">*</span>
            </label>
            <input id="email"
                   type="email"
                   wire:model="email"
                   required
                   autofocus
                   class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('email') border-rose-500 @enderror">
            @error('email')
                <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-[11px] font-bold text-emerald-700 hover:underline">
                        Lupa Kata Sandi?
                    </a>
                @endif
            </div>
            <x-forms.password-input
                id="password"
                name="password"
                wire:model="password"
                required
                autocomplete="current-password"
                placeholder="Masukkan kata sandi..."
                :error="$errors->has('password')"
            />
            @error('password')
                <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me"
                       type="checkbox"
                       wire:model="remember"
                       class="rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                <span class="text-xs text-slate-600 font-medium">Ingat Saya di Perangkat Ini</span>
            </label>
        </div>

        <button type="submit"
                wire:loading.attr="disabled"
                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2 disabled:opacity-60">
            <span wire:loading.remove>Masuk Sekarang →</span>
            <span wire:loading>Memverifikasi...</span>
        </button>

        <div class="pt-3 text-center border-t border-slate-100">
            <p class="text-xs text-slate-500">
                Belum memiliki akun?
                <a href="{{ route('register') }}" class="font-bold text-emerald-700 hover:underline">
                    Daftar sebagai Wali Murid
                </a>
            </p>
        </div>
    </form>
</div>
