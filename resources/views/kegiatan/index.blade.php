<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Kelola Pelajaran & Kegiatan TK
                </h2>
                <p class="text-xs text-slate-500">Mencatat pelajaran, tema mingguan, dan kegiatan santri TKIT Al-Kautsar untuk penilaian perkembangan</p>
            </div>

            @can('create', \App\Models\Kegiatan::class)
                <a href="{{ route('kegiatan.create') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Tambah Kegiatan/Pelajaran</span>
                </a>
            @endcan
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
        <div class="rounded-3xl bg-white border border-slate-200 p-4 sm:p-5 shadow-xs">
            <form method="GET" action="{{ route('kegiatan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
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
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        <option value="">Semua Tahun Ajaran</option>
                        @foreach($tahunAjarans as $ta)
                            <option value="{{ $ta->id }}" {{ $selectedTahunAjaranId == $ta->id ? 'selected' : '' }}>{{ $ta->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Semester</label>
                    <select name="semester" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        <option value="">Semua Semester</option>
                        <option value="1" {{ $selectedSemester == '1' ? 'selected' : '' }}>Semester 1 (Ganjil)</option>
                        <option value="2" {{ $selectedSemester == '2' ? 'selected' : '' }}>Semester 2 (Genap)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Kategori Capaian</label>
                    <select name="kategori_id" onchange="this.form.submit()" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
                        <option value="">Semua Kategori</option>
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}" {{ $selectedKategoriId == $kat->id ? 'selected' : '' }}>{{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <a href="{{ route('kegiatan.index') }}" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold text-center transition">
                        Reset Filter
                    </a>
                </div>
            </form>
        </div>

        <!-- LIST KEGIATAN -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($kegiatans as $kg)
                <div class="rounded-3xl bg-white border {{ $kg->status === 'aktif' ? 'border-slate-200 shadow-xs' : 'border-slate-200 bg-slate-50 opacity-80' }} p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200">
                                {{ $kg->kategori?->nama_kategori ?? 'Kegiatan' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $kg->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ ucfirst($kg->status) }}
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-slate-800 line-clamp-2 mb-2">
                            {{ $kg->nama_kegiatan }}
                        </h3>

                        <div class="text-xs text-slate-500 space-y-1 mb-4">
                            <p>🏫 Kelas: <span class="font-bold text-slate-700">{{ $kg->kelas?->nama_kelas ?? '-' }}</span></p>
                            <p>📅 TA / Sem: <span class="font-semibold text-slate-700">{{ $kg->tahunAjaran?->nama ?? '-' }} (Sem {{ $kg->semester }})</span></p>
                            <p>👩‍🏫 Guru: <span class="font-semibold text-slate-700">{{ $kg->guru?->nama_lengkap ?? '-' }}</span></p>
                            @if($kg->indikator_penilaian)
                                <div class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-[11px] text-slate-600">
                                    <span class="font-bold text-slate-700 block">Indikator:</span>
                                    {{ Str::limit($kg->indikator_penilaian, 100) }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-500 font-bold">
                            📝 {{ $kg->penilaians_count }} Penilaian
                        </span>

                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('penilaian.index', ['kegiatan_id' => $kg->id, 'kelas_id' => $kg->kelas_id]) }}"
                               class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition">
                                Nilai
                            </a>

                            @can('update', $kg)
                                <a href="{{ route('kegiatan.edit', $kg) }}"
                                   class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('kegiatan.toggle', $kg) }}">
                                    @csrf
                                    <button type="submit" class="px-2 py-1.5 rounded-lg {{ $kg->status === 'aktif' ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50' }} text-xs font-bold transition" title="{{ $kg->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        {{ $kg->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-12 rounded-3xl bg-white border border-dashed border-slate-200">
                    <p class="text-sm text-slate-500">Belum ada pelajaran/kegiatan yang sesuai filter.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
