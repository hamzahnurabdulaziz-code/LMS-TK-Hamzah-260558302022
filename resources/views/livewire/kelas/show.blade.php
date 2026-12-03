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
                        <tr wire:key="kelas-siswa-{{ $s->id }}" class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-5 font-mono text-[11px] text-slate-400">{{ $idx + 1 }}</td>
                            <td class="py-3.5 px-5 font-mono text-[11px] font-bold text-slate-700">{{ $s->nis }}</td>
                            <td class="py-3.5 px-5">
                                <a href="{{ route('siswa.show', $s) }}" class="font-bold text-slate-800 hover:text-emerald-700 transition">
                                    {{ $s->nama_lengkap }}
                                </a>
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $s->jenis_kelamin === 'L' ? 'bg-blue-50 text-blue-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $s->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-slate-500">
                                {{ $s->nama_ayah ?? ($s->nama_ibu ?? '-') }}
                            </td>
                            <td class="py-3.5 px-5">
                                <x-badges.status :status="$s->status" />
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('siswa.show', $s) }}" aria-label="Lihat detail {{ $s->nama_lengkap }}" class="p-1 rounded text-slate-400 hover:text-emerald-600 transition" title="Lihat">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ route('siswa.edit', $s) }}" aria-label="Edit data {{ $s->nama_lengkap }}" class="p-1 rounded text-slate-400 hover:text-amber-600 transition" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                Belum ada santri di rombongan belajar ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
