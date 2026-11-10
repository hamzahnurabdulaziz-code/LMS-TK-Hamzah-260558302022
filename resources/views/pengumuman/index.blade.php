<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-500 text-slate-950">
                        <span>⚡</span> Livewire Real-Time
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Pengumuman Sekolah
                </h2>
                <p class="text-xs text-slate-500">Pemberitahuan resmi TKIT Al-Kautsar untuk guru & orang tua</p>
            </div>

            @if(Auth::user()->isGuru() || Auth::user()->isAdmin())
                <a href="{{ route('pengumuman.create') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition self-start sm:self-auto">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Buat Pengumuman</span>
                </a>
            @endif
        </div>
    </x-slot>

    <!-- LIVEWIRE REAL-TIME ANNOUNCEMENT COMPONENT -->
    <livewire:pengumuman-realtime />

</x-app-layout>
