<div class="max-w-4xl mx-auto space-y-5">
    
    <!-- HEADER CARD -->
    <div class="rounded-3xl bg-gradient-to-r from-emerald-800 via-teal-800 to-slate-900 p-6 text-white shadow-md flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-2xl font-bold flex-shrink-0 shadow-md">
                📢
            </div>
            <div>
                <h3 class="text-base font-bold text-white">Pengumuman & Agenda Sekolah</h3>
                <p class="text-xs text-slate-200 mt-0.5">
                    Surat edaran, outing class, parenting, dan pemberitahuan khusus kelas ananda.
                </p>
            </div>
        </div>
    </div>

    <!-- PENGUMUMAN LIST -->
    <div class="space-y-4">
        @forelse($pengumumans as $p)
            @php
                $isUnread = in_array($p->id, $unreadPengumumanIds);
            @endphp
            <div wire:key="wali-pengumuman-{{ $p->id }}" class="p-6 rounded-3xl bg-white border {{ $isUnread ? 'border-emerald-400 ring-2 ring-emerald-200/50 bg-emerald-50/20' : 'border-slate-200/90' }} shadow-xs hover:border-emerald-300 transition space-y-3">
                
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $p->kategori === 'Parenting' ? 'bg-purple-50 text-purple-700 border border-purple-200' : ($p->kategori === 'Kegiatan' ? 'bg-amber-50 text-amber-700 border border-amber-200' : ($p->kategori === 'Akademik' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200')) }}">
                            {{ $p->kategori }}
                        </span>

                        @if($isUnread)
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-rose-500 text-white animate-pulse">
                                Baru
                            </span>
                        @endif

                        @if($p->target === 'Kelas')
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-teal-50 text-teal-800 border border-teal-200">
                                👥 {{ $p->kelasTargets->isNotEmpty() ? $p->kelasTargets->pluck('nama_kelas')->join(', ') : ($p->kelas->nama_kelas ?? 'Khusus Kelas') }}
                            </span>
                        @endif
                    </div>

                    <span class="text-xs text-slate-400 font-medium">
                        {{ \Carbon\Carbon::parse($p->tanggal_publish)->translatedFormat('l, d F Y') }}
                    </span>
                </div>

                <h3 class="text-base font-bold text-slate-800 hover:text-emerald-700 transition">
                    <a href="{{ route('pengumuman.show', $p) }}">
                        {{ $p->judul }}
                    </a>
                </h3>

                @if($p->tanggal_kegiatan || $p->tempat_kegiatan)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1 text-slate-600">
                        @if($p->tanggal_kegiatan)
                            <p><strong>📅 Tanggal:</strong> {{ \Carbon\Carbon::parse($p->tanggal_kegiatan)->translatedFormat('l, d M Y') }} {{ $p->waktu_kegiatan ? '• ' . $p->waktu_kegiatan : '' }}</p>
                        @endif
                        @if($p->tempat_kegiatan)
                            <p><strong>📍 Tempat:</strong> {{ $p->tempat_kegiatan }}</p>
                        @endif
                    </div>
                @endif

                <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-2xl border border-slate-100">
{{ $p->isi }}
                </p>

                <div class="pt-2 flex items-center justify-between text-xs">
                    <span class="text-[11px] text-slate-400">
                        Oleh: <strong class="text-slate-600">{{ $p->user->name ?? 'Admin Sekolah' }}</strong>
                    </span>

                    <div class="flex items-center gap-3">
                        @if($p->lampiran)
                            <a href="{{ $p->lampiran_url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-teal-700 hover:underline flex items-center gap-1">
                                <span>📎</span>
                                <span>Unduh Lampiran</span>
                            </a>
                        @endif

                        <a href="{{ route('pengumuman.show', $p) }}" class="font-bold text-emerald-700 hover:underline">
                            Lihat Rincian →
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                <p class="text-3xl mb-2">📢</p>
                <p class="font-bold text-slate-600 text-sm">Belum Ada Pengumuman</p>
                <p class="mt-1">Pemberitahuan resmi dan surat edaran dari dewan guru akan tampil di halaman ini.</p>
            </div>
        @endforelse
    </div>

    @if(method_exists($pengumumans, 'links'))
        <div class="pt-2">
            {{ $pengumumans->links() }}
        </div>
    @endif
</div>
