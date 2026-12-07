{{-- NOTIFICATION & ANNOUNCEMENT MENU DROPDOWN --}}
<div class="relative">
    <button type="button"
            onclick="toggleNotifDropdown()"
            aria-label="Buka menu pemberitahuan"
            class="relative inline-flex items-center justify-center min-w-[40px] min-h-[40px] p-2 rounded-xl text-slate-600 hover:text-emerald-700 hover:bg-slate-100 transition border border-slate-200 cursor-pointer">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if(($unreadNotifCount ?? 0) > 0 || (isset($headerPengumumans) && $headerPengumumans->isNotEmpty()))
            <span class="absolute top-1.5 right-1.5 flex h-2.5 w-2.5">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
            </span>
        @endif
    </button>

    <!-- Notification Dropdown Menu (Mobile-Safe Fixed Drawer on 320px+, Popover on sm+) -->
    <div id="notifDropdown"
         class="hidden fixed inset-x-3 top-16 sm:inset-x-auto sm:absolute sm:right-0 sm:top-full sm:mt-2 w-auto sm:w-96 max-h-[calc(100vh-5rem)] flex flex-col overflow-hidden rounded-2xl bg-white shadow-2xl border border-slate-200 py-2 z-50 text-xs divide-y divide-slate-100">
        <div class="px-4 py-2.5 flex items-center justify-between gap-2 flex-shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-sm">🔔</span>
                <span class="font-extrabold text-slate-800 truncate">Pemberitahuan &amp; Informasi</span>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                @if(($unreadNotifCount ?? 0) > 0)
                    <form method="POST" action="{{ route('notifikasi.readAll') }}">
                        @csrf
                        <button type="submit" class="min-h-[36px] px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 hover:bg-emerald-50 rounded-lg cursor-pointer">
                            Baca Semua
                        </button>
                    </form>
                @endif
                <button type="button"
                        onclick="toggleNotifDropdown()"
                        aria-label="Tutup panel notifikasi"
                        class="min-w-[40px] min-h-[40px] w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold flex items-center justify-center sm:hidden cursor-pointer">
                    ✕
                </button>
            </div>
        </div>

        <!-- List Notifikasi Khusus (Wali Santri & Dewan Guru) -->
        <div class="px-4 py-1.5 bg-slate-50 text-[10px] font-bold text-slate-500 uppercase tracking-wider flex items-center justify-between">
            <span>{{ Auth::user()->isWaliMurid() ? 'Pemberitahuan Wali Santri' : 'Pemberitahuan Guru & Surat Masuk' }}</span>
            @if(($unreadNotifCount ?? 0) > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold bg-rose-500 text-white">
                    {{ $unreadNotifCount }} Baru
                </span>
            @endif
        </div>
        <div class="max-h-64 overflow-y-auto divide-y divide-slate-100">
            @forelse($headerNotifikasis ?? [] as $ntf)
                @php
                    $rawUrl = trim((string) ($ntf->link_url ?? ''));
                    $isLink = $rawUrl !== '' && (str_starts_with($rawUrl, '/') || str_starts_with($rawUrl, 'http://') || str_starts_with($rawUrl, 'https://'));
                    $safeUrl = $isLink ? $rawUrl : '#';
                    $itemClasses = 'block p-3 hover:bg-slate-50 transition flex items-start gap-2.5 ' . (is_null($ntf->dibaca_pada) ? 'bg-emerald-50/50' : '');
                @endphp
                @if($isLink)
                    <a href="{{ $safeUrl }}" class="{{ $itemClasses }}">
                @else
                    <div class="{{ $itemClasses }}">
                @endif
                    <span class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ is_null($ntf->dibaca_pada) ? 'bg-rose-500 animate-pulse' : 'bg-slate-300' }}"></span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-1">
                            <p class="font-bold text-slate-800 text-[11px] leading-tight truncate">{{ $ntf->judul }}</p>
                            @if($ntf->tipe === 'izin_sakit')
                                <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200 flex-shrink-0">
                                    Surat Masuk
                                </span>
                            @endif
                        </div>
                        <p class="text-slate-600 text-[10px] mt-0.5 line-clamp-2 leading-relaxed">{{ $ntf->isi }}</p>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-[9px] text-slate-400">{{ $ntf->created_at->diffForHumans() }}</span>
                            @if($isLink)
                                <span class="text-[9px] font-bold text-emerald-600 flex items-center gap-0.5 hover:underline">
                                    <span>Buka Detail</span>
                                    <span>→</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @if($isLink)
                    </a>
                @else
                    </div>
                @endif
            @empty
                <div class="p-4 text-center text-slate-400 text-[11px]">
                    Belum ada pesan pemberitahuan baru.
                </div>
            @endforelse
        </div>

        <!-- List Pengumuman Sekolah Terkini -->
        <div class="px-4 py-2 bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
            Pengumuman Sekolah Terbaru
        </div>
        <div class="max-h-52 overflow-y-auto divide-y divide-slate-100">
            @forelse($headerPengumumans ?? [] as $hp)
                <a href="{{ route('pengumuman.show', $hp) }}" class="block p-3 hover:bg-emerald-50/60 transition">
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800">
                            {{ $hp->kategori ?? 'Umum' }}
                        </span>
                        <span class="text-[9px] text-slate-400">{{ $hp->tanggal_publish->translatedFormat('d M Y') }}</span>
                    </div>
                    <p class="font-bold text-slate-800 text-[11px] line-clamp-1">{{ $hp->judul }}</p>
                    <p class="text-slate-500 text-[10px] mt-0.5 line-clamp-1">{{ Str::limit(strip_tags($hp->isi), 80) }}</p>
                </a>
            @empty
                <div class="p-3 text-center text-slate-400 text-[11px]">
                    Belum ada pengumuman baru.
                </div>
            @endforelse
        </div>

        <div class="p-2 px-4 flex items-center justify-between gap-2 bg-slate-50 flex-shrink-0">
            <a href="{{ Auth::user()->isWaliMurid() ? route('wali.notifikasi') : route('notifikasi.index') }}"
               class="inline-flex items-center min-h-[38px] px-2 py-1.5 text-[11px] font-bold text-slate-700 hover:text-emerald-700 hover:underline">
                Kelola Notifikasi →
            </a>
            <a href="{{ route('pengumuman.index') }}" class="inline-flex items-center min-h-[38px] px-2 py-1.5 text-[11px] font-bold text-emerald-700 hover:underline">
                Pengumuman →
            </a>
        </div>
    </div>
</div>
