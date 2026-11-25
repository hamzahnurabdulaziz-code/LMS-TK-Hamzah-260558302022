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

    <livewire:profile.change-password />
</x-app-layout>
