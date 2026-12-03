<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('success') }}</span>
            <span class="text-lg">✓</span>
        </div>
    @endif

    <!-- FILTER CARD -->
    <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Rombel Kelas</label>
                <select wire:model.live="selectedKelasId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasList as $k)
                        <option wire:key="riwayat-kelas-{{ $k->id }}" value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Santri</label>
                <select wire:model.live="selectedSiswaId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Santri</option>
                    @foreach($siswas as $s)
                        <option wire:key="riwayat-siswa-{{ $s->id }}" value="{{ $s->id }}">{{ $s->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Kegiatan</label>
                <select wire:model.live="selectedKegiatanId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Kegiatan</option>
                    @foreach($kegiatans as $kg)
                        <option wire:key="riwayat-kegiatan-{{ $kg->id }}" value="{{ $kg->id }}">{{ $kg->nama_kegiatan }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tanggal</label>
                <input type="date" wire:model.live="selectedTanggal" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
            </div>
        </div>
    </div>

    <!-- TABEL LOG RIWAYAT PENILAIAN -->
    <div class="rounded-3xl bg-white border border-slate-200 overflow-hidden shadow-xs">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">
                Log Catatan Penilaian ({{ $penilaians->total() }} Data Tercatat)
            </h3>
        </div>

        <div class="overflow-x-auto custom-scroll">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-extrabold uppercase text-[10px] tracking-wider">
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Santri</th>
                        <th class="p-3">Kegiatan / Materi</th>
                        <th class="p-3 text-center">Capaian</th>
                        <th class="p-3">Catatan Guru</th>
                        <th class="p-3">Guru Penilai</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($penilaians as $p)
                        <tr wire:key="riwayat-penilaian-{{ $p->id }}" class="hover:bg-slate-50/70 transition">
                            <td class="p-3 text-slate-500 whitespace-nowrap">
                                {{ $p->tanggal_penilaian->translatedFormat('d M Y') }}
                            </td>
                            <td class="p-3 font-bold text-slate-800">
                                {{ $p->siswa?->nama_lengkap ?? 'Santri Dihapus' }}
                                <span class="block text-[10px] font-normal text-slate-400">
                                    {{ $p->siswa?->kelasModel?->nama_kelas }}
                                </span>
                            </td>
                            <td class="p-3 text-slate-700">
                                <span class="font-bold block">{{ $p->kegiatan?->nama_kegiatan ?? '-' }}</span>
                                <span class="text-[10px] text-slate-400">{{ $p->kegiatan?->kategori?->nama_kategori }}</span>
                            </td>
                            <td class="p-3 text-center">
                                <x-badges.status :status="$p->skala_capaian" />
                            </td>
                            <td class="p-3 text-slate-600 max-w-xs truncate">
                                {{ $p->catatan_guru ?? '-' }}
                            </td>
                            <td class="p-3 text-slate-500 text-[11px]">
                                {{ $p->guru?->nama_lengkap ?? 'Dewan Guru' }}
                            </td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('penilaian.edit', $p) }}"
                                       aria-label="Koreksi penilaian {{ $p->siswa?->nama_lengkap ?? 'santri' }}"
                                       class="p-1 rounded text-slate-400 hover:text-amber-600 transition" title="Koreksi">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <button type="button"
                                            wire:click="delete({{ $p->id }})"
                                            wire:confirm="Yakin ingin menghapus catatan observasi penilaian ini?"
                                            wire:loading.attr="disabled"
                                            aria-label="Hapus penilaian {{ $p->siswa?->nama_lengkap ?? 'santri' }}"
                                            class="p-1 rounded text-slate-400 hover:text-rose-600 transition cursor-pointer disabled:opacity-50" title="Hapus">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-400">
                                Belum ada riwayat penilaian observasi untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($penilaians->hasPages())
            <div class="p-4 border-t border-slate-100 bg-white">
                {{ $penilaians->links() }}
            </div>
        @endif
    </div>
</div>
