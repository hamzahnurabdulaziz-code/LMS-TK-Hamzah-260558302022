<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-400 text-slate-950">
                        <span>✨</span> Fitur Cerdas Real-Time
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        Livewire & Gemini AI
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    AI Asisten Observasi Perkembangan Santri
                </h2>
                <p class="text-xs text-slate-500">Membantu guru menyusun narasi observasi pedagogis Islami dan rekomendasi tindak lanjut bagi orang tua</p>
            </div>
            
            <a href="{{ route('perkembangan.index') }}"
               class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-200 transition">
                <span>📋</span>
                <span>Daftar Perkembangan Santri</span>
            </a>
        </div>
    </x-slot>

    <!-- LIVEWIRE REAL-TIME AI COMPONENT -->
    <livewire:ai-asisten-realtime />

</x-app-layout>
