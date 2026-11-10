<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Rombongan Belajar (Data Kelas)
                </h2>
                <p class="text-xs text-slate-500">Daftar kelas TK-A & TK-B, wali kelas, serta santri bimbingan</p>
            </div>

            <!-- Quick Add Kelas Button -->
            <button type="button"
                    onclick="document.getElementById('modalTambahKelas').classList.remove('hidden')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>+ Tambah Kelas</span>
            </button>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- GRID DAFTAR KELAS -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($kelasList as $k)
                <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-emerald-300 hover:shadow-md transition">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                                🏫
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-800">
                                    {{ $k->nama_kelas }}
                                </h3>
                                <p class="text-xs text-slate-400 font-medium">
                                    Tahun Ajaran: <span class="text-emerald-700 font-bold">{{ $k->tahun_ajaran }}</span>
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

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <a href="{{ route('kelas.show', $k) }}"
                           class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                            <span>Lihat Daftar Santri</span>
                            <span>→</span>
                        </a>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('absensi.index', ['kelas_id' => $k->id]) }}"
                               class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold border border-emerald-200 transition">
                                Presensi
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-2 p-12 text-center rounded-2xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                    Belum ada data kelas yang terdaftar.
                </div>
            @endforelse
        </div>

    </div>

    <!-- MODAL TAMBAH KELAS -->
    <div id="modalTambahKelas" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <h3 class="text-base font-bold text-slate-800">Tambah Rombel / Kelas Baru</h3>
                <button type="button" onclick="document.getElementById('modalTambahKelas').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <form method="POST" action="{{ route('kelas.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Nama Kelas</label>
                    <input type="text" name="nama_kelas" required placeholder="Contoh: TK-A Ar-Rahman" class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Tahun Ajaran</label>
                    <input type="text" name="tahun_ajaran" value="2026/2027" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Wali Kelas</label>
                    <select name="wali_kelas_id" class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                        <option value="">-- Pilih Guru Wali Kelas --</option>
                        @foreach($gurus as $g)
                            <option value="{{ $g->id }}">{{ $g->nama_lengkap }} ({{ $g->jabatan }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Deskripsi</label>
                    <textarea name="deskripsi" rows="2" class="w-full text-xs rounded-xl border border-slate-300 p-2.5" placeholder="Karakteristik rombel..."></textarea>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modalTambahKelas').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan Kelas</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
