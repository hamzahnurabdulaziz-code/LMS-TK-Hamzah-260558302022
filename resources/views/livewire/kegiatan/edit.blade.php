<div class="max-w-3xl mx-auto">
    <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('kegiatan.update', $kegiatan) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Pelajaran / Kegiatan <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan', $kegiatan->nama_kegiatan) }}" wire:model="namaKegiatan" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                @error('nama_kegiatan') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kategori Capaian <span class="text-rose-500">*</span></label>
                    <select name="kategori_kegiatan_id" wire:model="kategoriKegiatanId" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @foreach($kategoris as $kat)
                            <option wire:key="kegiatan-edit-kat-{{ $kat->id }}" value="{{ $kat->id }}" {{ old('kategori_kegiatan_id', $kegiatan->kategori_kegiatan_id) == $kat->id ? 'selected' : '' }}>{{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Rombel Kelas <span class="text-rose-500">*</span></label>
                    <select name="kelas_id" wire:model="kelasId" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @foreach($kelasList as $k)
                            <option wire:key="kegiatan-edit-kelas-{{ $k->id }}" value="{{ $k->id }}" {{ old('kelas_id', $kegiatan->kelas_id) == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tahun Ajaran <span class="text-rose-500">*</span></label>
                    <select name="tahun_ajaran_id" wire:model="tahunAjaranId" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @foreach($tahunAjarans as $ta)
                            <option wire:key="kegiatan-edit-ta-{{ $ta->id }}" value="{{ $ta->id }}" {{ old('tahun_ajaran_id', $kegiatan->tahun_ajaran_id) == $ta->id ? 'selected' : '' }}>{{ $ta->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Semester <span class="text-rose-500">*</span></label>
                    <select name="semester" wire:model="semester" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <option value="1">Semester 1 (Ganjil)</option>
                        <option value="2">Semester 2 (Genap)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status <span class="text-rose-500">*</span></label>
                    <select name="status" wire:model="status" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Deskripsi Pelaksanaan</label>
                <textarea name="deskripsi" wire:model="deskripsi" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('deskripsi', $kegiatan->deskripsi) }}</textarea>
                @error('deskripsi') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="indikator_penilaian" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Indikator Penilaian Perkembangan</label>
                <textarea id="indikator_penilaian" name="indikator_penilaian" wire:model="indikatorPenilaian" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('indikator_penilaian', $kegiatan->indikator_penilaian) }}</textarea>
                @error('indikator_penilaian') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                @error('indikatorPenilaian') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="pt-4 flex items-center justify-between border-t border-slate-100">
                @can('delete', $kegiatan)
                    <a href="{{ route('kegiatan.destroy', $kegiatan) }}"
                       onclick="event.preventDefault(); if (confirm('Arsipkan atau hapus kegiatan ini?')) { document.getElementById('delete-kegiatan-form-{{ $kegiatan->id }}').submit(); }"
                       class="text-rose-600 text-xs font-bold hover:underline">Hapus / Arsipkan</a>
                @else
                    <span></span>
                @endcan

                <div class="flex items-center gap-3">
                    <a href="{{ route('kegiatan.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition">Batal</a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm">Perbarui Kegiatan</button>
                </div>
            </div>
        </form>

        <form id="delete-kegiatan-form-{{ $kegiatan->id }}" method="POST" action="{{ route('kegiatan.destroy', $kegiatan) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>
