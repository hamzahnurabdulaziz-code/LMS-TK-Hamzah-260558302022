<div class="space-y-6">
    <!-- PAGE TITLE / HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-2 border-b border-slate-200">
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

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('success') }}</span>
            <span class="text-lg">✓</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('error') }}</span>
            <span class="text-lg">⚠️</span>
        </div>
    @endif

    <!-- SELECTOR FILTER CARD -->
    <div class="rounded-3xl bg-white border border-slate-200 p-5 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Pilih Rombel Kelas</label>
                <select wire:model.live="selectedKelasId" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500 bg-white">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($kelasList as $k)
                        <option wire:key="penilaian-kelas-{{ $k->id }}" value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Pilih Kegiatan/Pelajaran</label>
                <select wire:model.live="selectedKegiatanId" class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500 bg-white">
                    <option value="">-- Pilih Kegiatan --</option>
                    @foreach($kegiatans as $kg)
                        <option wire:key="penilaian-kegiatan-{{ $kg->id }}" value="{{ $kg->id }}">{{ $kg->nama_kegiatan }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tanggal Observasi</label>
                <input type="date" wire:model.live="selectedTanggal"
                       class="w-full text-xs rounded-xl border-slate-200 py-2.5 focus:border-emerald-500">
            </div>
        </div>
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
            <form wire:submit.prevent="save" method="POST" action="{{ route('penilaian.store') }}">
                @csrf
                <input type="hidden" name="kegiatan_id" value="{{ $selectedKegiatan->id }}">
                <input type="hidden" name="tanggal_penilaian" value="{{ $selectedTanggal }}">
                <input type="hidden" name="status" value="{{ $status }}">

                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800">Daftar Santri ({{ $siswas->count() }} Siswa)</h4>
                        <p class="text-[11px] text-slate-400">Pilih capaian: BB, MB, BSH, atau BSB</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-600">Status:</span>
                        <select wire:model="status" name="status" class="text-xs rounded-xl border-slate-200 py-1.5 focus:border-emerald-500 bg-white">
                            <option value="final">Final</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto custom-scroll mb-6">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-extrabold uppercase text-[10px] tracking-wider">
                                <th class="p-3">Santri</th>
                                <th class="p-3 text-center">Skala Capaian</th>
                                <th class="p-3">Catatan Observasi Guru</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($siswas as $s)
                                <tr wire:key="penilaian-siswa-{{ $s->id }}" class="hover:bg-slate-50/70 transition">
                                    <td class="p-3 font-bold text-slate-800 align-top">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                                {{ substr($s->nama_lengkap, 0, 2) }}
                                            </div>
                                            <div>
                                                <p>{{ $s->nama_lengkap }}</p>
                                                <p class="text-[10px] text-slate-400 font-normal">NIS: {{ $s->nis }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-3 align-top">
                                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                            @foreach(['BB' => 'Belum Berkembang', 'MB' => 'Mulai Berkembang', 'BSH' => 'Berkembang Sesuai Harapan', 'BSB' => 'Berkembang Sangat Baik'] as $code => $desc)
                                                <label wire:key="penilaian-skala-{{ $s->id }}-{{ $code }}" class="cursor-pointer">
                                                    <input type="radio"
                                                           wire:model="penilaianData.{{ $s->id }}.skala"
                                                           name="penilaian[{{ $s->id }}][skala]"
                                                           value="{{ $code }}"
                                                           class="sr-only peer">
                                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold border transition inline-block
                                                        peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600
                                                        border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100"
                                                          title="{{ $desc }}">
                                                        {{ $code }}
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="p-3 align-top">
                                        <textarea wire:model="penilaianData.{{ $s->id }}.catatan"
                                                  name="penilaian[{{ $s->id }}][catatan]"
                                                  rows="1"
                                                  placeholder="Catatan perkembangan khusus santri..."
                                                  class="w-full text-xs rounded-xl border-slate-200 py-1.5 focus:border-emerald-500"></textarea>
                                        @error("penilaianData.{$s->id}.skala") <span class="text-[11px] text-rose-500 font-semibold block mt-0.5">{{ $message }}</span> @enderror
                                        @error("penilaianData.{$s->id}.catatan") <span class="text-[11px] text-rose-500 font-semibold block mt-0.5">{{ $message }}</span> @enderror
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="p-8 text-center text-slate-400">
                                        Tidak ada santri di rombel kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-60">
                        <span wire:loading.remove wire:target="save">Simpan Penilaian</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="p-12 text-center rounded-3xl bg-white border border-slate-200 text-slate-400 text-xs">
            Silakan pilih rombel kelas dan kegiatan pembelajaran di atas untuk mulai mencatat penilaian santri.
        </div>
    @endif
</div>
