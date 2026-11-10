<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Agenda & Jadwal Kegiatan Sekolah
            </h2>
            <p class="text-xs text-slate-500">Jadwal kegiatan belajar, outing class, dan parenting TKIT Al-Kautsar</p>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($jadwals as $j)
                <div class="bg-white rounded-3xl border border-slate-200/90 p-5 shadow-xs hover:border-emerald-300 transition flex items-start gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-700 border border-amber-200 flex flex-col items-center justify-center flex-shrink-0">
                        <span class="text-xs font-bold uppercase">{{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('M') }}</span>
                        <span class="text-lg font-black leading-none">{{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('d') }}</span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">
                            {{ $j->sasaran ?? 'Semua Santri' }}
                        </span>
                        <h3 class="text-sm font-bold text-slate-800 mt-1">{{ $j->kegiatan }}</h3>
                        <div class="mt-2 text-xs text-slate-500 space-y-0.5">
                            <p class="flex items-center gap-1.5">
                                <span>⏰</span> {{ $j->waktu ?? 'Waktu diberitahukan' }}
                            </p>
                            <p class="flex items-center gap-1.5">
                                <span>📍</span> {{ $j->lokasi ?? 'TKIT Al-Kautsar' }}
                            </p>
                        </div>
                        @if($j->keterangan)
                            <p class="mt-2 text-[11px] text-slate-600 bg-slate-50 p-2 rounded-xl">
                                {{ $j->keterangan }}
                            </p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-2 p-8 text-center text-slate-400 text-xs">
                    Belum ada agenda sekolah terjadwal.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
