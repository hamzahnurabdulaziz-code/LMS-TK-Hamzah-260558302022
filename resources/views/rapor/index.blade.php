<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Rapor Perkembangan Santri
                </h2>
                <p class="text-xs text-slate-500">Integrasi capaian penilaian observasi mingguan dan rekap presensi (Hadir, Sakit, Izin, Alpha)</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <span class="text-lg">✓</span>
            </div>
        @endif

        <!-- FILTER BAR -->
        <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
            <form method="GET" action="{{ route('rapor.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Rombel Kelas</label>
                    <select name="kelas_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
                        @foreach($tahunAjarans as $ta)
                            <option value="{{ $ta->id }}" {{ $selectedTahunAjaranId == $ta->id ? 'selected' : '' }}>{{ $ta->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Semester</label>
                    <select name="semester" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
                        <option value="1" {{ $selectedSemester == '1' ? 'selected' : '' }}>Semester 1 (Ganjil)</option>
                        <option value="2" {{ $selectedSemester == '2' ? 'selected' : '' }}>Semester 2 (Genap)</option>
                    </select>
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                        Tampilkan Rapor
                    </button>
                </div>
            </form>
        </div>

        <!-- LIST RAPOR SANTRI -->
        <div class="rounded-3xl bg-white border border-slate-200 overflow-hidden shadow-xs">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">
                        Daftar Rapor Santri Kelas ({{ $siswas->count() }} Santri)
                    </h3>
                    <p class="text-xs text-slate-500">Tahun Ajaran {{ $tahunAjarans->firstWhere('id', $selectedTahunAjaranId)?->nama }} - Semester {{ $selectedSemester }}</p>
                </div>
            </div>

            <div class="overflow-x-auto custom-scroll">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/75 text-[10px] font-extrabold uppercase text-slate-500">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-3 text-center">Presensi (H / S / I / A)</th>
                            <th class="py-3 px-3 text-center">Status Rapor</th>
                            <th class="py-3 px-4 text-center">Tgl Terbit</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($siswas as $idx => $s)
                            @php
                                $rapor = $rapors->get($s->id);
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3 px-4 text-center text-slate-400 font-bold">{{ $idx + 1 }}</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <img src="{{ $s->foto_url }}" alt="{{ $s->nama_lengkap }}" class="w-8 h-8 rounded-full object-cover">
                                        <div>
                                            <div class="font-bold text-slate-800">{{ $s->nama_lengkap }}</div>
                                            <div class="text-[10px] text-slate-400">NIS: {{ $s->nis ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if($rapor)
                                        <span class="inline-flex items-center gap-1.5 font-bold">
                                            <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">{{ $rapor->total_hadir }} H</span>
                                            <span class="text-blue-700 bg-blue-50 px-2 py-0.5 rounded">{{ $rapor->total_sakit }} S</span>
                                            <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded">{{ $rapor->total_izin }} I</span>
                                            <span class="text-rose-700 bg-rose-50 px-2 py-0.5 rounded">{{ $rapor->total_alpa }} A</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">Belum disusun</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if($rapor)
                                        @if($rapor->status === 'sudah_dibagikan')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                Sudah Dibagikan (v{{ $rapor->versi }})
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                Draft Guru
                                            </span>
                                        @endif
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">
                                            Belum Digenerate
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap text-slate-500">
                                    {{ $rapor?->tanggal_terbit ? $rapor->tanggal_terbit->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    @if($rapor)
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('rapor.show', $rapor) }}" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition">
                                                Buka Rapor
                                            </a>
                                            @can('update', $rapor)
                                                <a href="{{ route('rapor.edit', $rapor) }}" class="p-1.5 rounded-lg bg-slate-100 hover:bg-emerald-100 hover:text-emerald-700 text-slate-700 transition" title="Edit Rapor">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </a>
                                            @endcan
                                            <a href="{{ route('rapor.print', $rapor) }}" target="_blank" rel="noopener noreferrer" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="Cetak Rapor">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            </a>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('rapor.generate') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="siswa_id" value="{{ $s->id }}">
                                            <input type="hidden" name="kelas_id" value="{{ $selectedKelasId }}">
                                            <input type="hidden" name="tahun_ajaran_id" value="{{ $selectedTahunAjaranId }}">
                                            <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                                                Susun Rapor
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    Tidak ada data santri pada kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
