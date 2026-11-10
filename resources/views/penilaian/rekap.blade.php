<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Rekapitulasi Penilaian Perkembangan Siswa
                </h2>
                <p class="text-xs text-slate-500">Matriks capaian seluruh santri per kelas, semester, dan tahun ajaran</p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Rekap</span>
                </button>
                <a href="{{ route('penilaian.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                    <span>Input Nilai</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <!-- FILTER BAR -->
        <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
            <form method="GET" action="{{ route('penilaian.rekap') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Rombel Kelas</label>
                    <select name="kelas_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        @foreach($tahunAjarans as $ta)
                            <option value="{{ $ta->id }}" {{ $selectedTahunAjaranId == $ta->id ? 'selected' : '' }}>{{ $ta->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Semester</label>
                    <select name="semester" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        <option value="1" {{ $selectedSemester == '1' ? 'selected' : '' }}>Semester 1 (Ganjil)</option>
                        <option value="2" {{ $selectedSemester == '2' ? 'selected' : '' }}>Semester 2 (Genap)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Cari Nama Santri</label>
                    <input type="text" name="q" value="{{ $searchSiswa }}" placeholder="Ketik nama santri..."
                           class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                        Tampilkan Rekap
                    </button>
                </div>
            </form>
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

                <div class="overflow-x-auto custom-scroll">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-100/75 text-[10px] font-extrabold uppercase text-slate-600">
                                <th class="py-3 px-3 w-10 text-center">No</th>
                                <th class="py-3 px-4 min-w-[160px] sticky left-0 bg-slate-100/95 z-10 shadow-xs">Nama Santri</th>
                                @foreach($kegiatans as $kg)
                                    <th class="py-3 px-3 text-center min-w-[120px]" title="{{ $kg->nama_kegiatan }}">
                                        <div class="truncate max-w-[130px] font-bold text-slate-800">{{ $kg->nama_kegiatan }}</div>
                                        <div class="text-[9px] text-emerald-700 font-semibold truncate">{{ $kg->kategori?->nama_kategori }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($siswas as $idx => $s)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-3 px-3 text-center text-slate-400 font-bold">{{ $idx + 1 }}</td>
                                    <td class="py-3 px-4 font-bold text-slate-800 sticky left-0 bg-white/95 z-10 shadow-xs whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <img src="{{ $s->foto_url }}" alt="{{ $s->nama_lengkap }}" class="w-6 h-6 rounded-full object-cover">
                                            <span>{{ $s->nama_lengkap }}</span>
                                        </div>
                                    </td>
                                    @foreach($kegiatans as $kg)
                                        @php
                                            $val = $matrix[$s->id][$kg->id] ?? 'Belum Dinilai';
                                        @endphp
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            @if($val instanceof \App\Models\PenilaianSiswa)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $val->badge_class }}" title="Tgl: {{ $val->tanggal_penilaian->format('d/m/Y') }}{{ $val->catatan_guru ? ' - ' . $val->catatan_guru : '' }}">
                                                    {{ $val->skala_capaian }}
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-400 border border-gray-200">
                                                    Belum Dinilai
                                                </span>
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
            <div class="rounded-3xl bg-white border border-slate-200 p-12 text-center">
                <div class="text-4xl mb-3">📊</div>
                <h3 class="text-base font-bold text-slate-800 mb-1">Belum Ada Data Rekap</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Pastikan kelas terpilih memiliki santri terdaftar dan kegiatan aktif pada semester & tahun ajaran ini.
                </p>
            </div>
        @endif
    </div>
</x-app-layout>
