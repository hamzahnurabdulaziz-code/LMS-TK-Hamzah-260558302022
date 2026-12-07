<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Kurikulum & Pembelajaran
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Kegiatan Pembelajaran TKIT
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola tema kegiatan mingguan, capaian kurikulum merdeka PAUD, dan modul pembelajaran</p>
        </div>

        <div class="flex items-center gap-2.5">
            @can('create', \App\Models\Kegiatan::class)
                <a href="{{ route('kegiatan.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-xs hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Tambah Kegiatan Baru
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('success') }}</span>
            <span class="text-lg">✓</span>
        </div>
    @endif

    <!-- FILTER BAR -->
    <div class="rounded-3xl bg-white border border-slate-200 p-4 sm:p-5 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Cari Kegiatan</label>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Nama tema / kegiatan..."
                       class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Rombel Kelas</label>
                <select wire:model.live="kelasId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasList as $k)
                        <option wire:key="kegiatan-filter-kelas-{{ $k->id }}" value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Tahun Ajaran</label>
                <select wire:model.live="tahunAjaranId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Tahun Ajaran</option>
                    @foreach($tahunAjarans as $ta)
                        <option wire:key="kegiatan-filter-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Semester</label>
                <select wire:model.live="semester" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Semester</option>
                    <option value="1">Semester 1 (Ganjil)</option>
                    <option value="2">Semester 2 (Genap)</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Kategori Capaian</label>
                <select wire:model.live="kategoriId" class="w-full text-xs rounded-xl border-slate-200 py-2 focus:border-emerald-500 bg-white">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kat)
                        <option wire:key="kegiatan-filter-kat-{{ $kat->id }}" value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- DAFTAR KEGIATAN -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($kegiatans as $keg)
            <div wire:key="kegiatan-card-{{ $keg->id }}" class="rounded-3xl bg-white border border-slate-200 p-5 flex flex-col justify-between shadow-xs hover:border-emerald-300 hover:shadow-md transition">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200">
                            {{ $keg->kategori?->nama_kategori ?? 'Umum' }}
                        </span>
                        @can('update', $keg)
                            <button type="button"
                                    wire:click="toggleStatus({{ $keg->id }})"
                                    wire:loading.attr="disabled"
                                    aria-label="Ubah status kegiatan {{ $keg->nama_kegiatan }}"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $keg->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }} cursor-pointer disabled:opacity-50">
                                {{ ucfirst($keg->status) }}
                            </button>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $keg->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ ucfirst($keg->status) }}
                            </span>
                        @endcan
                    </div>

                    <h3 class="text-base font-bold text-slate-800 mb-1 line-clamp-2">
                        {{ $keg->nama_kegiatan }}
                    </h3>

                    <p class="text-xs text-slate-500 line-clamp-3 mb-4 leading-relaxed">
                        {{ $keg->deskripsi ?? 'Pelajaran / kegiatan belajar harian santri.' }}
                    </p>

                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 space-y-1 text-xs text-slate-600 mb-4">
                        <p>🏫 Kelas: <span class="font-bold text-slate-800">{{ $keg->kelas?->nama_kelas ?? 'Semua' }}</span></p>
                        <p>📅 Semester: <span class="font-bold text-emerald-700">{{ $keg->semester }} ({{ $keg->tahunAjaran?->nama ?? '-' }})</span></p>
                        <p>✍️ Dinilai: <span class="font-bold text-slate-800">{{ $keg->penilaians_count }} santri</span></p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <a href="{{ route('penilaian.index', ['kegiatan_id' => $keg->id, 'kelas_id' => $keg->kelas_id]) }}"
                       class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                        Input Penilaian
                    </a>

                    <div class="flex items-center gap-1.5">
                        @can('update', $keg)
                            <a href="{{ route('kegiatan.edit', $keg) }}" aria-label="Edit kegiatan {{ $keg->nama_kegiatan }}" title="Edit Kegiatan" class="p-1.5 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-empty-states.empty
                    icon="📖"
                    title="Kegiatan Tidak Ditemukan"
                    description="Belum ada kegiatan pembelajaran untuk kriteria filter yang dipilih."
                />
            </div>
        @endforelse
    </div>

    @if($kegiatans->hasPages())
        <div class="p-4 border-t border-slate-100 bg-white rounded-2xl">
            {{ $kegiatans->links() }}
        </div>
    @endif
</div>
