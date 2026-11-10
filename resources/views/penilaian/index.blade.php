<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Penilaian Perkembangan Santri
                </h2>
                <p class="text-xs text-slate-500">Observasi capaian anak: Belum Berkembang (BB), Mulai Berkembang (MB), Berkembang Sesuai Harapan (BSH), dan Berkembang Sangat Baik (BSB)</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('penilaian.riwayat') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Riwayat Penilaian</span>
                </a>
                <a href="{{ route('penilaian.rekap') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Rekap Nilai</span>
                </a>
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

        <!-- SELECTOR FILTER CARD -->
        <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
            <form method="GET" action="{{ route('penilaian.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Pilih Rombel Kelas</label>
                    <select name="kelas_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Pilih Kegiatan/Pelajaran</label>
                    <select name="kegiatan_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
                        <option value="">-- Pilih Kegiatan --</option>
                        @foreach($kegiatans as $kg)
                            <option value="{{ $kg->id }}" {{ $selectedKegiatanId == $kg->id ? 'selected' : '' }}>
                                {{ $kg->nama_kegiatan }} ({{ $kg->kelas?->nama_kelas }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tanggal Observasi</label>
                    <input type="date" name="tanggal" value="{{ $selectedTanggal }}" onchange="this.form.submit()"
                           class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                        Muat Lembar Observasi
                    </button>
                </div>
            </form>
        </div>

        @if($selectedKegiatan)
            <!-- INFO KEGIATAN AKTIF -->
            <div class="rounded-3xl bg-emerald-900 text-white p-5 sm:p-6 shadow-md relative overflow-hidden">
                <div class="relative z-10">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-800/80 text-emerald-200 border border-emerald-700">
                            {{ $selectedKegiatan->kategori?->nama_kategori ?? 'Capaian Pembelajaran' }}
                        </span>
                        <span class="text-xs text-emerald-300 font-medium">
                            Kelas: {{ $selectedKegiatan->kelas?->nama_kelas }} | Semester {{ $selectedKegiatan->semester }}
                        </span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-extrabold mb-1">
                        {{ $selectedKegiatan->nama_kegiatan }}
                    </h3>
                    @if($selectedKegiatan->indikator_penilaian)
                        <p class="text-xs text-emerald-200 mt-2">
                            <strong class="text-white">Indikator Penilaian:</strong> {{ $selectedKegiatan->indikator_penilaian }}
                        </p>
                    @endif
                </div>
            </div>

            <!-- FORM PENILAIAN SISWA -->
            <div class="rounded-3xl bg-white border border-slate-200 p-5 sm:p-6 shadow-xs">
                <form method="POST" action="{{ route('penilaian.store') }}">
                    @csrf
                    <input type="hidden" name="kegiatan_id" value="{{ $selectedKegiatan->id }}">
                    <input type="hidden" name="tanggal_penilaian" value="{{ $selectedTanggal }}">

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
                        <div>
                            <h4 class="text-sm font-bold text-slate-800">Daftar Santri Kelas {{ $selectedKegiatan->kelas?->nama_kelas }}</h4>
                            <p class="text-xs text-slate-500">Pilih salah satu skala capaian per santri dan tulis catatan observasi guru</p>
                        </div>

                        <!-- Legend Rubrik -->
                        <div class="flex items-center gap-2 text-[11px] font-bold">
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800">BB = Belum Berkembang</span>
                            <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800">MB = Mulai Berkembang</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">BSH = Sesuai Harapan</span>
                            <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800">BSB = Sangat Baik</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scroll">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/75 text-[10px] font-extrabold uppercase text-slate-500">
                                    <th class="py-3 px-3">No</th>
                                    <th class="py-3 px-3">Santri</th>
                                    <th class="py-3 px-2 text-center text-amber-700 bg-amber-50/50">BB</th>
                                    <th class="py-3 px-2 text-center text-sky-700 bg-sky-50/50">MB</th>
                                    <th class="py-3 px-2 text-center text-emerald-700 bg-emerald-50/50">BSH</th>
                                    <th class="py-3 px-2 text-center text-purple-700 bg-purple-50/50">BSB</th>
                                    <th class="py-3 px-4 min-w-[200px]">Catatan Observasi Guru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($siswas as $idx => $s)
                                    @php
                                        $existing = $existingPenilaians->get($s->id);
                                        $currSkala = $existing?->skala_capaian;
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 transition">
                                        <td class="py-3 px-3 text-slate-400 font-bold">{{ $idx + 1 }}</td>
                                        <td class="py-3 px-3">
                                            <div class="flex items-center gap-2.5">
                                                <img src="{{ $s->foto_url }}" alt="{{ $s->nama_lengkap }}" class="w-8 h-8 rounded-full object-cover">
                                                <div>
                                                    <div class="font-bold text-slate-800">{{ $s->nama_lengkap }}</div>
                                                    <div class="text-[10px] text-slate-400">NIS: {{ $s->nis ?? '-' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- BB -->
                                        <td class="py-3 px-2 text-center bg-amber-50/20">
                                            <input type="radio" name="penilaian[{{ $s->id }}][skala]" value="BB"
                                                   {{ $currSkala === 'BB' ? 'checked' : '' }}
                                                   class="w-4 h-4 text-amber-600 focus:ring-amber-500">
                                        </td>
                                        <!-- MB -->
                                        <td class="py-3 px-2 text-center bg-sky-50/20">
                                            <input type="radio" name="penilaian[{{ $s->id }}][skala]" value="MB"
                                                   {{ $currSkala === 'MB' ? 'checked' : '' }}
                                                   class="w-4 h-4 text-sky-600 focus:ring-sky-500">
                                        </td>
                                        <!-- BSH -->
                                        <td class="py-3 px-2 text-center bg-emerald-50/20">
                                            <input type="radio" name="penilaian[{{ $s->id }}][skala]" value="BSH"
                                                   {{ $currSkala === 'BSH' ? 'checked' : '' }}
                                                   class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                                        </td>
                                        <!-- BSB -->
                                        <td class="py-3 px-2 text-center bg-purple-50/20">
                                            <input type="radio" name="penilaian[{{ $s->id }}][skala]" value="BSB"
                                                   {{ $currSkala === 'BSB' ? 'checked' : '' }}
                                                   class="w-4 h-4 text-purple-600 focus:ring-purple-500">
                                        </td>
                                        <!-- Catatan Guru -->
                                        <td class="py-3 px-4">
                                            <input type="text" name="penilaian[{{ $s->id }}][catatan]"
                                                   value="{{ $existing?->catatan_guru }}"
                                                   placeholder="Catatan observasi nyata..."
                                                   class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:border-emerald-500 outline-none">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-slate-400">
                                            Tidak ada santri yang terdaftar pada kelas ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($siswas->isNotEmpty())
                        <div class="pt-5 mt-4 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-xs text-slate-400">
                                Tanggal: {{ \Carbon\Carbon::parse($selectedTanggal)->translatedFormat('l, d F Y') }}
                            </span>
                            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">
                                Simpan Penilaian Siswa
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        @else
            <div class="rounded-3xl bg-white border border-slate-200 p-12 text-center">
                <div class="text-4xl mb-3">📝</div>
                <h3 class="text-base font-bold text-slate-800 mb-1">Silakan Pilih Kelas dan Kegiatan</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Gunakan filter di atas untuk memilih rombel kelas dan kegiatan pembelajaran yang ingin dinilai. Lembar observasi akan otomatis tampil.
                </p>
            </div>
        @endif
    </div>
</x-app-layout>
