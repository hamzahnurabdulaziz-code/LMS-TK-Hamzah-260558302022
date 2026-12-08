<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Kesiswaan & Santri
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Data Santri & Siswa
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola data anak didik, identitas santri, rombel kelas, dan nomor kontak orang tua</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('laporan.siswa') }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-slate-700 font-bold text-xs hover:bg-slate-50 border border-slate-200 shadow-2xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Rekap Siswa
            </a>
            @if(auth()->user()?->isAdmin())
                <a href="{{ route('kelas.promosi') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-teal-700 font-bold text-xs hover:bg-teal-50 border border-teal-200 shadow-2xs transition">
                    <span>🎓</span>
                    <span>Kenaikan Kelas Massal</span>
                </a>
            @endif
            @can('import', \App\Models\Siswa::class)
                <a href="{{ route('siswa.import') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-emerald-700 font-bold text-xs hover:bg-emerald-50 border border-emerald-200 shadow-2xs transition">
                    <span>📥</span>
                    <span>Import Excel Santri</span>
                </a>
            @endcan
            @can('create', \App\Models\Siswa::class)
                <a href="{{ route('siswa.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-xs hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Tambah Santri Baru
                </a>
            @endcan
        </div>
    </div>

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
                <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold">!</span>
                <span class="text-sm font-semibold">{{ session('error') }}</span>
            </div>
        </div>
    @endif

    @if($hasNoAssignedClass)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900 text-xs flex items-start gap-3">
            <span class="text-lg leading-none">⚠️</span>
            <div>
                <p class="font-bold">Akun Guru Anda belum ditugaskan sebagai Wali Kelas pada Tahun Ajaran aktif.</p>
                <p class="mt-0.5 text-amber-800">Daftar santri yang tampil akan menyesuaikan kelas yang Anda ampu. Silakan hubungi Administrator untuk menetapkan penugasan kelas Anda.</p>
            </div>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Santri</p>
                <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $totalSiswa }} Siswa</h3>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl font-bold">
                🧒
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Status Aktif</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">
                    {{ $totalAktif }} Santri
                </h3>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-bold">
                🌟
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Kelompok Jenjang</p>
                <h3 class="text-xl font-extrabold text-slate-800 mt-1">
                    <span class="text-emerald-700">{{ $totalTKA }} TK-A</span>
                    <span class="text-slate-300 mx-1">•</span>
                    <span class="text-teal-700">{{ $totalTKB }} TK-B</span>
                </h3>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center text-2xl font-bold">
                🎒
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <!-- Header bar & Filters -->
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-slate-800">Daftar Santri & Siswa</h3>
                <p class="text-xs text-slate-500 mt-0.5">Kelola data anak didik, identitas, rombel, dan kontak wali</p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto">
                <div class="w-full sm:w-60 relative">
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           aria-label="Cari nama, NIS, atau NIK santri"
                           placeholder="Cari nama, NIS, NIK..."
                           class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <select wire:model.live="kelasId"
                        aria-label="Filter berdasarkan rombel kelas"
                        class="w-full sm:w-44 py-2 px-3 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition bg-white">
                    <option value="">Semua Rombel</option>
                    @if(auth()->user()?->isAdmin())
                        <option value="unassigned">Belum Ada Kelas ({{ $totalTanpaKelas }})</option>
                    @endif
                    @foreach ($kelasList as $kelasItem)
                        <option wire:key="siswa-filter-kelas-{{ $kelasItem->id }}" value="{{ $kelasItem->id }}">{{ $kelasItem->nama_kelas }}</option>
                    @endforeach
                </select>

                <select wire:model.live="statusFilter"
                        aria-label="Filter berdasarkan status santri"
                        class="w-full sm:w-32 py-2 px-3 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition bg-white">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="lulus">Lulus</option>
                    <option value="pindah">Pindah</option>
                    <option value="keluar">Keluar</option>
                </select>
            </div>
        </div>

        @if(auth()->user()?->isAdmin() && count($selectedSiswaIds) > 0)
            <div class="px-5 py-3 bg-emerald-50/90 border-b border-emerald-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <p class="font-bold text-emerald-900">{{ count($selectedSiswaIds) }} santri dipilih untuk penempatan rombel:</p>
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model="bulkTargetKelasId" aria-label="Pilih kelas tujuan penempatan massal" class="rounded-xl border border-emerald-300 bg-white px-3 py-1.5 text-xs">
                        <option value="">-- Pilih Kelas Aktif Tujuan --</option>
                        @foreach($kelasList->where('status', 'aktif') as $kTarget)
                            <option wire:key="bulk-kelas-{{ $kTarget->id }}" value="{{ $kTarget->id }}">{{ $kTarget->nama_kelas }} ({{ $kTarget->tahun_ajaran }})</option>
                        @endforeach
                    </select>
                    <button type="button"
                            wire:click="assignSelectedToKelas"
                            wire:loading.attr="disabled"
                            class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition cursor-pointer disabled:opacity-50">
                        Tempatkan ke Kelas
                    </button>
                </div>
                @error('bulkTargetKelasId') <p class="w-full text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>
        @endif

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="bg-slate-50/75 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <tr>
                        @if(auth()->user()?->isAdmin())
                            <th class="py-3.5 pl-4 w-8">Pilih</th>
                        @endif
                        <th class="py-3.5 px-4 sm:px-6">Nama &amp; NIS</th>
                        <th class="py-3.5 px-4">Rombel / Kelas</th>
                        <th class="py-3.5 px-4">Jenis Kelamin</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($siswas as $siswa)
                        <tr wire:key="siswa-row-{{ $siswa->id }}" class="hover:bg-slate-50/60 transition">
                            @if(auth()->user()?->isAdmin())
                                <td class="py-3.5 pl-4">
                                    <input type="checkbox"
                                           wire:model.live="selectedSiswaIds"
                                           value="{{ $siswa->id }}"
                                           aria-label="Pilih {{ $siswa->nama_lengkap }}"
                                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>
                            @endif
                            <td class="py-3.5 px-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 font-bold flex items-center justify-center flex-shrink-0 text-xs">
                                        {{ substr($siswa->nama_lengkap, 0, 2) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('siswa.show', $siswa) }}" class="font-bold text-slate-800 hover:text-emerald-600 transition">
                                            {{ $siswa->nama_lengkap }}
                                        </a>
                                        <p class="text-[11px] text-slate-400 font-mono">NIS: {{ $siswa->nis ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700">
                                    {{ $siswa->kelasModel?->nama_kelas ?? $siswa->kelas ?? 'Belum Ada' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-medium text-slate-700">
                                    {{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <x-badges.status :status="$siswa->status" />
                            </td>
                            <td class="py-3.5 px-4 sm:px-6 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('siswa.show', $siswa) }}"
                                       aria-label="Lihat detail {{ $siswa->nama_lengkap }}"
                                       class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 transition"
                                       title="Lihat Detail">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    <a href="{{ route('siswa.edit', $siswa) }}"
                                       aria-label="Edit data {{ $siswa->nama_lengkap }}"
                                       class="p-1.5 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 transition"
                                       title="Edit Data">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                    @if(auth()->user()?->isAdmin())
                                        <button type="button"
                                                wire:click="delete({{ $siswa->id }})"
                                                wire:confirm="Yakin ingin menghapus data santri {{ $siswa->nama_lengkap }}?"
                                                wire:loading.attr="disabled"
                                                aria-label="Hapus data {{ $siswa->nama_lengkap }}"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer disabled:opacity-50"
                                                title="Hapus Data">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->isAdmin() ? 6 : 5 }}" class="py-10 text-center">
                                <x-empty-states.empty
                                    icon="🧒"
                                    title="Data Santri Tidak Ditemukan"
                                    description="Tidak ada peserta didik yang sesuai dengan filter kelas atau pencarian."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($siswas->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $siswas->links() }}
            </div>
        @endif
    </div>
</div>
