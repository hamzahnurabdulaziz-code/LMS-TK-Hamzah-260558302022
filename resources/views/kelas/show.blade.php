<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('kelas.index') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Rombel {{ $kelas->nama_kelas }}
                </h2>
                <p class="text-xs text-slate-500">Tahun Ajaran {{ $kelas->tahun_ajaran }} • Wali Kelas: {{ $kelas->waliKelas->nama_lengkap ?? 'Belum Ditugaskan' }}</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- HEADER INFO CARD -->
        <div class="p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-2xl font-bold">
                    🏫
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-800">{{ $kelas->nama_kelas }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $kelas->deskripsi ?? 'Rombongan belajar TKIT Al-Kautsar.' }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('absensi.index', ['kelas_id' => $kelas->id]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Presensi Rombel Ini</span>
                </a>
            </div>
        </div>

        <!-- SISWA LIST TABLE -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <h4 class="text-sm font-bold text-slate-800">
                    Daftar Santri Bimbingan ({{ $kelas->siswas->count() }} Santri)
                </h4>
                <a href="{{ route('siswa.create') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                    + Daftarkan Siswa ke Kelas Ini
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[11px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-5">No</th>
                            <th class="py-3 px-5">NIS</th>
                            <th class="py-3 px-5">Nama Santri</th>
                            <th class="py-3 px-5">Jenis Kelamin</th>
                            <th class="py-3 px-5">Orang Tua / Wali</th>
                            <th class="py-3 px-5">Status</th>
                            <th class="py-3 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($kelas->siswas as $idx => $s)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-5 font-bold text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-3.5 px-5 font-semibold text-slate-700">{{ $s->nis }}</td>
                                <td class="py-3.5 px-5">
                                    <div class="font-bold text-slate-800">{{ $s->nama_lengkap }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $s->tempat_lahir }}, {{ $s->tanggal_lahir ? $s->tanggal_lahir->format('d/m/Y') : '-' }}</div>
                                </td>
                                <td class="py-3.5 px-5">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $s->jenis_kelamin === 'L' ? 'bg-blue-50 text-blue-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $s->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5">
                                    <div class="font-medium text-slate-700">{{ $s->nama_ayah ?? $s->nama_ibu ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $s->no_telepon_orang_tua ?? '-' }}</div>
                                </td>
                                <td class="py-3.5 px-5">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        {{ ucfirst($s->status) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('perkembangan.create', ['siswa_id' => $s->id]) }}"
                                           class="px-2.5 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold transition"
                                           title="Tambah Observasi">
                                            + Observasi
                                        </a>
                                        <a href="{{ route('siswa.edit', $s) }}"
                                           class="p-1 rounded-lg text-slate-400 hover:text-emerald-600 transition"
                                           title="Edit Siswa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    Belum ada data siswa di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
