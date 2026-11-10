<div class="space-y-6">

    <!-- SEARCH & CATEGORY FILTER -->
    <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <!-- Search input -->
            <div class="w-full sm:max-w-md">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari pengumuman..."
                       class="w-full text-xs rounded-xl border border-slate-200 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Categories Tabs -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                @foreach($kategoriList as $kat)
                    @php $actualVal = $kat === 'Semua' ? '' : $kat; @endphp
                    <button type="button"
                            wire:click="filterKategori('{{ $actualVal }}')"
                            class="px-3.5 py-1.5 rounded-xl font-bold transition flex-shrink-0 cursor-pointer {{ $kategori === $actualVal ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                        {{ $kat }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <!-- PENGUMUMAN GRID -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($pengumumans as $p)
            <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-emerald-300 hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $p->kategori === 'Parenting' ? 'bg-purple-50 text-purple-700 border border-purple-200' : ($p->kategori === 'Kegiatan' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200') }}">
                            {{ $p->kategori }}
                        </span>
                        <span class="text-[11px] text-slate-400 font-medium">
                            {{ \Carbon\Carbon::parse($p->tanggal_publish)->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <h3 class="text-base font-bold text-slate-800 leading-snug line-clamp-2 mb-2">
                        <a href="{{ route('pengumuman.show', $p) }}" class="hover:text-emerald-700 transition">
                            {{ $p->judul }}
                        </a>
                    </h3>

                    <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed mb-4">
                        {{ $p->isi }}
                    </p>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-[11px] text-slate-400">Oleh: {{ $p->user->name ?? 'Admin' }}</span>
                    <a href="{{ route('pengumuman.show', $p) }}" class="font-bold text-emerald-700 hover:underline">
                        Baca Selengkapnya →
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                <p class="text-3xl mb-2">📢</p>
                <p class="font-bold text-slate-600 text-sm">Tidak Ada Pengumuman Ditemukan</p>
                <p class="mt-1">Coba gunakan kata kunci pencarian yang lain.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $pengumumans->links() }}
    </div>

</div>
