<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Notifikasi & Pesan Sekolah
                </h2>
                <p class="text-xs text-slate-500">Pemberitahuan resmi mengenai ananda dan informasi akademik dari TKIT Al-Kautsar</p>
            </div>

            @if(isset($notifikasis) && $notifikasis->where('dibaca_pada', null)->count() > 0)
                <form method="POST" action="{{ route('notifikasi.readAll') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-5">

        <!-- INTRO CARD -->
        <div class="rounded-3xl bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 p-6 text-white shadow-md flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-2xl font-bold flex-shrink-0 shadow-md">
                    🔔
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Kotak Masuk Pemberitahuan</h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        Setiap pembaruan observasi guru, presensi, dan surat edaran sekolah dikirimkan langsung ke akun Anda.
                    </p>
                </div>
            </div>
        </div>

        <!-- LIST NOTIFIKASI -->
        <div class="space-y-3">
            @forelse($notifikasis as $item)
                <div class="rounded-2xl border transition p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 {{ is_null($item->dibaca_pada) ? 'bg-emerald-50/70 border-emerald-300 shadow-xs' : 'bg-white border-slate-200/90' }}">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center text-base flex-shrink-0 mt-0.5 {{ is_null($item->dibaca_pada) ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500' }}">
                            {{ is_null($item->dibaca_pada) ? '✉️' : '📩' }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 mb-1">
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

                            <h4 class="text-sm font-bold text-slate-800">
                                {{ $item->judul }}
                            </h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                {{ $item->isi }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 self-end sm:self-center flex-shrink-0">
                        @if(is_null($item->dibaca_pada))
                            <form method="POST" action="{{ route('notifikasi.read', $item->id) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-emerald-700 text-xs font-bold border border-emerald-300 shadow-xs transition">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 shadow-xs text-slate-400">
                    <p class="text-3xl mb-2">📭</p>
                    <p class="font-bold text-sm text-slate-600">Belum Ada Notifikasi</p>
                    <p class="text-xs mt-1">Seluruh pemberitahuan baru dari ustadzah dan sekolah akan muncul di halaman ini.</p>
                </div>
            @endforelse
        </div>

        @if(method_exists($notifikasis, 'links'))
            <div class="pt-2">
                {{ $notifikasis->links() }}
            </div>
        @endif

    </div>
</x-app-layout>
