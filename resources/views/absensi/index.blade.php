<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500 text-white">
                        <span>⚡</span> Livewire Real-Time
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Presensi & Absensi Siswa
                </h2>
                <p class="text-xs text-slate-500">Pencatatan kehadiran harian santri TKIT Al-Kautsar secara langsung tanpa reload</p>
            </div>
            
            <a href="{{ route('laporan.absensi') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-200 transition self-start sm:self-auto">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Rekap & Cetak Laporan</span>
            </a>
        </div>
    </x-slot>

    <!-- LIVEWIRE REAL-TIME ATTENDANCE COMPONENT -->
    <livewire:absensi-realtime />

</x-app-layout>
