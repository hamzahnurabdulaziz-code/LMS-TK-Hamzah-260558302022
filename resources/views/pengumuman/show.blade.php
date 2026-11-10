<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('pengumuman.index') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Detail Pengumuman
                </h2>
                <p class="text-xs text-slate-500">Informasi resmi TKIT Al-Kautsar</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-9 shadow-xs">
            
            <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100 mb-6">
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                        {{ $pengumuman->kategori }}
                    </span>
                    <span class="text-xs text-slate-400">
                        Dipublikasikan pada {{ \Carbon\Carbon::parse($pengumuman->tanggal_publish)->translatedFormat('l, d F Y') }}
                    </span>
                </div>

                @if(!Auth::user()->isWaliMurid())
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('pengumuman.destroy', $pengumuman) }}" onsubmit="return confirm('Hapus pengumuman ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold">
                                Hapus
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight leading-snug mb-4">
                {{ $pengumuman->judul }}
            </h1>

            <div class="prose prose-slate max-w-none text-slate-700 text-sm leading-relaxed whitespace-pre-line bg-slate-50/60 p-6 rounded-2xl border border-slate-100">
{{ $pengumuman->isi }}
            </div>

            <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center font-bold text-slate-700 text-xs">
                        {{ strtoupper(substr($pengumuman->user->name ?? 'A', 0, 1)) }}
                    </div>
                    <div>
                        <p class="font-bold text-slate-700">{{ $pengumuman->user->name ?? 'Administrator' }}</p>
                        <p class="text-[10px] text-slate-400">Humas & Tata Usaha TKIT Al-Kautsar</p>
                    </div>
                </div>

                <a href="{{ route('pengumuman.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition">
                    ← Kembali ke Daftar
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
