<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-3">
        <nav class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('perkembangan.index') }}" class="hover:text-emerald-700 font-semibold transition">Perkembangan Siswa</a>
            <span>/</span>
            <span class="font-bold text-slate-800 truncate">Detail Observasi</span>
        </nav>
        <a href="{{ route('perkembangan.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
            <span>←</span>
            <span>Kembali</span>
        </a>
    </div>

    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-slate-100">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-extrabold text-base flex-shrink-0">
                    {{ mb_strtoupper(mb_substr($perkembangan->siswa?->nama_lengkap ?? 'S', 0, 1)) }}
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-800">
                        {{ $perkembangan->siswa?->nama_lengkap ?? 'Santri' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $perkembangan->siswa?->kelasModel?->nama_kelas ?? ($perkembangan->siswa?->kelas ?? 'Rombel -') }}
                        • NIS: {{ $perkembangan->siswa?->nis ?? '-' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-teal-50 text-teal-800 border border-teal-200">
                    {{ $perkembangan->aspek_perkembangan }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                    {{ $perkembangan->tanggal?->translatedFormat('l, d F Y') ?? '-' }}
                </span>
            </div>
        </div>

        <div class="space-y-4 text-sm text-slate-700">
            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-2">
                    Catatan Observasi Guru
                </h2>
                <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-100 leading-relaxed whitespace-pre-line font-medium text-slate-800">
                    {{ $perkembangan->catatan }}
                </div>
            </div>

            @if($perkembangan->rekomendasi)
                <div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-amber-800 mb-2">
                        Rekomendasi Tindak Lanjut Orang Tua di Rumah
                    </h2>
                    <div class="p-4 sm:p-5 rounded-2xl bg-amber-50/80 border border-amber-200/80 leading-relaxed whitespace-pre-line text-amber-950">
                        {{ $perkembangan->rekomendasi }}
                    </div>
                </div>
            @endif
        </div>

        <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-500">
            <div>
                <span>Pendidik Pengamat:</span>
                <strong class="text-slate-700">{{ $perkembangan->guru?->nama_lengkap ?? 'Dewan Guru TKIT Al-Kautsar' }}</strong>
                <span class="mx-1.5">•</span>
                <span>Status:</span>
                <strong class="text-emerald-700">
                    {{ ($perkembangan->status_bagikan ?? 'sudah_dibagikan') === 'sudah_dibagikan' ? 'Dibagikan ke Wali Murid' : 'Draf Internal' }}
                </strong>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('perkembangan.edit', $perkembangan) }}"
                   class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition">
                    ✏️ Edit Catatan
                </a>
                <button type="button"
                        wire:click="delete"
                        wire:confirm="Apakah Anda yakin ingin menghapus catatan observasi ini?"
                        wire:loading.attr="disabled"
                        class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold transition cursor-pointer disabled:opacity-50">
                    🗑️ Hapus
                </button>
            </div>
        </div>
    </div>
</div>
