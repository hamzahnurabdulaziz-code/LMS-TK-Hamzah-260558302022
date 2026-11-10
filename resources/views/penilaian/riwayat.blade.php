<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Riwayat Observasi Penilaian Santri
                </h2>
                <p class="text-xs text-slate-500">Log observasi perkembangan yang tersimpan permanen di database TKIT Al-Kautsar</p>
            </div>

            <a href="{{ route('penilaian.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>+ Entri Penilaian Baru</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <span class="text-lg">✓</span>
            </div>
        @endif

        <!-- FILTER CARD -->
        <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
            <form method="GET" action="{{ route('penilaian.riwayat') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Rombel Kelas</label>
                    <select name="kelas_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Santri</label>
                    <select name="siswa_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        <option value="">Semua Santri</option>
                        @foreach($siswas as $s)
                            <option value="{{ $s->id }}" {{ $selectedSiswaId == $s->id ? 'selected' : '' }}>{{ $s->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Kegiatan</label>
                    <select name="kegiatan_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        <option value="">Semua Kegiatan</option>
                        @foreach($kegiatans as $kg)
                            <option value="{{ $kg->id }}" {{ $selectedKegiatanId == $kg->id ? 'selected' : '' }}>{{ $kg->nama_kegiatan }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ $selectedTanggal }}" onchange="this.form.submit()"
                           class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                </div>

                <div class="flex items-end">
                    <a href="{{ route('penilaian.riwayat') }}" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold text-center transition">
                        Reset Filter
                    </a>
                </div>
            </form>
        </div>

        <!-- TABLE RIWAYAT -->
        <div class="rounded-3xl bg-white border border-slate-200 overflow-hidden shadow-xs">
            <div class="overflow-x-auto custom-scroll">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/75 text-[10px] font-extrabold uppercase text-slate-500">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4">Kegiatan & Kategori</th>
                            <th class="py-3 px-3 text-center">Capaian</th>
                            <th class="py-3 px-4">Catatan Observasi</th>
                            <th class="py-3 px-4">Guru Penilai</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($penilaians as $p)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3 px-4 whitespace-nowrap text-slate-600 font-medium">
                                    {{ $p->tanggal_penilaian->translatedFormat('d M Y') }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800">{{ $p->siswa?->nama_lengkap ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-400">Kelas: {{ $p->siswa?->kelasModel?->nama_kelas ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800">{{ $p->kegiatan?->nama_kegiatan ?? '-' }}</div>
                                    <div class="text-[10px] text-emerald-600 font-semibold">{{ $p->kegiatan?->kategori?->nama_kategori ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $p->badge_class }}">
                                        {{ $p->skala_capaian }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-600 max-w-xs">
                                    {{ $p->catatan_guru ?: '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-700 font-medium">
                                    {{ $p->guru?->nama_lengkap ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @can('update', $p)
                                            <a href="{{ route('penilaian.edit', $p) }}" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="Koreksi">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>
                                            <form method="POST" action="{{ route('penilaian.destroy', $p) }}" onsubmit="return confirm('Hapus penilaian ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition" title="Hapus">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    Belum ada data riwayat penilaian yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($penilaians->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $penilaians->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
