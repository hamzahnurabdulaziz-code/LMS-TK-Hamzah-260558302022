<x-guest-layout>
    <div class="mb-5 text-center">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 text-xl font-bold mb-3 shadow-inner">
            ✨
        </div>
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">
            Buat Kata Sandi Baru
        </h2>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
            Silakan tentukan kata sandi baru untuk akun login Anda di TKIT Al-Kautsar.
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                Alamat Email Terdaftar <span class="text-rose-500">*</span>
            </label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email', $request->email) }}"
                   required
                   autofocus
                   autocomplete="username"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 bg-slate-50 @error('email') border-rose-400 bg-rose-50/30 @enderror">
            @error('email')
                <p class="text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1">
                    <span>⚠️</span> <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                Kata Sandi Baru <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       placeholder="Minimal 8 karakter..."
                       class="w-full px-4 py-2.5 pe-10 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 @error('password') border-rose-400 bg-rose-50/30 @enderror">
                <button type="button"
                        onclick="toggleVisibility('password', this)"
                        class="absolute inset-y-0 right-0 pe-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-hidden">
                    <span class="text-sm">👁️</span>
                </button>
            </div>
            @error('password')
                <p class="text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1">
                    <span>⚠️</span> <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="Ketik ulang kata sandi baru..."
                       class="w-full px-4 py-2.5 pe-10 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 @error('password_confirmation') border-rose-400 bg-rose-50/30 @enderror">
                <button type="button"
                        onclick="toggleVisibility('password_confirmation', this)"
                        class="absolute inset-y-0 right-0 pe-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-hidden">
                    <span class="text-sm">👁️</span>
                </button>
            </div>
            @error('password_confirmation')
                <p class="text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1">
                    <span>⚠️</span> <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold text-sm shadow-lg shadow-emerald-700/25 transition flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Simpan Kata Sandi & Masuk</span>
            </button>
        </div>
    </form>

    <script>
        function toggleVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<span class="text-sm">🙈</span>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<span class="text-sm">👁️</span>';
            }
        }
    </script>
</x-guest-layout>
