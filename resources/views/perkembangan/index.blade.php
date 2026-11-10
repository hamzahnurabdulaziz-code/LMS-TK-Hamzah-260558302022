<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-teal-500 text-white">
                        <span>⚡</span> Livewire Real-Time
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Perkembangan Siswa
                </h2>
                <p class="text-xs text-slate-500">Catatan hasil observasi belajar & perilaku anak usia dini TKIT Al-Kautsar</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('ai-asisten.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-slate-950 text-xs font-bold shadow-sm transition">
                    <span>✨</span>
                    <span>AI Asisten Penuh</span>
                </a>
            </div>
        </div>
    </x-slot>

    <!-- LIVEWIRE REAL-TIME OBSERVATION COMPONENT -->
    <livewire:perkembangan-realtime />

</x-app-layout>
