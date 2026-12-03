<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/90 overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-emerald-800 to-teal-800 text-white">
            <h3 class="text-xl font-bold">Tambah Rombongan Belajar / Kelas Baru</h3>
            <p class="text-emerald-100/90 text-sm mt-0.5">Tentukan nama rombel, tahun ajaran aktif, dan wali kelas pengampu.</p>
        </div>

        <div class="p-6 sm:p-8">
            <form wire:submit.prevent="save" action="{{ route('kelas.store') }}" method="POST">
                @csrf

                <div class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Nama Kelas / Rombel <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model="nama_kelas" name="nama_kelas" value="{{ old('nama_kelas') }}" required
                               placeholder="Contoh: TK-A Abu Bakar"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nama_kelas') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Tahun Ajaran
                        </label>
                        <select wire:model="tahun_ajaran_id" name="tahun_ajaran_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="">-- Pilih Tahun Ajaran --</option>
                            @foreach($tahunAjarans as $ta)
                                <option wire:key="kelas-create-ta-{{ $ta->id }}" value="{{ $ta->id }}">
                                    {{ $ta->nama }} ({{ ucfirst($ta->status) }})
                                </option>
                            @endforeach
                        </select>
                        @error('tahun_ajaran_id') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Wali Kelas Pengampu
                        </label>
                        <select wire:model="wali_kelas_id" name="wali_kelas_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="">-- Belum Ditugaskan --</option>
                            @foreach($gurus as $guru)
                                <option wire:key="kelas-create-guru-{{ $guru->id }}" value="{{ $guru->id }}">
                                    {{ $guru->nama_lengkap }} ({{ $guru->nip ?? 'Tanpa NIP' }})
                                </option>
                            @endforeach
                        </select>
                        @error('wali_kelas_id') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Deskripsi / Catatan Tambahan
                        </label>
                        <textarea wire:model="deskripsi" name="deskripsi" rows="3"
                                  placeholder="Keterangan tambahan rombongan belajar..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-8 pt-5 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('kelas.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition disabled:opacity-60">
                        <span wire:loading.remove wire:target="save">Simpan Rombel / Kelas</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
