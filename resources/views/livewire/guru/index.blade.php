<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    SDM & Pendidik
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Data Tenaga Pendidik (Guru)
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola data, penugasan wali kelas, status aktif, dan arsip ustadz & ustadzah pengajar</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('laporan.guru') }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-slate-700 font-bold text-xs hover:bg-slate-50 border border-slate-200 shadow-2xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Rekap Guru
            </a>
            @if($isAdmin)
                <a href="{{ route('gurus.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-xs hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Tambah Guru Baru
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">✓</span>
                <span class="text-sm font-semibold">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold">⚠️</span>
                <span class="text-sm font-semibold">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600">&times;</button>
        </div>
    @endif

    <!-- Quick Summary Cards (Statistik Dinamis) -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Guru</p>
                <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $totalGurus }} Guru</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-slate-50 text-slate-600 flex items-center justify-center text-2xl font-bold">
                👨‍🏫
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Status Aktif</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">
                    {{ $totalAktif }} Aktif
                </h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-bold">
                ✅
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Wali Kelas</p>
                <h3 class="text-2xl font-extrabold text-teal-600 mt-1">
                    {{ $totalWaliKelas }} Pendidik
                </h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-2xl font-bold">
                🏫
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Nonaktif / Arsip</p>
                <h3 class="text-2xl font-extrabold text-amber-600 mt-1">
                    {{ $totalTidakAktif + $totalArsip }} Riwayat
                </h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl font-bold">
                📁
            </div>
        </div>
    </div>

    <!-- Table Card with Status Tabs & Search -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        
        <!-- Status Tabs Bar -->
        <div class="px-5 pt-4 border-b border-slate-100 flex items-center gap-2 overflow-x-auto">
            <button type="button"
                    wire:click="filterByStatus('aktif')"
                    class="pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === 'aktif' ? 'border-emerald-600 text-emerald-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>● Guru Aktif</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-800">{{ $totalAktif }}</span>
            </button>
            <button type="button"
                    wire:click="filterByStatus('tidak_aktif')"
                    class="pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === 'tidak_aktif' ? 'border-amber-500 text-amber-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>○ Tidak Aktif</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-amber-100 text-amber-800">{{ $totalTidakAktif }}</span>
            </button>
            <button type="button"
                    wire:click="filterByStatus('arsip')"
                    class="pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === 'arsip' ? 'border-indigo-500 text-indigo-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>📁 Arsip Guru</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-indigo-100 text-indigo-800">{{ $totalArsip }}</span>
            </button>
            <button type="button"
                    wire:click="filterByStatus('')"
                    class="pb-3 px-3 text-xs font-bold border-b-2 transition whitespace-nowrap cursor-pointer {{ $statusFilter === '' ? 'border-slate-800 text-slate-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>Semua Data</span>
                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-700">{{ $totalGurus }}</span>
            </button>
        </div>

        <!-- Filter & Search Bar -->
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-800">
                    @if($statusFilter === 'aktif')
                        Daftar Tenaga Pendidik Aktif
                    @elseif($statusFilter === 'tidak_aktif')
                        Daftar Guru Tidak Aktif
                    @elseif($statusFilter === 'arsip')
                        Arsip Guru & Tenaga Pendidik
                    @else
                        Seluruh Data Tenaga Pendidik
                    @endif
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Data historis penilaian, rapor, dan kegiatan tetap terlindungi</p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto">
                <div class="w-full sm:w-64 relative">
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari nama, NIP, jabatan..."
                           class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="bg-slate-50/75 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">Nama & NIP</th>
                        <th class="py-3.5 px-4">Jabatan / Wali Kelas</th>
                        <th class="py-3.5 px-4">Kontak & Email</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($gurus as $guru)
                        <tr class="hover:bg-slate-50/60 transition {{ !$guru->isActive() ? 'bg-slate-50/30' : '' }}">
                            <td class="py-3.5 px-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl {{ $guru->isActive() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }} font-bold flex items-center justify-center flex-shrink-0 text-xs">
                                        {{ substr($guru->nama_lengkap, 0, 2) }}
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
                                @php
                                    $activeClasses = $guru->getActiveKelasAmpuan();
                                @endphp
                                @if($activeClasses->isNotEmpty())
                                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-lg bg-teal-50 text-teal-800 text-[10px] font-bold border border-teal-200">
                                        <span>🏫</span>
                                        <span>{{ $activeClasses->pluck('nama_kelas')->join(', ') }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="text-slate-700 font-medium">{{ $guru->no_telepon ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $guru->email ?? '-' }}</p>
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
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('gurus.show', $guru) }}"
                                       class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 transition"
                                       title="Lihat Detail">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>

                                    @if($isAdmin)
                                        <a href="{{ route('gurus.edit', $guru) }}"
                                           class="p-1.5 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 transition"
                                           title="Edit Data">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>

                                        @if($guru->isActive())
                                            <!-- Tombol Nonaktifkan -->
                                            <button type="button"
                                                    wire:click="confirmDeactivate({{ $guru->id }})"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition cursor-pointer"
                                                    title="Nonaktifkan Guru">
                                                <span class="text-sm">⏸️</span>
                                            </button>
                                            <!-- Tombol Arsip -->
                                            <button type="button"
                                                    wire:click="archiveGuru({{ $guru->id }})"
                                                    wire:confirm="Pindahkan data guru ini ke Arsip? Data historis tidak akan terpengaruh."
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition cursor-pointer"
                                                    title="Arsipkan Guru">
                                                <span class="text-sm">📁</span>
                                            </button>
                                        @else
                                            <!-- Tombol Aktifkan Kembali -->
                                            <button type="button"
                                                    wire:click="restoreGuru({{ $guru->id }})"
                                                    wire:confirm="Aktifkan kembali guru ini sebagai tenaga pendidik aktif?"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 transition cursor-pointer"
                                                    title="Aktifkan Kembali">
                                                <span class="text-sm">▶️</span>
                                            </button>
                                        @endif

                                        <!-- Tombol Hapus Permanen Aman -->
                                        <button type="button"
                                                wire:click="deletePermanently({{ $guru->id }})"
                                                wire:confirm="Hapus permanen hanya dapat dilakukan bila guru tidak memiliki data historis. Lanjutkan pemeriksaan?"
                                                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Permanen">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center">
                                <x-empty-states.empty
                                    icon="👨‍🏫"
                                    title="Data Guru Tidak Ditemukan"
                                    description="Tidak ada data pendidik yang sesuai dengan kriteria pencarian atau status terpilih."
                                />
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

    <!-- MODAL KONFIRMASI NONAKTIFKAN GURU -->
    @if($showDeactivateModal && $selectedGuru)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl border border-slate-200 max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">⏸️</span>
                        <h3 class="font-extrabold text-slate-800 text-base">Nonaktifkan Tenaga Pendidik</h3>
                    </div>
                    <button type="button" wire:click="closeDeactivateModal" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
                </div>

                <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
                    <p class="font-bold">Konfirmasi Penonaktifan: {{ $selectedGuru->nama_lengkap }}</p>
                    <p class="text-[11px] leading-relaxed text-amber-800">
                        Data historis guru (penilaian, absensi, rapor lama) akan tetap tersimpan aman di database sekolah, namun akun tidak akan dihitung sebagai Guru Aktif.
                    </p>
                </div>

                @if($activeKelasAmpuan->isNotEmpty())
                    <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs space-y-2.5">
                        <p class="font-bold text-rose-900 flex items-center gap-1.5">
                            <span>⚠️</span>
                            <span>Penugasan Wali Kelas Terdeteksi</span>
                        </p>
                        <p class="text-[11px] text-rose-700">
                            Guru ini saat ini adalah Wali Kelas dari:
                            <strong>{{ $activeKelasAmpuan->pluck('nama_kelas')->join(', ') }}</strong>.
                        </p>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                Pilih Wali Kelas Pengganti:
                            </label>
                            <select wire:model="replacementWaliId" class="w-full text-xs rounded-xl border border-slate-300 p-2 bg-white">
                                <option value="">-- Pilih Guru Pengganti --</option>
                                @foreach($availableReplacementGurus as $rg)
                                    <option value="{{ $rg->id }}">{{ $rg->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('replacementWaliId')" class="mt-1 text-xs text-rose-600" />
                        </div>

                        <div class="pt-1">
                            <label class="flex items-center gap-2 text-[11px] text-slate-600 cursor-pointer">
                                <input type="checkbox" wire:model="unassignWaliKelas" class="rounded text-rose-600 focus:ring-rose-500">
                                <span>Atau kosongkan penugasan wali kelas untuk saat ini</span>
                            </label>
                        </div>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Alasan Penonaktifan (Opsional):
                    </label>
                    <input type="text"
                           wire:model="alasanNonaktif"
                           placeholder="Contoh: Pindah tugas / Cuti melahirkan / Pensiun"
                           class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            wire:click="closeDeactivateModal"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="deactivateGuru"
                            class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        Simpan &amp; Nonaktifkan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
