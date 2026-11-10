<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Edit Tahun Ajaran
            </h2>
            <p class="text-xs text-slate-500">Perbarui periode tahun ajaran {{ $tahunAjaran->nama }}</p>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
            <form method="POST" action="{{ route('tahun-ajaran.update', $tahunAjaran) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Tahun Ajaran <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama', $tahunAjaran->nama) }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    @error('nama') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $tahunAjaran->tanggal_mulai?->toDateString()) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $tahunAjaran->tanggal_selesai?->toDateString()) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status <span class="text-rose-500">*</span></label>
                    <select name="status" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        <option value="aktif" {{ $tahunAjaran->status === 'aktif' ? 'selected' : '' }}>Aktif (Tahun Berjalan)</option>
                        <option value="mendatang" {{ $tahunAjaran->status === 'mendatang' ? 'selected' : '' }}>Mendatang (Persiapan)</option>
                        <option value="arsip" {{ $tahunAjaran->status === 'arsip' ? 'selected' : '' }}>Arsip (Tahun Lalu)</option>
                    </select>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('tahun-ajaran.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition">Batal</a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm">Perbarui Tahun Ajaran</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
