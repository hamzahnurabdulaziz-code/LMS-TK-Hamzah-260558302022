<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Akademik & Rombel
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Data Kelas & Rombongan Belajar
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Pengelompokan santri berdasarkan kelompok usia (TK-A & TK-B), kapasitas rombel, dan penugasan wali kelas</p>
        </div>

        @can('create', \App\Models\Kelas::class)
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button"
                        wire:click="seedInitialClassesABCD"
                        wire:loading.attr="disabled"
                        wire:confirm="Buat cepat rombel Kelas A, B, C, dan D yang belum ada untuk tahun ajaran terpilih?"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-xs hover:bg-emerald-100 shadow-xs transition disabled:opacity-60">
                    <span>✨</span>
                    <span>Buat Cepat Kelas A–D</span>
                </button>

                <button type="button"
                        wire:click="openGunakanKelasLamaModal"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 hover:border-slate-300 shadow-xs transition">
                    <span>🔄</span>
                    <span>Gunakan Kelas Lama</span>
                </button>

                <button type="button"
                        wire:click="openTambahModal"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-xs hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Tambah Kelas Baru</span>
                </button>
            </div>
        @endcan
    </div>

    <!-- Alert Notifications -->
    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">✓</span>
                <span class="text-sm font-semibold">{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold">⚠</span>
                <span class="text-sm font-semibold">{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- Search Bar & Filters -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="w-full sm:w-80 relative">
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Cari nama kelas, tingkat, atau tahun ajaran..."
                   class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>

        <div class="flex items-center gap-3 text-xs text-slate-500 font-medium">
            <span>Tahun Ajaran Aktif: <strong class="text-emerald-700">{{ $activeTa?->nama ?? '2026/2027' }}</strong></span>
            <span>•</span>
            <span>Total: <strong class="text-slate-800">{{ $kelasList->count() }}</strong> Rombel</span>
        </div>
    </div>

    <!-- GRID DAFTAR KELAS -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($kelasList as $k)
            <div wire:key="kelas-card-{{ $k->id }}" class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-emerald-300 hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                                🏫
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-800">
                                        {{ $k->nama_kelas }}
                                    </h3>
                                    <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full {{ $k->tingkat === 'TK-B' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                                        {{ $k->tingkat ?? 'TK-A' }}
                                    </span>
                                    @if($k->status !== 'aktif')
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Nonaktif</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-400 font-medium mt-0.5">
                                    Tahun Ajaran: <span class="text-emerald-700 font-bold">{{ $k->tahun_ajaran }}</span>
                                    • Kapasitas: <span class="font-bold text-slate-700">{{ $k->kapasitas ?? 20 }} Santri</span>
                                </p>
                            </div>
                        </div>

                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            {{ $k->siswas_count }} Santri
                        </span>
                    </div>

                    <!-- Wali Kelas Card -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">
                                👩‍🏫
                            </div>
                            <div>
                                <p class="text-[10px] uppercase font-bold text-slate-400">Wali Kelas</p>
                                <p class="text-xs font-bold text-slate-800">
                                    {{ $k->waliKelas->nama_lengkap ?? 'Belum Ditugaskan' }}
                                </p>
                            </div>
                        </div>
                        @if($k->waliKelas)
                            <span class="text-[11px] text-slate-500 font-medium">NIP: {{ $k->waliKelas->nip ?? '-' }}</span>
                        @endif
                    </div>

                    <p class="text-xs text-slate-600 line-clamp-2 mb-5 leading-relaxed">
                        {{ $k->deskripsi ?? 'Rombongan belajar santri TKIT Al-Kautsar.' }}
                    </p>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('kelas.show', $k) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                        <span>Lihat Rincian Santri</span>
                        <span>→</span>
                    </a>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('absensi.index', ['kelas_id' => $k->id]) }}"
                           class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold border border-emerald-200 transition">
                            Presensi
                        </a>

                        @can('delete', $k)
                            <button type="button"
                                    wire:click="delete({{ $k->id }})"
                                    wire:confirm="Apakah Anda yakin ingin menghapus kelas {{ $k->nama_kelas }}? Kelas yang memiliki data santri atau riwayat pembelajaran tidak dapat dihapus."
                                    wire:loading.attr="disabled"
                                    aria-label="Hapus kelas {{ $k->nama_kelas }}"
                                    class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition disabled:opacity-50"
                                    title="Hapus Kelas">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-empty-states.empty
                    icon="🏫"
                    title="Kelas Tidak Ditemukan"
                    description="Tidak ada rombongan belajar yang sesuai dengan kriteria pencarian."
                />
            </div>
        @endforelse
    </div>

    <!-- MODAL LIVEWIRE: TAMBAH KELAS BARU -->
    @if($showTambahModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 relative animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-sm">
                            🏫
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Tambah Rombel / Kelas Baru</h3>
                            <p class="text-[11px] text-slate-500">Tahun Ajaran Aktif: {{ $activeTa?->nama ?? '2026/2027' }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeTambahModal" class="text-slate-400 hover:text-slate-600 text-xl font-bold p-1">
                        &times;
                    </button>
                </div>

                <form wire:submit.prevent="saveKelas" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Nama Kelas / Rombel <span class="text-rose-500">*</span></label>
                            <input type="text"
                                   wire:model="newKelasNama"
                                   placeholder="Contoh: TK-A Al-Kautsar"
                                   class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            @error('newKelasNama') <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Tingkat Usia</label>
                            <select wire:model="newKelasTingkat" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500">
                                <option value="">-- Umum / Opsional --</option>
                                <option value="KB">KB (Kelompok Bermain)</option>
                                <option value="TK-A">TK-A (Kelompok Usia 4-5 Tahun)</option>
                                <option value="TK-B">TK-B (Kelompok Usia 5-6 Tahun)</option>
                                <option value="Umum">Umum / Lainnya</option>
                            </select>
                            @error('newKelasTingkat') <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Kapasitas Maksimal <span class="text-rose-500">*</span></label>
                            <input type="number"
                                   wire:model="newKelasKapasitas"
                                   min="1" max="100"
                                   class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500">
                            @error('newKelasKapasitas') <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Wali Kelas Ditugaskan</label>
                            <select wire:model="newKelasWaliId" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500">
                                <option value="">-- Pilih Guru Wali Kelas (Opsional) --</option>
                                @foreach($gurus as $g)
                                    <option wire:key="kelas-wali-guru-{{ $g->id }}" value="{{ $g->id }}">{{ $g->nama_lengkap }} ({{ $g->jabatan ?? 'Guru' }})</option>
                                @endforeach
                            </select>
                            @error('newKelasWaliId') <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Deskripsi & Catatan Rombel</label>
                            <textarea wire:model="newKelasDeskripsi" rows="2" placeholder="Catatan karakteristik kelas atau ruangan..." class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500"></textarea>
                            @error('newKelasDeskripsi') <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" wire:click="closeTambahModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveKelas" class="px-5 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition disabled:opacity-50">
                            Simpan Kelas Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL LIVEWIRE: GUNAKAN KELAS LAMA -->
    @if($showGunakanKelasLamaModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 relative animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center font-bold text-sm">
                            🔄
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Gunakan Kembali Kelas Lama</h3>
                            <p class="text-[11px] text-slate-500">Aktifkan nama kelas dari tahun ajaran sebelumnya untuk tahun {{ $activeTa?->nama ?? '2026/2027' }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeGunakanKelasLamaModal" class="text-slate-400 hover:text-slate-600 text-xl font-bold p-1">
                        &times;
                    </button>
                </div>

                <div class="space-y-3">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Pilih nama rombel dari tahun ajaran lampau untuk diaktifkan pada periode sekarang tanpa mengubah atau menghapus data historis tahun lalu:
                    </p>

                    @if($historicalClasses->isEmpty())
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-center text-xs text-slate-500">
                            Tidak ada data kelas dari tahun ajaran lampau yang dapat diaktifkan kembali.
                        </div>
                    @else
                        <div class="max-h-60 overflow-y-auto space-y-2 pr-1">
                            @foreach($historicalClasses as $hc)
                                <div wire:key="kelas-hist-{{ $hc->id }}" class="p-3 rounded-2xl border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/40 transition flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-bold text-slate-800">{{ $hc->nama_kelas }}</p>
                                        <p class="text-[10px] text-slate-400">Periode Terakhir: {{ $hc->tahun_ajaran }} • {{ $hc->tingkat ?? 'TK-A' }}</p>
                                    </div>

                                    <button type="button"
                                            wire:click="useOldKelas({{ $hc->id }})"
                                            wire:loading.attr="disabled"
                                            class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-xs transition disabled:opacity-50">
                                        Aktifkan
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="pt-4 mt-4 border-t border-slate-100 flex justify-end">
                    <button type="button" wire:click="closeGunakanKelasLamaModal" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
