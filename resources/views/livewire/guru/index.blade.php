<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    SDM &amp; Pendidik
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Data Tenaga Pendidik (Guru)
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola data, penugasan wali kelas, undangan akun, riwayat mengajar, serta arsip ustadz &amp; ustadzah</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($canManage)
                <a href="{{ route('gurus.import') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white text-emerald-700 font-bold text-xs hover:bg-emerald-50 border border-emerald-200 shadow-2xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </a>

                <a href="{{ route('gurus.export', ['status' => $statusFilter, 'search' => $search, 'jabatan' => $jabatanFilter, 'kelas_id' => $kelasFilter, 'tahun_ajaran_id' => $tahunAjaranFilter]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white text-teal-700 font-bold text-xs hover:bg-teal-50 border border-teal-200 shadow-2xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export Excel</span>
                </a>
            @endif

            <a href="{{ route('gurus.pdf', ['status' => $statusFilter, 'search' => $search, 'jabatan' => $jabatanFilter, 'kelas_id' => $kelasFilter, 'tahun_ajaran_id' => $tahunAjaranFilter]) }}"
               target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white text-slate-700 font-bold text-xs hover:bg-slate-50 border border-slate-200 shadow-2xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Cetak Rekap Guru</span>
            </a>

            @if($canManage)
                <a href="{{ route('gurus.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-xs hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Tambah Guru Baru</span>
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">✓</span>
                <span class="text-sm font-semibold">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="text-emerald-600 px-2 py-1 font-bold">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold">⚠️</span>
                <span class="text-sm font-semibold">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup peringatan" class="text-rose-600 px-2 py-1 font-bold">&times;</button>
        </div>
    @endif

    @if ($bulkResult)
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-4 text-xs text-slate-800 space-y-2">
            <div class="flex items-center justify-between">
                <p class="font-extrabold text-indigo-900">Ringkasan Tindakan Massal ({{ $bulkResult['action'] }})</p>
                <button type="button" wire:click="$set('bulkResult', null)" class="text-indigo-700 font-bold">Tutup</button>
            </div>
            <p><strong class="text-emerald-700">Berhasil ({{ count($bulkResult['succeeded']) }}):</strong> {{ !empty($bulkResult['succeeded']) ? implode(', ', $bulkResult['succeeded']) : '-' }}</p>
            @if(!empty($bulkResult['rejected']))
                <div>
                    <strong class="text-rose-700">Ditolak ({{ count($bulkResult['rejected']) }}):</strong>
                    <ul class="list-disc ml-5 mt-1 space-y-0.5 text-rose-800">
                        @foreach($bulkResult['rejected'] as $rejIdx => $rej)
                            <li wire:key="bulk-rejected-{{ $rejIdx }}"><strong>{{ $rej['nama'] }}</strong>: {{ $rej['reason'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <!-- Quick Summary Cards (4 Kartu Statistik Dinamis dari MySQL) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Guru</p>
                <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $totalGurus }} Guru</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-slate-50 text-slate-600 flex items-center justify-center text-2xl font-bold" aria-hidden="true">
                👨‍🏫
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Guru Aktif</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $totalAktif }} Aktif</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-bold" aria-hidden="true">
                ✅
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Wali Kelas</p>
                <h3 class="text-2xl font-extrabold text-teal-600 mt-1">{{ $totalWaliKelas }} Pendidik</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-2xl font-bold" aria-hidden="true">
                🏫
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Nonaktif / Arsip</p>
                <h3 class="text-2xl font-extrabold text-amber-600 mt-1">{{ $totalTidakAktif + $totalArsip }} Riwayat</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl font-bold" aria-hidden="true">
                📁
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <!-- Single-Row Scrollable Status Tabs with Mobile Scroll Hint -->
        <div class="relative">
            <div role="tablist" aria-label="Filter status guru" class="px-5 pt-4 pr-10 border-b border-slate-100 flex flex-nowrap items-center gap-2 overflow-x-auto scroll-smooth">
            <button type="button"
                    role="tab"
                    aria-selected="{{ $statusFilter === 'aktif' ? 'true' : 'false' }}"
                    wire:click="filterByStatus('aktif')"
                    class="flex-none pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === 'aktif' ? 'border-emerald-600 text-emerald-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>● Guru Aktif</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-800">{{ $totalAktif }}</span>
            </button>
            <button type="button"
                    role="tab"
                    aria-selected="{{ $statusFilter === 'tidak_aktif' ? 'true' : 'false' }}"
                    wire:click="filterByStatus('tidak_aktif')"
                    class="flex-none pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === 'tidak_aktif' ? 'border-amber-500 text-amber-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>○ Tidak Aktif</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-amber-100 text-amber-800">{{ $totalTidakAktif }}</span>
            </button>
            <button type="button"
                    role="tab"
                    aria-selected="{{ $statusFilter === 'arsip' ? 'true' : 'false' }}"
                    wire:click="filterByStatus('arsip')"
                    class="flex-none pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === 'arsip' ? 'border-indigo-500 text-indigo-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>📁 Arsip Guru</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-indigo-100 text-indigo-800">{{ $totalArsip }}</span>
            </button>
            <button type="button"
                    role="tab"
                    aria-selected="{{ $statusFilter === '' ? 'true' : 'false' }}"
                    wire:click="filterByStatus('')"
                    class="flex-none pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === '' ? 'border-slate-800 text-slate-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>Semua Data</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700">{{ $totalGurus }}</span>
            </button>
            </div>
            <div aria-hidden="true" class="pointer-events-none sm:hidden absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white to-transparent"></div>
        </div>

        <!-- Search & Multi-Filter Bar -->
        <search class="block p-4 sm:p-5 border-b border-slate-100 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800">
                        @if($statusFilter === 'aktif')
                            Daftar Tenaga Pendidik Aktif
                        @elseif($statusFilter === 'tidak_aktif')
                            Daftar Guru Tidak Aktif
                        @elseif($statusFilter === 'arsip')
                            Arsip Guru &amp; Tenaga Pendidik
                        @else
                            Seluruh Data Tenaga Pendidik
                        @endif
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Data historis absensi, penilaian, observasi, dan rapor tetap terlindungi</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5">
                    <div class="relative sm:w-56">
                        <label for="guruSearch" class="sr-only">Cari nama, NIP, atau email guru</label>
                        <input id="guruSearch"
                               type="search"
                               wire:model.live.debounce.300ms="search"
                               autocorrect="off"
                               autocapitalize="none"
                               spellcheck="false"
                               placeholder="Cari nama, NIP, email..."
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>

                    <select wire:model.live="jabatanFilter" aria-label="Filter Jabatan" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-emerald-500">
                        <option value="">Semua Jabatan</option>
                        @foreach($jabatanOptions as $jab)
                            <option wire:key="guru-filter-jab-{{ Str::slug($jab) }}" value="{{ $jab }}">{{ $jab }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="kelasFilter" aria-label="Filter Kelas" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-emerald-500">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasOptions as $kls)
                            <option wire:key="guru-filter-kelas-{{ $kls->id }}" value="{{ $kls->id }}">{{ $kls->nama_kelas }} ({{ $kls->tahunAjaran?->nama ?? $kls->tahun_ajaran }})</option>
                        @endforeach
                    </select>

                    <select wire:model.live="tahunAjaranFilter" aria-label="Filter Tahun Ajaran" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-emerald-500">
                        <option value="">Semua Tahun Ajaran</option>
                        @foreach($tahunAjaranOptions as $ta)
                            <option wire:key="guru-filter-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }}</option>
                        @endforeach
                    </select>

                    @if($search !== '' || $jabatanFilter !== '' || $kelasFilter !== '' || $tahunAjaranFilter !== '')
                        <button type="button" wire:click="resetFilters" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                            Reset Filter
                        </button>
                    @endif
                </div>
            </div>

            @if($canManage && count($selectedIds) > 0)
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-emerald-50/60 px-3.5 py-2.5 rounded-xl border border-emerald-200">
                    <span class="text-xs font-bold text-emerald-900">{{ count($selectedIds) }} Guru terpilih</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="bulkDeactivate" wire:loading.attr="disabled" wire:target="bulkDeactivate" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                            Nonaktifkan Terpilih
                        </button>
                        <button type="button" wire:click="bulkArchive" wire:loading.attr="disabled" wire:target="bulkArchive" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                            Arsipkan Terpilih
                        </button>
                        <a href="{{ route('gurus.export', ['ids' => implode(',', $selectedIds)]) }}"
                           class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">
                            Export Terpilih (.xlsx)
                        </a>
                    </div>
                </div>
            @endif
        </search>

        <!-- Responsive Semantic Table -->
        <div tabindex="0" role="region" aria-labelledby="guru-table-caption" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <caption id="guru-table-caption" class="sr-only">Daftar Tenaga Pendidik TKIT Al-Kautsar</caption>
                <thead class="bg-slate-50/75 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <tr>
                        @if($canManage)
                            <th scope="col" class="py-3.5 pl-4 sm:pl-6 w-8">
                                <span class="sr-only">Pilih</span>
                            </th>
                        @endif
                        <th scope="col" @if($sortBy === 'nama_lengkap') aria-sort="{{ $sortDir === 'asc' ? 'ascending' : 'descending' }}" @endif class="px-3">
                            <button type="button" wire:click="sort('nama_lengkap')" class="py-3.5 w-full text-left font-bold uppercase tracking-wider flex items-center gap-1 cursor-pointer hover:text-emerald-700">
                                <span>Nama &amp; NIP</span>
                                @if($sortBy === 'nama_lengkap')<span aria-hidden="true">{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                            </button>
                        </th>
                        <th scope="col" @if($sortBy === 'jabatan') aria-sort="{{ $sortDir === 'asc' ? 'ascending' : 'descending' }}" @endif class="px-4">
                            <button type="button" wire:click="sort('jabatan')" class="py-3.5 w-full text-left font-bold uppercase tracking-wider flex items-center gap-1 cursor-pointer hover:text-emerald-700">
                                <span>Jabatan / Wali Kelas</span>
                                @if($sortBy === 'jabatan')<span aria-hidden="true">{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                            </button>
                        </th>
                        <th scope="col" class="py-3.5 px-4">Kontak &amp; Akun</th>
                        <th scope="col" @if($sortBy === 'status') aria-sort="{{ $sortDir === 'asc' ? 'ascending' : 'descending' }}" @endif class="px-4 text-center">
                            <button type="button" wire:click="sort('status')" class="py-3.5 w-full font-bold uppercase tracking-wider flex items-center justify-center gap-1 cursor-pointer hover:text-emerald-700">
                                <span>Status</span>
                                @if($sortBy === 'status')<span aria-hidden="true">{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                            </button>
                        </th>
                        <th scope="col" class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($gurus as $guru)
                        <tr wire:key="guru-row-{{ $guru->id }}" class="hover:bg-slate-50/60 transition {{ !$guru->isActive() ? 'bg-slate-50/30' : '' }}">
                            @if($canManage)
                                <td class="py-3.5 pl-4 sm:pl-6">
                                    <input type="checkbox"
                                           aria-label="Pilih {{ $guru->nama_lengkap }}"
                                           value="{{ $guru->id }}"
                                           wire:model.live="selectedIds"
                                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>
                            @endif
                            <td class="py-3.5 px-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl {{ $guru->isActive() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }} font-bold flex items-center justify-center flex-shrink-0 text-xs">
                                        {{ mb_substr($guru->nama_lengkap, 0, 2) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('gurus.show', $guru) }}" class="font-bold text-slate-800 hover:text-emerald-600 transition">
                                            {{ $guru->nama_lengkap }}
                                        </a>
                                        <p class="text-[11px] text-slate-400 font-mono">NIP: {{ $guru->nip ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-medium text-slate-700">{{ $guru->jabatan ?? 'Tenaga Pengajar' }}</p>
                                @php $activeClasses = $guru->getActiveKelasAmpuan($activeTa ?? null); @endphp
                                @if($activeClasses->isNotEmpty())
                                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-lg bg-teal-50 text-teal-800 text-[10px] font-bold border border-teal-200">
                                        <span>🏫</span>
                                        <span>{{ $activeClasses->pluck('nama_kelas')->join(', ') }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="text-slate-700 font-medium">{{ $guru->no_telepon ?? ($guru->no_hp ?? '-') }}</p>
                                <p class="text-[11px] text-slate-400">{{ $guru->email ?? '-' }}</p>
                                @if($guru->user && ($guru->user->account_status ?? 'active') === 'pending_invitation')
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                        ⏳ Menunggu Aktivasi
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($guru->isActive())
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        ● Aktif
                                    </span>
                                @elseif($guru->isArchived())
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        📁 Diarsipkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200" title="{{ $guru->alasan_nonaktif }}">
                                        ○ Tidak Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 sm:px-6 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button"
                                            popovertarget="guru-action-menu-{{ $guru->id }}"
                                            aria-label="Menu aksi untuk {{ $guru->nama_lengkap }}"
                                            class="p-2 min-w-[36px] min-h-[36px] rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer inline-flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                        </svg>
                                    </button>

                                    <div id="guru-action-menu-{{ $guru->id }}"
                                         popover="auto"
                                         class="tkit-anchored-menu w-56 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl text-left text-xs">
                                        <a href="{{ route('gurus.show', $guru) }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 font-semibold">
                                            <span>👁️</span><span>Lihat Detail</span>
                                        </a>

                                        @can('update', $guru)
                                            <a href="{{ route('gurus.edit', $guru) }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-amber-50 hover:text-amber-800 font-semibold">
                                                <span>✏️</span><span>Edit Guru</span>
                                            </a>
                                        @endcan

                                        @if($canManage)
                                            @if($guru->isActive())
                                                <button type="button" wire:click="openWaliModal({{ $guru->id }})" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-teal-50 hover:text-teal-800 font-semibold text-left cursor-pointer">
                                                    <span>🏫</span><span>Atur Wali Kelas</span>
                                                </button>
                                            @endif

                                            <a href="{{ route('gurus.riwayat', $guru) }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-semibold">
                                                <span>📚</span><span>Riwayat Mengajar</span>
                                            </a>

                                            @if(!empty($guru->email) && (!$guru->user || ($guru->user->account_status ?? 'active') === 'pending_invitation' || $guru->user->email_verified_at === null))
                                                <button type="button" wire:click="sendInvitation({{ $guru->id }})" wire:loading.attr="disabled" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-blue-700 hover:bg-blue-50 font-semibold text-left cursor-pointer disabled:opacity-50">
                                                    <span>✉️</span><span>Kirim Undangan Akun</span>
                                                </button>
                                            @endif

                                            <div class="my-1 border-t border-slate-100"></div>

                                            @if($guru->isActive())
                                                @can('deactivate', $guru)
                                                    <button type="button" wire:click="confirmDeactivate({{ $guru->id }})" wire:loading.attr="disabled" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-amber-700 hover:bg-amber-50 font-semibold text-left cursor-pointer disabled:opacity-50">
                                                        <span>⏸️</span><span>Nonaktifkan Guru</span>
                                                    </button>
                                                @endcan
                                                @can('archive', $guru)
                                                    <button type="button" wire:click="archiveGuru({{ $guru->id }})" wire:loading.attr="disabled" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-indigo-700 hover:bg-indigo-50 font-semibold text-left cursor-pointer disabled:opacity-50">
                                                        <span>📁</span><span>Arsipkan Guru</span>
                                                    </button>
                                                @endcan
                                            @else
                                                <button type="button" wire:click="restoreGuru({{ $guru->id }})" wire:loading.attr="disabled" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-emerald-700 hover:bg-emerald-50 font-semibold text-left cursor-pointer disabled:opacity-50">
                                                    <span>▶️</span><span>Aktifkan Kembali</span>
                                                </button>
                                            @endif

                                            @can('delete', $guru)
                                                <button type="button" wire:click="confirmDelete({{ $guru->id }})" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-rose-700 hover:bg-rose-50 font-semibold text-left cursor-pointer">
                                                    <span>🗑️</span><span>Hapus Permanen</span>
                                                </button>
                                            @endcan
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="py-12 px-4 text-center">
                                @if($totalGurus === 0)
                                    <div class="max-w-md mx-auto space-y-3">
                                        <div class="text-4xl" aria-hidden="true">👨‍🏫</div>
                                        <p class="text-sm font-bold text-slate-800">
                                            Belum ada data tenaga pendidik. Silakan tambahkan Guru baru atau import data melalui Excel.
                                        </p>
                                        @if($canManage)
                                            <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
                                                <a href="{{ route('gurus.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">+ Tambah Guru Baru</a>
                                                <a href="{{ route('gurus.import') }}" class="px-4 py-2 rounded-xl bg-white border border-emerald-200 text-emerald-700 text-xs font-bold">Import Excel</a>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <x-empty-states.empty
                                        icon="👨‍🏫"
                                        title="Data Guru Tidak Ditemukan"
                                        description="Tidak ada data pendidik yang sesuai dengan kriteria pencarian atau filter status terpilih."
                                    />
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($gurus->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $gurus->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL KONFIRMASI NONAKTIFKAN GURU (Native Modal Dialog) -->
    @if($showDeactivateModal && $selectedGuru)
        <dialog open
                aria-labelledby="deactivate-dialog-title"
                class="m-auto max-w-md w-full rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl space-y-4 backdrop:bg-slate-900/60"
                x-data
                x-init="if ($el.showModal && !$el.matches(':modal')) { $el.close(); $el.showModal(); }"
                @cancel.prevent="$wire.closeDeactivateModal()">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="text-xl" aria-hidden="true">⏸️</span>
                    <h1 id="deactivate-dialog-title" class="font-extrabold text-slate-800 text-base">Nonaktifkan Tenaga Pendidik</h1>
                </div>
                <button type="button" wire:click="closeDeactivateModal" aria-label="Tutup dialog" class="text-slate-400 hover:text-slate-700 text-lg px-2">&times;</button>
            </div>

            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
                <p class="font-bold">Konfirmasi Penonaktifan: {{ $selectedGuru->nama_lengkap }}</p>
                <p class="text-[11px] leading-relaxed text-amber-800">
                    Data historis guru (absensi, penilaian, observasi, rapor lama) tetap tersimpan aman. Akses login &amp; sesi aktif akun guru akan langsung dihentikan.
                </p>
            </div>

            @if(collect($activeKelasAmpuan)->isNotEmpty())
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs space-y-2.5">
                    <p class="font-bold text-rose-900">⚠️ Penugasan Wali Kelas Terdeteksi</p>
                    <p class="text-[11px] text-rose-700">
                        Guru ini bertugas sebagai Wali Kelas: <strong>{{ collect($activeKelasAmpuan)->pluck('nama_kelas')->join(', ') }}</strong>.
                    </p>

                    <div>
                        <label for="replacementWaliSelect" class="block text-[11px] font-bold text-slate-700 mb-1">Pilih Wali Kelas Pengganti:</label>
                        <select id="replacementWaliSelect" wire:model="replacementWaliId" class="w-full text-xs rounded-xl border border-slate-300 p-2 bg-white">
                            <option value="">-- Pilih Guru Pengganti --</option>
                            @foreach($availableReplacementGurus as $rg)
                                <option wire:key="guru-replacement-{{ $rg->id }}" value="{{ $rg->id }}">{{ $rg->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('replacementWaliId')" class="mt-1 text-xs text-rose-600" />
                    </div>

                    <label class="flex items-center gap-2 text-[11px] text-slate-600 cursor-pointer pt-1">
                        <input type="checkbox" wire:model="unassignWaliKelas" class="rounded text-rose-600 focus:ring-rose-500">
                        <span>Atau kosongkan penugasan wali kelas untuk saat ini</span>
                    </label>
                </div>
            @endif

            <div>
                <label for="alasanNonaktifInput" class="block text-xs font-bold text-slate-700 mb-1">Alasan Penonaktifan (Opsional):</label>
                <input id="alasanNonaktifInput" type="text" wire:model="alasanNonaktif" placeholder="Contoh: Pindah tugas / Cuti / Selesai mengabdi" class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" autofocus wire:click="closeDeactivateModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Batal
                </button>
                <button type="button" wire:click="deactivateGuru" wire:loading.attr="disabled" wire:target="deactivateGuru" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                    Simpan &amp; Nonaktifkan
                </button>
            </div>
        </dialog>
    @endif

    <!-- MODAL KONFIRMASI HAPUS PERMANEN (Native Modal Dialog) -->
    @if($showDeleteModal && $deleteGuru)
        <dialog open
                aria-labelledby="delete-dialog-title"
                class="m-auto max-w-md w-full rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl space-y-4 backdrop:bg-slate-900/60"
                x-data
                x-init="if ($el.showModal && !$el.matches(':modal')) { $el.close(); $el.showModal(); }"
                @cancel.prevent="$wire.closeDeleteModal()">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="delete-dialog-title" class="font-extrabold text-slate-800 text-base">🗑️ Konfirmasi Hapus Permanen</h1>
                <button type="button" wire:click="closeDeleteModal" aria-label="Tutup dialog" class="text-slate-400 hover:text-slate-700 text-lg px-2">&times;</button>
            </div>

            <div class="text-xs space-y-3">
                <p class="font-bold text-slate-800">Guru: {{ $deleteGuru->nama_lengkap }}</p>
                @if($deleteSafetyCheck && $deleteSafetyCheck['can_delete'])
                    <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 leading-relaxed">
                        Guru ini belum memiliki relasi historis akademik dan dapat dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                    </div>
                @else
                    <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 leading-relaxed">
                        <strong>Penghapusan Ditolak:</strong> {{ $deleteSafetyCheck['reason'] ?? 'Guru memiliki keterkaitan data sekolah.' }}
                        <br>Gunakan fitur <strong>Nonaktifkan</strong> atau <strong>Arsipkan Guru</strong> agar riwayat sekolah tetap aman.
                    </div>
                @endif
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" autofocus wire:click="closeDeleteModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Batal
                </button>
                @if($deleteSafetyCheck && $deleteSafetyCheck['can_delete'])
                    <button type="button" wire:click="deletePermanently" wire:loading.attr="disabled" wire:target="deletePermanently" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                        Ya, Hapus Permanen
                    </button>
                @endif
            </div>
        </dialog>
    @endif

    <!-- MODAL ATUR WALI KELAS (Native Modal Dialog) -->
    @if($showWaliModal && $waliGuru)
        <dialog open
                aria-labelledby="wali-dialog-title"
                class="m-auto max-w-md w-full rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl space-y-4 backdrop:bg-slate-900/60"
                x-data
                x-init="if ($el.showModal && !$el.matches(':modal')) { $el.close(); $el.showModal(); }"
                @cancel.prevent="$wire.closeWaliModal()">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="wali-dialog-title" class="font-extrabold text-slate-800 text-base">🏫 Atur Penugasan Wali Kelas</h1>
                <button type="button" wire:click="closeWaliModal" aria-label="Tutup dialog" class="text-slate-400 hover:text-slate-700 text-lg px-2">&times;</button>
            </div>

            <div class="space-y-3 text-xs">
                <p class="font-bold text-slate-700">Pendidik: {{ $waliGuru->nama_lengkap }}</p>

                <div>
                    <label for="assignTaSelect" class="block font-bold text-slate-700 mb-1">Tahun Ajaran Penugasan</label>
                    <select id="assignTaSelect" wire:model="assignTahunAjaranId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        @foreach($tahunAjaranOptions as $ta)
                            <option wire:key="guru-wali-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }} ({{ ucfirst($ta->status) }})</option>
                        @endforeach
                    </select>
                    @error('assignTahunAjaranId') <span class="text-rose-600 font-semibold">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="assignKelasSelect" class="block font-bold text-slate-700 mb-1">Kelas / Rombel</label>
                    <select id="assignKelasSelect" wire:model="assignKelasId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelasOptions as $kls)
                            <option wire:key="guru-wali-kelas-{{ $kls->id }}" value="{{ $kls->id }}">{{ $kls->nama_kelas }} ({{ $kls->tahunAjaran?->nama ?? $kls->tahun_ajaran }})</option>
                        @endforeach
                    </select>
                    @error('assignKelasId') <span class="text-rose-600 font-semibold">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="assignCatatanInput" class="block font-bold text-slate-700 mb-1">Catatan Penugasan (Opsional)</label>
                    <input id="assignCatatanInput" type="text" wire:model="assignCatatan" placeholder="Contoh: SK Wali Kelas Semester Ganjil" class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" autofocus wire:click="closeWaliModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Batal
                </button>
                <button type="button" wire:click="saveWaliAssignment" wire:loading.attr="disabled" wire:target="saveWaliAssignment" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                    Simpan Penugasan
                </button>
            </div>
        </dialog>
    @endif
</div>
