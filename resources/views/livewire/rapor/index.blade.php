<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Evaluasi & Rapor
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Rapor Capaian Pembelajaran Santri
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Pembuatan laporan capaian belajar semester, rekapitulasi kehadiran santri, koreksi presensi, dan penerbitan rapor</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if(!empty($kelasId) && !empty($tahunAjaranId))
                <button type="button"
                        wire:click="generateBatchKelas"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 shadow-xs transition cursor-pointer">
                    <span>⚡</span>
                    <span>Generate Draft Satu Kelas</span>
                </button>
                <button type="button"
                        wire:click="publishBatchKelas"
                        wire:confirm="Yakin ingin mempublikasikan seluruh draf rapor yang nilainya sudah lengkap pada kelas ini? Rapor terpublikasi akan langsung terlihat di Portal Wali Santri."
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-50 text-amber-800 font-bold text-xs hover:bg-amber-100 border border-amber-200 shadow-2xs transition cursor-pointer">
                    <span>📢</span>
                    <span>Publikasi Massal Kelas</span>
                </button>
            @endif
            <a href="{{ route('penilaian.rekap') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-slate-700 font-bold text-xs hover:bg-slate-50 border border-slate-200 shadow-2xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Lihat Rekap Nilai
            </a>
        </div>
    </div>

    @if(session()->has('success'))
        <div role="status" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
            {{ session('error') }}
        </div>
    @endif

    <!-- FILTER BAR -->
    <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="rapor-kelas-id" class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Rombel Kelas</label>
                <select id="rapor-kelas-id" wire:model.live="kelasId" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500 bg-white">
                    @foreach($kelasList as $k)
                        <option wire:key="rapor-filter-kelas-{{ $k->id }}" value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="rapor-ta-id" class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tahun Ajaran</label>
                <select id="rapor-ta-id" wire:model.live="tahunAjaranId" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500 bg-white">
                    @foreach($tahunAjarans as $ta)
                        <option wire:key="rapor-filter-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="rapor-semester" class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Semester</label>
                <select id="rapor-semester" wire:model.live="semester" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500 bg-white">
                    <option value="1">Semester 1 (Ganjil)</option>
                    <option value="2">Semester 2 (Genap)</option>
                </select>
            </div>

            <div>
                <label for="rapor-cari-santri" class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Cari Santri</label>
                <input id="rapor-cari-santri"
                       type="search"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Ketik nama santri..."
                       class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
            </div>
        </div>
    </div>

    <!-- LIST RAPOR SANTRI -->
    <div class="rounded-3xl bg-white border border-slate-200 overflow-hidden shadow-xs">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800">
                    Daftar Rapor Santri Kelas ({{ $siswas->count() }} Santri)
                </h3>
                <p class="text-xs text-slate-500">Semester {{ $semester }}</p>
            </div>
        </div>

        <div class="overflow-x-auto custom-scroll">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-extrabold uppercase text-[10px] tracking-wider">
                        <th class="p-3.5">Santri</th>
                        <th class="p-3.5">Status Rapor</th>
                        <th class="p-3.5 text-center">Presensi (H / S / I / A)</th>
                        <th class="p-3.5 text-center">Catatan Guru</th>
                        <th class="p-3.5 text-right">Aksi & Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($siswas as $s)
                        @php
                            $rapor = $rapors->get($s->id);
                        @endphp
                        <tr wire:key="rapor-siswa-{{ $s->id }}" class="hover:bg-slate-50/70 transition">
                            <td class="p-3.5 font-bold text-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                        {{ mb_substr($s->nama_lengkap, 0, 2) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $s->nama_lengkap }}</p>
                                        <p class="text-[10px] text-slate-400 font-normal">NIS: {{ $s->nis ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="p-3.5">
                                @if($rapor)
                                    <x-badges.status :status="$rapor->status" />
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                        Belum Dibuat
                                    </span>
                                @endif
                            </td>

                            <td class="p-3.5 text-center font-mono text-[11px]">
                                @if($rapor)
                                    <span class="text-emerald-700 font-bold">{{ $rapor->total_hadir }}H</span> /
                                    <span class="text-amber-600 font-bold">{{ $rapor->total_sakit }}S</span> /
                                    <span class="text-blue-600 font-bold">{{ $rapor->total_izin }}I</span> /
                                    <span class="text-rose-600 font-bold">{{ $rapor->total_alpa }}A</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="p-3.5 text-center">
                                @if($rapor && (!empty($rapor->catatan_wali_kelas) || !empty($rapor->narasi_capaian)))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        ✓ Ada
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">-</span>
                                @endif
                            </td>

                            <td class="p-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    @if($rapor)
                                        <a href="{{ route('rapor.show', $rapor) }}"
                                           class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                            Lihat
                                        </a>

                                        @can('update', $rapor)
                                            <a href="{{ route('rapor.edit', $rapor) }}"
                                               class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-[11px] border border-amber-200 transition">
                                                Edit
                                            </a>
                                        @endcan

                                        <a href="{{ route('rapor.print', $rapor) }}" target="_blank" rel="noopener noreferrer"
                                           class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] border border-emerald-200 transition">
                                            Cetak
                                        </a>
                                    @else
                                        <form method="POST" action="{{ route('rapor.generate') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="siswa_id" value="{{ $s->id }}">
                                            <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                                            <input type="hidden" name="tahun_ajaran_id" value="{{ $tahunAjaranId }}">
                                            <input type="hidden" name="semester" value="{{ $semester }}">
                                            <button type="submit"
                                                    class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition shadow-xs">
                                                + Buat Rapor
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center">
                                <x-empty-states.empty
                                    icon="📜"
                                    title="Tidak Ada Santri"
                                    description="Tidak ada santri yang terdaftar dalam rombel kelas yang dipilih."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
