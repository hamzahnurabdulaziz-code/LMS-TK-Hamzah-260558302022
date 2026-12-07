<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Rincian Pelajaran & Kegiatan TK
            </h2>
            <p class="text-xs text-slate-500">{{ $kegiatan->nama_kegiatan }}</p>
        </div>

        <div class="flex items-center gap-2">
            @can('update', $kegiatan)
                <a href="{{ route('kegiatan.edit', $kegiatan) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Edit Kegiatan
                </a>
            @endcan
            <a href="{{ route('penilaian.index', ['kegiatan_id' => $kegiatan->id, 'kelas_id' => $kegiatan->kelas_id]) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                Lembar Penilaian
            </a>
        </div>
    </div>

    <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
        <div class="flex items-start justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200">
                    {{ $kegiatan->kategori?->nama_kategori ?? 'Kegiatan' }}
                </span>
                <h3 class="text-xl font-extrabold text-slate-800 mt-2">{{ $kegiatan->nama_kegiatan }}</h3>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $kegiatan->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                {{ ucfirst($kegiatan->status) }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs text-slate-600 mb-6 p-4 rounded-2xl bg-slate-50 border border-slate-100">
            <div>
                <span class="text-slate-400 block font-bold uppercase text-[10px]">Rombel Kelas:</span>
                <span class="font-bold text-slate-800">{{ $kegiatan->kelas?->nama_kelas ?? '-' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-bold uppercase text-[10px]">Tahun Ajaran & Semester:</span>
                <span class="font-bold text-slate-800">{{ $kegiatan->tahunAjaran?->nama ?? '-' }} (Sem {{ $kegiatan->semester }})</span>
            </div>
            <div>
                <span class="text-slate-400 block font-bold uppercase text-[10px]">Dibuat Oleh:</span>
                <span class="font-bold text-emerald-700">{{ $kegiatan->guru?->nama_lengkap ?? ($kegiatan->createdBy?->name ? $kegiatan->createdBy->name . ' (Administrator)' : 'Administrator') }}</span>
            </div>
        </div>

        @if($kegiatan->deskripsi)
            <div class="mb-5">
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Kegiatan</h4>
                <p class="text-xs text-slate-600 leading-relaxed">{{ $kegiatan->deskripsi }}</p>
            </div>
        @endif

        @if($kegiatan->indikator_penilaian)
            <div class="mb-6">
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Indikator Penilaian</h4>
                <p class="text-xs text-slate-600 leading-relaxed">{{ $kegiatan->indikator_penilaian }}</p>
            </div>
        @endif

        <div class="pt-5 border-t border-slate-100 flex items-center justify-between">
            <a href="{{ route('kegiatan.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                &larr; Kembali ke Daftar Kegiatan
            </a>
            <span class="text-xs text-slate-400">Total {{ $kegiatan->penilaians_count ?? $kegiatan->penilaians()->count() }} penilaian tercatat</span>
        </div>
    </div>
</div>
