<div class="space-y-6">

    <!-- SUCCESS / ERROR FLASH MESSAGE -->
    @if(session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>✅</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
        </div>
    @endif

    <!-- TOP HEADER & CONTROLS -->
    <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-800 tracking-tight flex items-center gap-2">
                    <span>📢</span>
                    <span>Papan Pengumuman Sekolah</span>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Informasi resmi agenda kegiatan, parenting, dan surat edaran TKIT Al-Kautsar.
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                @if($canCreate)
                    <a href="{{ route('pengumuman.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition">
                        <span>+</span>
                        <span>Buat Pengumuman</span>
                    </a>
                @endif
            </div>
        </div>

        <!-- TABS (Semua vs Pengumuman Saya) -->
        @if($canCreate)
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3 text-xs">
                <button type="button"
                        wire:click="setTab('semua')"
                        class="px-4 py-2 rounded-xl font-bold transition cursor-pointer {{ $tab === 'semua' ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                    Semua Pengumuman
                </button>
                <button type="button"
                        wire:click="setTab('saya')"
                        class="px-4 py-2 rounded-xl font-bold transition cursor-pointer flex items-center gap-1.5 {{ $tab === 'saya' ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                    <span>Pengumuman Saya</span>
                    @if($myAnnouncementsCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $tab === 'saya' ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ $myAnnouncementsCount }}
                        </span>
                    @endif
                </button>
            </div>
        @endif

        <!-- SEARCH & CATEGORY FILTER -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
            <div class="w-full sm:max-w-md">
                <div class="relative">
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari pengumuman, agenda, atau tempat kegiatan..."
                           class="w-full text-xs rounded-xl border border-slate-200 pl-9 pr-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
                    <span class="absolute left-3 top-2.5 text-slate-400 text-xs">🔍</span>
                </div>
            </div>

            <!-- Categories Tabs -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                @foreach($kategoriList as $kat)
                    @php $actualVal = $kat === 'Semua' ? '' : $kat; @endphp
                    <button type="button"
                            wire:key="pengumuman-kat-{{ Str::slug($kat) }}"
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
            @php
                $isUnread = in_array($p->id, $unreadPengumumanIds);
                $isAuthor = Auth::id() === $p->user_id;
                $isAdmin = Auth::user()?->isAdmin();
            @endphp
            <div wire:key="pengumuman-card-{{ $p->id }}" class="rounded-3xl bg-white border {{ $isUnread ? 'border-emerald-400 ring-2 ring-emerald-200/50 bg-emerald-50/20' : 'border-slate-200/90' }} p-6 shadow-xs hover:border-emerald-300 hover:shadow-md transition flex flex-col justify-between relative">
                
                <div>
                    <!-- BADGES ROW -->
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $p->kategori === 'Parenting' ? 'bg-purple-50 text-purple-700 border border-purple-200' : ($p->kategori === 'Kegiatan' ? 'bg-amber-50 text-amber-700 border border-amber-200' : ($p->kategori === 'Akademik' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200')) }}">
                                {{ $p->kategori }}
                            </span>

                            @if($p->isDraft())
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-amber-100 text-amber-800 border border-amber-300">
                                    Draf
                                </span>
                            @endif

                            @if($isUnread)
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-rose-500 text-white animate-pulse">
                                    Baru
                                </span>
                            @endif

                            @if($p->lampiran)
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-100 text-slate-600 border border-slate-200 flex items-center gap-1">
                                    <span>📎</span>
                                    <span>Lampiran</span>
                                </span>
                            @endif
                        </div>

                        <span class="text-[11px] text-slate-400 font-medium">
                            {{ \Carbon\Carbon::parse($p->tanggal_publish)->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <!-- TARGET KELAS BADGE (IF CLASS TARGETED) -->
                    @if($p->target === 'Semua Kelas')
                        <div class="mb-2">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 text-[10px] font-bold border border-emerald-200">
                                <span>🏫</span>
                                <span>Semua Kelas TKIT Al-Kautsar{{ $p->tahunAjaran ? ' (' . $p->tahunAjaran->nama . ')' : '' }}</span>
                            </span>
                        </div>
                    @elseif($p->target === 'Kelas')
                        <div class="mb-2">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-teal-50 text-teal-800 text-[10px] font-bold border border-teal-200">
                                <span>👥</span>
                                <span>
                                    @if($p->kelasTargets->isNotEmpty())
                                        {{ $p->kelasTargets->pluck('nama_kelas')->join(', ') }}
                                    @elseif($p->kelas)
                                        {{ $p->kelas->nama_kelas }}
                                    @else
                                        Khusus Kelas
                                    @endif
                                </span>
                            </span>
                        </div>
                    @endif

                    <!-- TITLE -->
                    <h3 class="text-base font-bold text-slate-800 leading-snug line-clamp-2 mb-2">
                        <a href="{{ route('pengumuman.show', $p) }}" class="hover:text-emerald-700 transition">
                            {{ $p->judul }}
                        </a>
                    </h3>

                    <!-- ACTIVITY SCHEDULE SNIPPET (IF RELEVANT) -->
                    @if($p->tanggal_kegiatan || $p->tempat_kegiatan)
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 mb-3 space-y-1 text-[11px] text-slate-600">
                            @if($p->tanggal_kegiatan)
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-400">📅</span>
                                    <span class="font-semibold text-slate-700">{{ \Carbon\Carbon::parse($p->tanggal_kegiatan)->translatedFormat('l, d M Y') }}</span>
                                    @if($p->waktu_kegiatan)
                                        <span class="text-slate-400">•</span>
                                        <span>⏰ {{ $p->waktu_kegiatan }}</span>
                                    @endif
                                </div>
                            @endif
                            @if($p->tempat_kegiatan)
                                <div class="flex items-center gap-1.5 truncate">
                                    <span class="text-slate-400">📍</span>
                                    <span class="truncate">{{ $p->tempat_kegiatan }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- EXCERPT -->
                    <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed mb-4">
                        {{ $p->isi }}
                    </p>
                </div>

                <!-- FOOTER & ACTIONS -->
                <div class="pt-4 border-t border-slate-100 space-y-2 text-xs">
                    <div class="flex items-center justify-between text-[11px] text-slate-400">
                        <span>Oleh: <strong class="text-slate-600 font-semibold">{{ $p->user->name ?? 'Admin' }}</strong></span>
                        <a href="{{ route('pengumuman.show', $p) }}" class="font-bold text-emerald-700 hover:underline">
                            Baca Selengkapnya →
                        </a>
                    </div>

                    @if($isAdmin || $isAuthor)
                        <div class="pt-2 border-t border-slate-50 flex items-center justify-between text-[11px]">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('pengumuman.edit', $p) }}"
                                   class="text-slate-500 hover:text-emerald-700 font-bold transition">
                                    ✏️ Edit
                                </a>
                                @if($p->isDraft())
                                    <button type="button"
                                            wire:click="publishDraft({{ $p->id }})"
                                            wire:confirm="Terbitkan pengumuman draf ini sekarang? Notifikasi akan langsung dikirimkan ke wali murid."
                                            wire:loading.attr="disabled"
                                            class="text-emerald-600 hover:text-emerald-800 font-bold transition disabled:opacity-50">
                                        🚀 Terbitkan
                                    </button>
                                @endif
                            </div>
                            <button type="button"
                                    wire:click="delete({{ $p->id }})"
                                    wire:confirm="Yakin ingin menghapus pengumuman ini?"
                                    wire:loading.attr="disabled"
                                    class="text-rose-500 hover:text-rose-700 font-bold transition disabled:opacity-50">
                                🗑️ Hapus
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                <p class="text-3xl mb-2">📢</p>
                <p class="font-bold text-slate-600 text-sm">Tidak Ada Pengumuman Ditemukan</p>
                <p class="mt-1">
                    @if($tab === 'saya')
                        Anda belum membuat draf atau pengumuman. Klik tombol "+ Buat Pengumuman" di atas.
                    @else
                        Coba gunakan kata kunci pencarian atau filter kategori yang lain.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $pengumumans->links() }}
    </div>

</div>
