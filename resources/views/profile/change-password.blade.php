<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-600 text-white">
                        <span>🔐</span> Keamanan Akun
                    </span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">
                        {{ Auth::user()->isGuru() ? 'Tenaga Pendidik / Guru' : (Auth::user()->isWaliMurid() ? 'Wali Santri' : 'Administrator') }}
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Ubah Kata Sandi (Change Password)
                </h2>
                <p class="text-xs text-slate-500">
                    Perbarui kata sandi secara berkala untuk menjaga kerahasiaan dan keamanan data santri di TKIT Al-Kautsar
                </p>
            </div>

            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-200 transition self-start sm:self-auto">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">

        <!-- KARTU INFORMASI AKUN SAAT INI -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-extrabold text-lg shadow-md flex-shrink-0">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-800">{{ Auth::user()->name }}</h3>
                    <p class="text-xs text-slate-500 flex items-center gap-1.5 mt-0.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span>{{ Auth::user()->email }}</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto">
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ Auth::user()->isGuru() ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                    {{ Auth::user()->isGuru() ? '👩‍🏫 Guru Kelas' : (Auth::user()->isWaliMurid() ? '👨‍👩‍👧 Wali Santri' : '🛡️ Administrator') }}
                </span>
            </div>
        </div>

        <!-- FORM UBAH KATA SANDI -->
        <div class="rounded-3xl bg-white border border-slate-200/90 shadow-xs p-6 sm:p-8 space-y-6">
            
            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs">🔑</span>
                    <span>Formulir Penggantian Kata Sandi</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Silakan isi kata sandi Anda yang lama, kemudian buat kata sandi baru minimal 8 karakter.
                </p>
            </div>

            <form method="POST" action="{{ route('password.change.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- 1. Current Password -->
                <div>
                    <label for="current_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input id="current_password"
                               type="password"
                               name="current_password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan kata sandi lama Anda..."
                               class="w-full px-4 py-3 pe-11 rounded-2xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs @error('current_password') border-rose-400 bg-rose-50/30 @enderror">
                        <button type="button"
                                onclick="toggleVisibility('current_password', this)"
                                class="absolute inset-y-0 right-0 pe-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-hidden"
                                title="Lihat/Sembunyikan Sandi">
                            <span class="text-sm">👁️</span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1">
                            <span>⚠️</span> <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- 2. New Password -->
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
                               placeholder="Minimal 8 karakter baru..."
                               class="w-full px-4 py-3 pe-11 rounded-2xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs @error('password') border-rose-400 bg-rose-50/30 @enderror">
                        <button type="button"
                                onclick="toggleVisibility('password', this)"
                                class="absolute inset-y-0 right-0 pe-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-hidden"
                                title="Lihat/Sembunyikan Sandi">
                            <span class="text-sm">👁️</span>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1">
                            <span>⚠️</span> <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- 3. Confirm New Password -->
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
                               class="w-full px-4 py-3 pe-11 rounded-2xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs">
                        <button type="button"
                                onclick="toggleVisibility('password_confirmation', this)"
                                class="absolute inset-y-0 right-0 pe-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-hidden"
                                title="Lihat/Sembunyikan Sandi">
                            <span class="text-sm">👁️</span>
                        </button>
                    </div>
                </div>

                <!-- Petunjuk Keamanan -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 space-y-1.5">
                    <p class="font-bold text-slate-800 flex items-center gap-1.5">
                        <span>💡</span> <span>Tips Keamanan Kata Sandi:</span>
                    </p>
                    <ul class="list-disc list-inside space-y-1 text-[11px] text-slate-500 ps-1">
                        <li>Gunakan kombinasi minimal 8 karakter dengan huruf kapital, huruf kecil, dan angka.</li>
                        <li>Hindari menggunakan tanggal lahir, nomor HP, atau nama yang mudah ditebak.</li>
                        <li>Ingat baik-baik kata sandi Anda dan jangan bagikan kepada pihak lain.</li>
                    </ul>
                </div>

                <!-- Tombol Aksi -->
                <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <button type="submit"
                            class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-extrabold text-xs shadow-lg shadow-emerald-700/20 transition flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan Perubahan Kata Sandi</span>
                    </button>

                    <a href="{{ route('profile.edit') }}"
                       class="text-xs font-bold text-slate-500 hover:text-emerald-700 transition">
                        Kelola Profil Lainnya →
                    </a>
                </div>
            </form>

        </div>

    </div>

    <!-- Script Show/Hide Password -->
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
</x-app-layout>
