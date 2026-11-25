<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    Layanan Mandiri Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Surat Izin Santri AI
                </h2>
                <p class="text-xs text-slate-500">Pemberitahuan izin atau sakit dengan bantuan asisten cerdas Gemini AI</p>
            </div>
            <a href="{{ route('wali.absensi') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                <span>← Kembali ke Presensi</span>
            </a>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @livewire('wali-murid.surat-izin-ai')
    </div>
</x-app-layout>
