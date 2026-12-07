<div class="max-w-3xl mx-auto">
    <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('kegiatan.store') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Pelajaran / Kegiatan <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan') }}" wire:model="namaKegiatan" required
                       placeholder="Contoh: Praktik Shalat Dhuha Berjamaah & Doa Sesudahnya"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                @error('nama_kegiatan') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kategori Capaian <span class="text-rose-500">*</span></label>
                    <select name="kategori_kegiatan_id" wire:model="kategoriKegiatanId" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($kategoris as $kat)
                            <option wire:key="kegiatan-create-kat-{{ $kat->id }}" value="{{ $kat->id }}" {{ old('kategori_kegiatan_id') == $kat->id ? 'selected' : '' }}>{{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                    @error('kategori_kegiatan_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Rombel Kelas <span class="text-rose-500">*</span></label>
                    <select name="kelas_id" wire:model="kelasId" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelasList as $k)
                            <option wire:key="kegiatan-create-kelas-{{ $k->id }}" value="{{ $k->id }}" {{ old('kelas_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                    @if($kelasList->isEmpty())
                        <div class="mt-2 p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 space-y-1.5">
                            <p class="font-bold">Belum ada kelas aktif yang tersedia.</p>
                            @can('create', \App\Models\Kelas::class)
                                <a href="{{ route('kelas.index') }}" class="inline-flex items-center gap-1 font-bold text-emerald-700 hover:underline">
                                    Kelola / Tambah Data Kelas →
                                </a>
                            @else
                                <p>Hubungi Administrator sekolah untuk menugaskan Anda sebagai wali/pengampu kelas.</p>
                            @endcan
                        </div>
                    @endif
                    @error('kelas_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    @error('kelasId') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tahun Ajaran <span class="text-rose-500">*</span></label>
                    <select name="tahun_ajaran_id" wire:model="tahunAjaranId" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @foreach($tahunAjarans as $ta)
                            <option wire:key="kegiatan-create-ta-{{ $ta->id }}" value="{{ $ta->id }}" {{ (old('tahun_ajaran_id', $taAktif?->id) == $ta->id) ? 'selected' : '' }}>{{ $ta->nama }}</option>
                        @endforeach
                    </select>
                    @error('tahun_ajaran_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Semester <span class="text-rose-500">*</span></label>
                    <select name="semester" wire:model="semester" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <option value="1">Semester 1 (Ganjil)</option>
                        <option value="2">Semester 2 (Genap)</option>
                    </select>
                    @error('semester') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status <span class="text-rose-500">*</span></label>
                    <select name="status" wire:model="status" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                    @error('status') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Deskripsi Pelaksanaan</label>
                <textarea name="deskripsi" wire:model="deskripsi" rows="3" placeholder="Jelaskan ringkas metode pengajaran atau pelaksanaan kegiatan..."
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('deskripsi') }}</textarea>
                @error('deskripsi') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Indikator Penilaian Perkembangan</label>
                <textarea name="indikator_penilaian" wire:model="indikatorPenilaian" rows="3" placeholder="Kriteria capaian yang diamati (misal: santri mampu melafalkan bacaan rukuk dan sujud secara mandiri)"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('indikator_penilaian') }}</textarea>
                @error('indikator_penilaian') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('kegiatan.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition">Batal</a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm">Simpan Kegiatan</button>
            </div>
        </form>
    </div>
</div>
