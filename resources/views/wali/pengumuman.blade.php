<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Pengumuman Sekolah untuk Orang Tua
            </h2>
            <p class="text-xs text-slate-500">Pemberitahuan resmi dan surat edaran dari pihak sekolah</p>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-4">
        @forelse($pengumumans as $p)
            <div class="p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs hover:border-emerald-300 transition">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200">
                        {{ $p->kategori }}
                    </span>
                    <span class="text-xs text-slate-400 font-medium">
                        {{ \Carbon\Carbon::parse($p->tanggal_publish)->translatedFormat('l, d F Y') }}
                    </span>
                </div>

                <h3 class="text-base font-bold text-slate-800 mb-2">
                    {{ $p->judul }}
                </h3>

                <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-2xl border border-slate-100">
{{ $p->isi }}
                </p>

                <div class="mt-3 text-[11px] text-slate-400 text-right">
                    Dipublikasikan oleh: <strong class="text-slate-600">{{ $p->user->name ?? 'Admin Sekolah' }}</strong>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-slate-400 text-xs">
                Belum ada pengumuman untuk orang tua saat ini.
            </div>
        @endforelse

        <div>
            {{ $pengumumans->links() }}
        </div>
    </div>
</x-app-layout>
