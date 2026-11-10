<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('pengumuman.index') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Buat Pengumuman Baru
                </h2>
                <p class="text-xs text-slate-500">Publikasikan informasi akademik atau kegiatan sekolah</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs">
            
            <form method="POST" action="{{ route('pengumuman.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="judul" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Judul Pengumuman <span class="text-rose-500">*</span>
                    </label>
                    <input id="judul"
                           type="text"
                           name="judul"
                           value="{{ old('judul') }}"
                           required
                           placeholder="Contoh: Pemberitahuan Kegiatan Outing Class Semester Ganjil"
                           class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
                    <x-input-error :messages="$errors->get('judul')" class="mt-1 text-xs text-rose-600" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="kategori" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kategori Pengumuman <span class="text-rose-500">*</span>
                        </label>
                        <select id="kategori"
                                name="kategori"
                                required
                                class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
                            <option value="Umum" {{ old('kategori') == 'Umum' ? 'selected' : '' }}>Umum</option>
                            <option value="Akademik" {{ old('kategori') == 'Akademik' ? 'selected' : '' }}>Akademik</option>
                            <option value="Kegiatan" {{ old('kategori') == 'Kegiatan' ? 'selected' : '' }}>Kegiatan</option>
                            <option value="Parenting" {{ old('kategori') == 'Parenting' ? 'selected' : '' }}>Parenting & Wali Murid</option>
                        </select>
                    </div>

                    <div>
                        <label for="tanggal_publish" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Tanggal Publikasi <span class="text-rose-500">*</span>
                        </label>
                        <input id="tanggal_publish"
                               type="date"
                               name="tanggal_publish"
                               value="{{ old('tanggal_publish', date('Y-m-d')) }}"
                               required
                               class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>

                <div>
                    <label for="isi" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Isi Pengumuman <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="isi"
                              name="isi"
                              rows="6"
                              required
                              placeholder="Tuliskan isi surat edaran atau pengumuman secara rinci..."
                              class="w-full text-xs rounded-xl border border-slate-300 p-3.5 focus:ring-2 focus:ring-emerald-500">{{ old('isi') }}</textarea>
                    <x-input-error :messages="$errors->get('isi')" class="mt-1 text-xs text-rose-600" />
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('pengumuman.index') }}"
                       class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition">
                        Publikasikan Pengumuman
                    </button>
                </div>

            </form>

        </div>
    </div>
</x-app-layout>
