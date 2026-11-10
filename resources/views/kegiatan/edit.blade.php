<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Edit Pelajaran & Kegiatan TK
            </h2>
            <p class="text-xs text-slate-500">Perbarui rincian kegiatan {{ $kegiatan->nama_kegiatan }}</p>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
            <form method="POST" action="{{ route('kegiatan.update', $kegiatan) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Pelajaran / Kegiatan <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan', $kegiatan->nama_kegiatan) }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                    @error('nama_kegiatan') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kategori Capaian <span class="text-rose-500">*</span></label>
                        <select name="kategori_kegiatan_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat->id }}" {{ old('kategori_kegiatan_id', $kegiatan->kategori_kegiatan_id) == $kat->id ? 'selected' : '' }}>{{ $kat->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Rombel Kelas <span class="text-rose-500">*</span></label>
                        <select name="kelas_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" {{ old('kelas_id', $kegiatan->kelas_id) == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tahun Ajaran <span class="text-rose-500">*</span></label>
                        <select name="tahun_ajaran_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                            @foreach($tahunAjarans as $ta)
                                <option value="{{ $ta->id }}" {{ old('tahun_ajaran_id', $kegiatan->tahun_ajaran_id) == $ta->id ? 'selected' : '' }}>{{ $ta->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Semester <span class="text-rose-500">*</span></label>
                        <select name="semester" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                            <option value="1" {{ old('semester', $kegiatan->semester) == '1' ? 'selected' : '' }}>Semester 1 (Ganjil)</option>
                            <option value="2" {{ old('semester', $kegiatan->semester) == '2' ? 'selected' : '' }}>Semester 2 (Genap)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status <span class="text-rose-500">*</span></label>
                        <select name="status" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                            <option value="aktif" {{ $kegiatan->status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ $kegiatan->status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Deskripsi Pelaksanaan</label>
                    <textarea name="deskripsi" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('deskripsi', $kegiatan->deskripsi) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Indikator Penilaian Perkembangan</label>
                    <textarea name="indikator_penilaian" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('indikator_penilaian', $kegiatan->indikator_penilaian) }}</textarea>
                </div>

                <div class="pt-4 flex items-center justify-between border-t border-slate-100">
                    <form method="POST" action="{{ route('kegiatan.destroy', $kegiatan) }}" onsubmit="return confirm('Arsipkan atau hapus kegiatan ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 text-xs font-bold hover:underline">Hapus / Arsipkan</button>
                    </form>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('kegiatan.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition">Batal</a>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm">Perbarui Kegiatan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
