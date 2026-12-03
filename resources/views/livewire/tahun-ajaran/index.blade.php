<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Konfigurasi & Kalender
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Tahun Ajaran & Periode Akademik
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola periode aktif, tanggal mulai & selesai, dan pengalihan tahun ajaran sekolah</p>
        </div>

        @if(auth()->user()?->isAdmin())
            <div class="flex items-center gap-2.5">
                <a href="{{ route('tahun-ajaran.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-xs hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Tambah Tahun Ajaran Baru
                </a>
            </div>
        @endif
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('success') }}</span>
            <span class="text-lg">✓</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('error') }}</span>
            <span class="text-lg">⚠️</span>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @forelse($tahunAjarans as $ta)
            <div wire:key="tahun-ajaran-{{ $ta->id }}" class="rounded-3xl bg-white border {{ $ta->status === 'aktif' ? 'border-emerald-400 ring-2 ring-emerald-400/20 shadow-md' : 'border-slate-200' }} p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <h3 class="text-lg font-extrabold text-slate-800">{{ $ta->nama }}</h3>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $ta->status === 'aktif' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                            {{ ucfirst($ta->status) }}
                        </span>
                    </div>

                    <div class="space-y-1.5 text-xs text-slate-600 mb-4">
                        <p>📅 Periode: 
                            <span class="font-medium text-slate-800">
                                {{ $ta->tanggal_mulai ? $ta->tanggal_mulai->translatedFormat('d M Y') : '-' }} s/d {{ $ta->tanggal_selesai ? $ta->tanggal_selesai->translatedFormat('d M Y') : '-' }}
                            </span>
                        </p>
                        <p>🏫 Rombel Kelas: <span class="font-bold text-emerald-700">{{ $ta->kelas_count }} kelas</span></p>
                        <p>👥 Santri Terdaftar: <span class="font-bold text-slate-800">{{ $ta->siswa_kelas_count }} santri</span></p>
                    </div>
                </div>

                @if(auth()->user()?->isAdmin())
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('tahun-ajaran.edit', $ta) }}"
                               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                Edit
                            </a>

                            @if($ta->status !== 'aktif')
                                <button type="button"
                                        wire:click="activate({{ $ta->id }})"
                                        wire:confirm="Aktifkan tahun ajaran {{ $ta->nama }} sebagai periode aktif sekolah?"
                                        wire:loading.attr="disabled"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 disabled:opacity-60 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer">
                                    Aktifkan
                                </button>
                            @endif
                        </div>

                        @if($ta->status !== 'aktif' && $ta->kelas_count === 0 && $ta->siswa_kelas_count === 0)
                            <form method="POST" action="{{ route('tahun-ajaran.destroy', $ta) }}" onsubmit="return confirm('Hapus tahun ajaran ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Hapus tahun ajaran {{ $ta->nama }}" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="col-span-full">
                <x-empty-states.empty
                    icon="📅"
                    title="Tahun Ajaran Belum Ada"
                    description="Belum ada periode tahun ajaran yang dibuat."
                />
            </div>
        @endforelse
    </div>
</div>
