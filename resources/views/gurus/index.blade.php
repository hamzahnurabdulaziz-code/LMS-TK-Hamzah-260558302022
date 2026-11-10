<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                        SDM & Pendidik
                    </span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight flex items-center gap-2.5">
                    Data Tenaga Pendidik (Guru)
                </h2>
            </div>

            <a href="{{ route('gurus.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-sm hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/25 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Guru Baru
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">✓</span>
                    <span class="text-sm font-semibold">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <!-- Quick Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Guru</p>
                    <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $gurus->total() }} Guru</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-bold">
                    👨‍🏫
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Status Aktif</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">
                        {{ \App\Models\Guru::where('is_active', true)->count() }} Aktif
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
                        {{ \App\Models\Guru::where('jabatan', 'like', '%Wali Kelas%')->count() }} Pendidik
                    </h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-2xl font-bold">
                    🏫
                </div>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <!-- Header bar & Client-side search -->
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-800">Daftar Pendidik & Pengajar</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola data seluruh ustadz dan ustadzah TKIT Al-Kautsar</p>
                </div>

                <div class="w-full sm:w-72">
                    <div class="relative">
                        <input type="text"
                               id="searchGuruInput"
                               onkeyup="filterGuruTable()"
                               placeholder="Cari nama guru, NIP, atau jabatan..."
                               class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left" id="guruTable">
                    <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">No</th>
                            <th class="px-6 py-3.5">Nama Tenaga Pendidik</th>
                            <th class="px-6 py-3.5">NIP</th>
                            <th class="px-6 py-3.5">Jenis Kelamin</th>
                            <th class="px-6 py-3.5">Jabatan / Amanah</th>
                            <th class="px-6 py-3.5">Kontak</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-sm">
                        @forelse ($gurus as $guru)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 text-xs font-semibold text-slate-500">
                                    {{ $loop->iteration + (($gurus->currentPage() - 1) * $gurus->perPage()) }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white font-bold flex items-center justify-center flex-shrink-0 shadow-xs">
                                            {{ strtoupper(substr($guru->nama_lengkap, 0, 1)) }}
                                        </div>
                                        <div>
                                            <span class="font-bold text-slate-800 block leading-tight">
                                                {{ $guru->nama_lengkap }}
                                            </span>
                                            <span class="text-xs text-slate-400">
                                                {{ $guru->email ?? 'Belum ada email' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-xs font-mono font-medium text-slate-600">
                                    {{ $guru->nip ?? '-' }}
                                </td>

                                <td class="px-6 py-4 text-xs text-slate-600">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg {{ $guru->jenis_kelamin === 'L' ? 'bg-blue-50 text-blue-700' : 'bg-pink-50 text-pink-700' }} font-semibold text-xs">
                                        {{ $guru->jenis_kelamin === 'L' ? 'Laki-laki (Ustadz)' : 'Perempuan (Ustadzah)' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <span class="inline-block px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-100">
                                        {{ $guru->jabatan }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-xs text-slate-600">
                                    {{ $guru->no_telepon ?? '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $guru->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $guru->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $guru->is_active ? 'Aktif' : 'Non-aktif' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('gurus.edit', $guru) }}"
                                           class="p-2 rounded-lg text-emerald-700 bg-emerald-50 hover:bg-emerald-100 transition"
                                           title="Edit Guru">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                            </svg>
                                        </a>

                                        <form action="{{ route('gurus.destroy', $guru) }}"
                                              method="POST"
                                              class="inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus data guru ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-2 rounded-lg text-rose-600 bg-rose-50 hover:bg-rose-100 transition"
                                                    title="Hapus Guru">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    <div class="text-4xl mb-2">👨‍🏫</div>
                                    <p class="font-bold text-slate-700">Belum ada data guru</p>
                                    <p class="text-xs text-slate-400 mt-1">Silakan klik tombol Tambah Guru Baru di atas</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($gurus->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $gurus->links() }}
                </div>
            @endif
        </div>

    </div>

    <script>
        function filterGuruTable() {
            const input = document.getElementById('searchGuruInput').value.toLowerCase();
            const rows = document.querySelectorAll('#guruTable tbody tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        }
    </script>
</x-app-layout>
