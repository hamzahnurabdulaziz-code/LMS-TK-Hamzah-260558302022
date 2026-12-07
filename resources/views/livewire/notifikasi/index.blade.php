<div class="max-w-4xl mx-auto space-y-5">
    <!-- INTRO CARD -->
    <div class="rounded-3xl bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 p-5 sm:p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-2xl font-bold flex-shrink-0 shadow-md">
                🔔
            </div>
            <div>
                <h1 class="text-base sm:text-lg font-extrabold text-white">Kotak Masuk Pemberitahuan</h1>
                <p class="text-xs text-slate-300 mt-0.5">
                    Menghapus pesan notifikasi di sini tidak memengaruhi data absensi, izin, perkembangan, atau pengumuman asli sekolah.
                </p>
            </div>
        </div>

        @if($totalCount > 0)
            <div class="flex flex-wrap items-center gap-2 self-end sm:self-center">
                @if($unreadCount > 0)
                    <button type="button"
                            wire:click="markAllRead"
                            wire:loading.attr="disabled"
                            class="min-h-[40px] px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                        ✓ Baca Semua ({{ $unreadCount }})
                    </button>
                @endif
                <button type="button"
                        wire:click="clearRead"
                        wire:loading.attr="disabled"
                        class="min-h-[40px] px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                    Hapus yang Dibaca
                </button>
                <button type="button"
                        wire:click="clearAll"
                        wire:loading.attr="disabled"
                        wire:confirm="Hapus seluruh {{ $totalCount }} notifikasi di kotak masuk Anda? Data asli (izin/absensi/rapor) tetap aman tersimpan."
                        class="min-h-[40px] px-3.5 py-2 rounded-xl bg-rose-500/90 hover:bg-rose-600 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                    Bersihkan Semua
                </button>
            </div>
        @endif
    </div>

    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    <!-- FILTER CHIPS -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        @foreach([
            'semua' => "Semua ({$totalCount})",
            'belum_dibaca' => "Belum Dibaca ({$unreadCount})",
            'sudah_dibaca' => 'Sudah Dibaca',
        ] as $key => $label)
            <button type="button"
                    wire:key="notif-filter-{{ $key }}"
                    wire:click="$set('statusFilter', '{{ $key }}')"
                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl font-bold transition cursor-pointer {{ $statusFilter === $key ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <!-- LIST NOTIFIKASI -->
    <div class="space-y-3">
        @forelse($notifikasis as $item)
            <div wire:key="inbox-notifikasi-{{ $item->id }}" class="rounded-2xl border transition p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 {{ is_null($item->dibaca_pada) ? 'bg-emerald-50/70 border-emerald-300 shadow-xs' : 'bg-white border-slate-200/90' }}">
                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-base flex-shrink-0 mt-0.5 {{ is_null($item->dibaca_pada) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500' }}">
                        {{ is_null($item->dibaca_pada) ? '✉️' : '📩' }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            @if(is_null($item->dibaca_pada))
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-rose-500 text-white">
                                    Baru
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-200 text-slate-600">
                                    Sudah Dibaca
                                </span>
                            @endif
                            <span class="text-[11px] text-slate-400">
                                {{ $item->created_at->translatedFormat('d M Y, H:i') }} ({{ $item->created_at->diffForHumans() }})
                            </span>
                        </div>

                        <h2 class="text-sm font-bold text-slate-800 break-words">
                            {{ $item->judul }}
                        </h2>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed break-words">
                            {{ $item->isi }}
                        </p>

                        @if($item->link_url && (str_starts_with($item->link_url, '/') || str_starts_with($item->link_url, 'http://') || str_starts_with($item->link_url, 'https://')))
                            <a href="{{ $item->link_url }}" class="inline-flex items-center gap-1 mt-2 text-xs font-bold text-emerald-700 hover:underline">
                                <span>Lihat Detail Terkait</span>
                                <span>→</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end sm:self-center flex-shrink-0">
                    @if(is_null($item->dibaca_pada))
                        <button type="button"
                                wire:click="markAsRead({{ $item->id }})"
                                wire:loading.attr="disabled"
                                class="min-h-[40px] px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-emerald-700 text-xs font-bold border border-emerald-300 shadow-xs transition cursor-pointer disabled:opacity-50">
                            Tandai Dibaca
                        </button>
                    @endif
                    <button type="button"
                            wire:click="deleteNotification({{ $item->id }})"
                            wire:loading.attr="disabled"
                            aria-label="Hapus notifikasi"
                            class="min-h-[40px] px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 transition cursor-pointer disabled:opacity-50">
                        Hapus
                    </button>
                </div>
            </div>
        @empty
            <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 shadow-xs text-slate-400">
                <p class="text-3xl mb-2">📭</p>
                <p class="font-bold text-sm text-slate-600">Tidak Ada Notifikasi</p>
                <p class="text-xs mt-1">Kotak masuk pemberitahuan Anda saat ini bersih.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $notifikasis->links() }}
    </div>
</div>
