<div class="max-w-2xl mx-auto">
    <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('tahun-ajaran.update', $tahunAjaran) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="ta_nama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Tahun Ajaran <span class="text-rose-500">*</span></label>
                <input id="ta_nama" type="text" name="nama" value="{{ old('nama', $nama) }}" wire:model="nama" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                @error('nama') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ta_mulai" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Mulai</label>
                    <input id="ta_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $tanggalMulai) }}" wire:model="tanggalMulai"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    @error('tanggal_mulai') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    @error('tanggalMulai') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="ta_selesai" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Selesai</label>
                    <input id="ta_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $tanggalSelesai) }}" wire:model="tanggalSelesai"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    @error('tanggal_selesai') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    @error('tanggalSelesai') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label for="ta_status" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status <span class="text-rose-500">*</span></label>
                <select id="ta_status" name="status" wire:model="status" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    <option value="aktif">Aktif (Tahun Berjalan)</option>
                    <option value="mendatang">Mendatang (Persiapan)</option>
                    <option value="arsip">Arsip (Tahun Lalu)</option>
                </select>
                @error('status') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('tahun-ajaran.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition">Batal</a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm">Perbarui Tahun Ajaran</button>
            </div>
        </form>
    </div>
</div>
