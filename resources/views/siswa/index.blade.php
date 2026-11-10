<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                        Peserta Didik
                    </span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-medium text-slate-500">Santri TKIT Al-Kautsar</span>
                </div>
                <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight flex items-center gap-2.5">
                    Data Peserta Didik (Siswa)
                </h2>
            </div>

            <a href="{{ route('siswa.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-sm hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/25 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Santri Baru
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

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Santri</p>
                    <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $siswas->total() }} Siswa</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl font-bold">
                    🧒
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Status Aktif</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">
                        {{ \App\Models\Siswa::where('status', 'aktif')->count() }} Santri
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
                        <span class="text-emerald-700">{{ \App\Models\Siswa::where('kelas', 'like', '%TK-A%')->count() }} TK-A</span>
                        <span class="text-slate-300 mx-1">•</span>
                        <span class="text-teal-700">{{ \App\Models\Siswa::where('kelas', 'like', '%TK-B%')->count() }} TK-B</span>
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
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-800">Daftar Santri & Peserta Didik</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola data identitas, kelas, dan kontak orang tua siswa</p>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative w-full sm:w-64">
                        <input type="text"
                               id="searchSiswaInput"
                               onkeyup="filterSiswaTable()"
                               placeholder="Cari nama, NIS, kelas..."
                               class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left" id="siswaTable">
                    <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">No</th>
                            <th class="px-6 py-3.5">NIS</th>
                            <th class="px-6 py-3.5">Nama Santri</th>
                            <th class="px-6 py-3.5">Rombel / Kelas</th>
                            <th class="px-6 py-3.5">Jenis Kelamin</th>
                            <th class="px-6 py-3.5">Orang Tua / Wali</th>
                            <th class="px-6 py-3.5">Kontak Ortu</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-sm">
                        @forelse ($siswas as $siswa)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 text-xs font-semibold text-slate-500">
                                    {{ $loop->iteration + (($siswas->currentPage() - 1) * $siswas->perPage()) }}
                                </td>

                                <td class="px-6 py-4 text-xs font-mono font-bold text-emerald-800">
                                    {{ $siswa->nis }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl {{ $siswa->jenis_kelamin === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700' }} font-bold flex items-center justify-center flex-shrink-0 shadow-xs">
                                            {{ strtoupper(substr($siswa->nama_lengkap, 0, 1)) }}
                                        </div>
                                        <div>
                                            <span class="font-bold text-slate-800 block leading-tight">
                                                {{ $siswa->nama_lengkap }}
                                            </span>
                                            <span class="text-xs text-slate-400">
                                                T.A. {{ $siswa->tahun_ajaran ?? '2026/2027' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold {{ str_contains($siswa->kelas ?? '', 'TK-A') ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-teal-50 text-teal-800 border border-teal-200' }}">
                                        {{ $siswa->kelas ?? '-' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-xs text-slate-600">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs {{ $siswa->jenis_kelamin === 'L' ? 'text-blue-700 bg-blue-50' : 'text-pink-700 bg-pink-50' }}">
                                        {{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-xs text-slate-700">
                                    <span class="font-semibold">{{ $siswa->nama_ayah ?? $siswa->nama_ibu ?? '-' }}</span>
                                    @if($siswa->nama_ayah && $siswa->nama_ibu)
                                        <span class="text-slate-400 block text-[11px]">Ibu: {{ $siswa->nama_ibu }}</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-xs font-mono text-slate-600">
                                    {{ $siswa->no_telepon_orang_tua ?? '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $siswa->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $siswa->status === 'aktif' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ ucfirst($siswa->status) }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('siswa.edit', $siswa) }}"
                                           class="p-2 rounded-lg text-amber-700 bg-amber-50 hover:bg-amber-100 transition"
                                           title="Edit Siswa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                            </svg>
                                        </a>

                                        <form action="{{ route('siswa.destroy', $siswa) }}"
                                              method="POST"
                                              class="inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus data santri ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-2 rounded-lg text-rose-600 bg-rose-50 hover:bg-rose-100 transition"
                                                    title="Hapus Siswa">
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
                                <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                    <div class="text-4xl mb-2">🧒</div>
                                    <p class="font-bold text-slate-700">Belum ada data siswa</p>
                                    <p class="text-xs text-slate-400 mt-1">Silakan klik tombol Tambah Santri Baru di atas</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($siswas->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $siswas->links() }}
                </div>
            @endif
        </div>

    </div>

    <script>
        function filterSiswaTable() {
            const input = document.getElementById('searchSiswaInput').value.toLowerCase();
            const rows = document.querySelectorAll('#siswaTable tbody tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        }
    </script>
</x-app-layout>
