<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('perkembangan.update', $perkembangan) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Pilih Santri -->
                <div>
                    <label for="siswa_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Santri / Siswa <span class="text-rose-500">*</span>
                    </label>
                    <select id="siswa_id"
                            name="siswa_id"
                            wire:model="siswaId"
                            required
                            class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        @foreach($siswas as $s)
                            <option wire:key="perkembangan-edit-siswa-{{ $s->id }}" value="{{ $s->id }}" {{ old('siswa_id', $siswaId) == $s->id ? 'selected' : '' }}>
                                {{ $s->nama_lengkap }} (NIS: {{ $s->nis }})
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('siswa_id')" class="mt-1 text-xs text-rose-600" />
                </div>

                <!-- Tanggal Observasi -->
                <div>
                    <label for="tanggal" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tanggal Observasi <span class="text-rose-500">*</span>
                    </label>
                    <input id="tanggal"
                           type="date"
                           name="tanggal"
                           value="{{ old('tanggal', $tanggal) }}"
                           wire:model="tanggal"
                           required
                           class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <x-input-error :messages="$errors->get('tanggal')" class="mt-1 text-xs text-rose-600" />
                </div>

                <!-- Aspek Perkembangan -->
                <div>
                    <label for="aspek_perkembangan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Aspek Perkembangan <span class="text-rose-500">*</span>
                    </label>
                    <select id="aspek_perkembangan"
                            name="aspek_perkembangan"
                            wire:model="aspekPerkembangan"
                            required
                            class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        @foreach($aspekList as $asp)
                            <option wire:key="perkembangan-edit-aspek-{{ Str::slug($asp) }}" value="{{ $asp }}" {{ old('aspek_perkembangan', $aspekPerkembangan) == $asp ? 'selected' : '' }}>
                                {{ $asp }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('aspek_perkembangan')" class="mt-1 text-xs text-rose-600" />
                </div>

                <!-- Guru Pengamat -->
                <div>
                    <label for="guru_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Guru / Ustadzah Pengamat
                    </label>
                    <select id="guru_id"
                            name="guru_id"
                            wire:model="guruId"
                            class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="">-- Otomatis Guru Login --</option>
                        @foreach($gurus as $g)
                            <option wire:key="perkembangan-edit-guru-{{ $g->id }}" value="{{ $g->id }}" {{ old('guru_id', $guruId) == $g->id ? 'selected' : '' }}>
                                {{ $g->nama_lengkap }} ({{ $g->jabatan }})
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('guru_id')" class="mt-1 text-xs text-rose-600" />
                </div>
            </div>

            <!-- Catatan Observasi Guru -->
            <div>
                <label for="catatan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan Observasi Perkembangan <span class="text-rose-500">*</span>
                </label>
                <textarea id="catatan"
                          name="catatan"
                          wire:model="catatan"
                          rows="4"
                          required
                          class="w-full text-xs rounded-xl border border-slate-300 p-3.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">{{ old('catatan', $catatan) }}</textarea>
                <x-input-error :messages="$errors->get('catatan')" class="mt-1 text-xs text-rose-600" />
            </div>

            <!-- Rekomendasi untuk Orang Tua -->
            <div>
                <label for="rekomendasi" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Rekomendasi / Saran Tindak Lanjut untuk Orang Tua
                </label>
                <textarea id="rekomendasi"
                          name="rekomendasi"
                          wire:model="rekomendasi"
                          rows="3"
                          class="w-full text-xs rounded-xl border border-slate-300 p-3.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">{{ old('rekomendasi', $rekomendasi) }}</textarea>
                <x-input-error :messages="$errors->get('rekomendasi')" class="mt-1 text-xs text-rose-600" />
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('perkembangan.index') }}"
                   class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition">
                    Perbarui Catatan Observasi
                </button>
            </div>
        </form>
    </div>
</div>
