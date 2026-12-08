<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Akademik & Rekapitulasi
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Rekapitulasi Nilai & Capaian Santri
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Distribusi predikat capaian belajar (BB, MB, BSH, BSB) per rombongan belajar dan semester</p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('penilaian.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Input Penilaian Harian
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Rombel Kelas</label>
                <select wire:model.live="selectedKelasId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    @foreach($kelasList as $k)
                        <option wire:key="rekap-kelas-{{ $k->id }}" value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tahun Ajaran</label>
                <select wire:model.live="selectedTahunAjaranId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    @foreach($tahunAjarans as $ta)
                        <option wire:key="rekap-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Semester</label>
                <select wire:model.live="selectedSemester" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="1">Semester 1 (Ganjil)</option>
                    <option value="2">Semester 2 (Genap)</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Kategori Capaian</label>
                <select wire:model.live="selectedKategoriId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kat)
                        <option wire:key="rekap-kat-{{ $kat->id }}" value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Cari Nama Santri</label>
                <input type="text" wire:model.live.debounce.300ms="searchSiswa" placeholder="Ketik nama santri..."
                       class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
            </div>
        </div>
    </div>

    <!-- MATRIX TABLE -->
    @if($kegiatans->isNotEmpty() && $siswas->isNotEmpty())
        <div class="rounded-3xl bg-white border border-slate-200 overflow-hidden shadow-xs">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/50">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">
                        Matriks Perkembangan Santri ({{ $siswas->count() }} Santri, {{ $kegiatans->count() }} Kegiatan)
                    </h3>
                    <p class="text-xs text-slate-500">Nilai diambil dari observasi terbaru pada semester dan tahun ajaran aktif</p>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800">BB: Belum Berkembang</span>
                    <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800">MB: Mulai Berkembang</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">BSH: Sesuai Harapan</span>
                    <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800">BSB: Sangat Baik</span>
                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-500 border border-gray-200">Belum Dinilai</span>
                </div>
            </div>

            <div class="px-4 py-1.5 bg-amber-50/70 border-b border-amber-100 text-[11px] font-medium text-amber-800 sm:hidden flex items-center justify-between">
                <span>Geser tabel ke samping untuk melihat seluruh kolom kegiatan</span>
                <span aria-hidden="true">↔</span>
            </div>

            <div class="overflow-x-auto custom-scroll" tabindex="0" role="region" aria-label="Matriks Rekapitulasi Nilai Santri">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100/75 text-[10px] font-extrabold uppercase text-slate-600">
                            <th scope="col" class="py-3 px-3 w-10 text-center">No</th>
                            <th scope="col" class="py-3 px-4 min-w-[140px] sm:min-w-[180px] sm:sticky sm:left-0 bg-slate-100/95 sm:z-10 sm:shadow-xs">Nama Santri</th>
                            @foreach($kegiatans as $kg)
                                <th scope="col" wire:key="rekap-th-kegiatan-{{ $kg->id }}" class="py-3 px-3 text-center min-w-[120px]" title="{{ $kg->nama_kegiatan }}">
                                    <div class="truncate max-w-[130px] font-bold text-slate-800">{{ $kg->nama_kegiatan }}</div>
                                    <div class="text-[9px] text-emerald-700 font-semibold truncate">{{ $kg->kategori?->nama_kategori }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($siswas as $idx => $s)
                            <tr wire:key="rekap-siswa-{{ $s->id }}" class="hover:bg-slate-50/70 transition">
                                <td class="py-2.5 px-3 text-center text-slate-400 font-mono text-[11px]">{{ $idx + 1 }}</td>
                                <th scope="row" class="py-2.5 px-4 text-left font-bold text-slate-800 sm:sticky sm:left-0 bg-white/95 sm:z-10 sm:shadow-xs whitespace-nowrap">
                                    {{ $s->nama_lengkap }}
                                    <span class="block text-[10px] font-normal text-slate-400">NIS: {{ $s->nis }}</span>
                                </th>
                                @foreach($kegiatans as $kg)
                                    @php
                                        $val = $matrix[$s->id][$kg->id] ?? 'Belum Dinilai';
                                    @endphp
                                    <td wire:key="rekap-cell-{{ $s->id }}-{{ $kg->id }}" class="py-2.5 px-3 text-center align-middle">
                                        @if($val === 'Belum Dinilai')
                                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-50 text-gray-400 border border-gray-200/60" aria-label="Belum dinilai">
                                                -
                                            </span>
                                        @else
                                            @php
                                                $skala = $val->skala_capaian;
                                                $badgeStyle = match ($skala) {
                                                    'BB' => 'bg-amber-100 text-amber-800',
                                                    'MB' => 'bg-sky-100 text-sky-800',
                                                    'BSH' => 'bg-emerald-100 text-emerald-800',
                                                    'BSB' => 'bg-purple-100 text-purple-800',
                                                    default => 'bg-slate-100 text-slate-700',
                                                };
                                            @endphp
                                            <div x-data="{ openNote: false }" class="relative inline-block">
                                                <button type="button"
                                                        @if($val->catatan_guru)
                                                            @click="openNote = !openNote"
                                                            @click.outside="openNote = false"
                                                            aria-label="{{ $skala }} - Lihat catatan guru"
                                                        @endif
                                                        title="{{ $val->catatan_guru }}"
                                                        class="inline-block px-2 py-0.5 rounded text-[10px] font-extrabold {{ $badgeStyle }} {{ $val->catatan_guru ? 'cursor-pointer underline decoration-dotted underline-offset-2' : '' }}">
                                                    {{ $skala }}
                                                </button>
                                                @if($val->catatan_guru)
                                                    <div x-show="openNote"
                                                         x-cloak
                                                         class="absolute z-20 bottom-full left-1/2 -translate-x-1/2 mb-1.5 w-48 p-2 rounded-xl bg-slate-900 text-white text-[10px] text-left shadow-lg pointer-events-none">
                                                        {{ $val->catatan_guru }}
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="p-12 text-center rounded-3xl bg-white border border-slate-200 text-slate-400 text-xs">
            Tidak ada kegiatan atau santri pada filter yang dipilih.
        </div>
    @endif
</div>
