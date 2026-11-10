<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Koreksi Penilaian Santri
            </h2>
            <p class="text-xs text-slate-500">Santri: {{ $penilaian->siswa?->nama_lengkap }} | Kegiatan: {{ $penilaian->kegiatan?->nama_kegiatan }}</p>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
            <form method="POST" action="{{ route('penilaian.update', $penilaian) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Penilaian <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_penilaian" value="{{ old('tanggal_penilaian', $penilaian->tanggal_penilaian->toDateString()) }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Skala Capaian Perkembangan <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $penilaian->skala_capaian === 'BB' ? 'border-amber-400 bg-amber-50' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="skala_capaian" value="BB" {{ $penilaian->skala_capaian === 'BB' ? 'checked' : '' }} class="mb-1">
                            <span class="block text-xs font-extrabold text-amber-800">BB</span>
                            <span class="text-[10px] text-slate-500">Belum Berkembang</span>
                        </label>
                        <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $penilaian->skala_capaian === 'MB' ? 'border-sky-400 bg-sky-50' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="skala_capaian" value="MB" {{ $penilaian->skala_capaian === 'MB' ? 'checked' : '' }} class="mb-1">
                            <span class="block text-xs font-extrabold text-sky-800">MB</span>
                            <span class="text-[10px] text-slate-500">Mulai Berkembang</span>
                        </label>
                        <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $penilaian->skala_capaian === 'BSH' ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="skala_capaian" value="BSH" {{ $penilaian->skala_capaian === 'BSH' ? 'checked' : '' }} class="mb-1">
                            <span class="block text-xs font-extrabold text-emerald-800">BSH</span>
                            <span class="text-[10px] text-slate-500">Sesuai Harapan</span>
                        </label>
                        <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $penilaian->skala_capaian === 'BSB' ? 'border-purple-400 bg-purple-50' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="skala_capaian" value="BSB" {{ $penilaian->skala_capaian === 'BSB' ? 'checked' : '' }} class="mb-1">
                            <span class="block text-xs font-extrabold text-purple-800">BSB</span>
                            <span class="text-[10px] text-slate-500">Sangat Baik</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Catatan Observasi Guru</label>
                    <textarea name="catatan_guru" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('catatan_guru', $penilaian->catatan_guru) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status <span class="text-rose-500">*</span></label>
                    <select name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <option value="final" {{ $penilaian->status === 'final' ? 'selected' : '' }}>Final</option>
                        <option value="draft" {{ $penilaian->status === 'draft' ? 'selected' : '' }}>Draft</option>
                    </select>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('penilaian.riwayat', ['siswa_id' => $penilaian->siswa_id]) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition">Batal</a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
