<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('perkembangan.index') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Catat Observasi Perkembangan Siswa
                </h2>
                <p class="text-xs text-slate-500">Dokumentasikan pencapaian dan perilaku anak usia dini</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs">
            
            <form method="POST" action="{{ route('perkembangan.store') }}" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    
                    <!-- Pilih Santri -->
                    <div>
                        <label for="siswa_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Nama Santri / Siswa <span class="text-rose-500">*</span>
                        </label>
                        <select id="siswa_id"
                                name="siswa_id"
                                required
                                class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">-- Pilih Santri --</option>
                            @foreach($siswas as $s)
                                <option value="{{ $s->id }}" {{ (old('siswa_id', $selectedSiswaId) == $s->id) ? 'selected' : '' }}>
                                    {{ $s->nama_lengkap }} (NIS: {{ $s->nis }}) - {{ $s->kelasModel->nama_kelas ?? $s->kelas }}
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
                               value="{{ old('tanggal', date('Y-m-d')) }}"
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
                                required
                                class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">-- Pilih Aspek --</option>
                            @foreach($aspekList as $asp)
                                <option value="{{ $asp }}" {{ old('aspek_perkembangan') == $asp ? 'selected' : '' }}>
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
                                class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="">-- Otomatis Guru Login --</option>
                            @foreach($gurus as $g)
                                <option value="{{ $g->id }}" {{ old('guru_id') == $g->id ? 'selected' : '' }}>
                                    {{ $g->nama_lengkap }} ({{ $g->jabatan }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('guru_id')" class="mt-1 text-xs text-rose-600" />
                    </div>

                </div>

                <!-- AI Quick Assist Panel -->
                <div class="rounded-2xl bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="text-base">✨</span>
                            <span class="text-xs font-bold text-amber-900">Bantuan AI Asisten Perkembangan</span>
                        </div>
                        <a href="{{ route('ai-asisten.index') }}" target="_blank" class="text-[11px] font-bold text-amber-700 hover:underline">
                            Buka AI Generator Lengkap ↗
                        </a>
                    </div>
                    <p class="text-xs text-amber-800 leading-relaxed">
                        Tulis poin-poin kasar perkembangan anak di kotak catatan di bawah, lalu klik tombol <strong>"Rapikan Catatan dengan AI"</strong> untuk mengubahnya menjadi kalimat pedagogis islami yang tertata rapi.
                    </p>
                    <div class="mt-2.5 flex items-center gap-2">
                        <button type="button"
                                onclick="rapikanDenganAI()"
                                id="btnAiQuick"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-bold transition shadow-xs">
                            <span>✨</span>
                            <span id="btnAiText">Rapikan Catatan dengan AI</span>
                        </button>
                    </div>
                </div>

                <!-- Catatan Observasi Guru -->
                <div>
                    <label for="catatan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Catatan Observasi Perkembangan <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="catatan"
                              name="catatan"
                              rows="4"
                              required
                              placeholder="Tuliskan hasil pengamatan guru mengenai pencapaian belajar atau perilaku anak..."
                              class="w-full text-xs rounded-xl border border-slate-300 p-3.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">{{ old('catatan') }}</textarea>
                    <x-input-error :messages="$errors->get('catatan')" class="mt-1 text-xs text-rose-600" />
                </div>

                <!-- Rekomendasi untuk Orang Tua -->
                <div>
                    <label for="rekomendasi" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Rekomendasi / Saran Tindak Lanjut untuk Orang Tua
                    </label>
                    <textarea id="rekomendasi"
                              name="rekomendasi"
                              rows="3"
                              placeholder="Saran aktivitas atau pembiasaan yang dapat dilakukan ayah dan bunda di rumah..."
                              class="w-full text-xs rounded-xl border border-slate-300 p-3.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">{{ old('rekomendasi') }}</textarea>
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
                        Simpan Catatan Observasi
                    </button>
                </div>

            </form>

        </div>
    </div>

    <script>
        async function rapikanDenganAI() {
            const siswaId = document.getElementById('siswa_id').value;
            const aspek = document.getElementById('aspek_perkembangan').value;
            const catatan = document.getElementById('catatan').value.trim();

            if (!siswaId) {
                alert('Silakan pilih nama santri terlebih dahulu.');
                return;
            }
            if (!aspek) {
                alert('Silakan pilih aspek perkembangan terlebih dahulu.');
                return;
            }
            if (!catatan || catatan.length < 3) {
                alert('Silakan tulis draf atau poin catatan singkat terlebih dahulu (misal: "hafal surat an-nas lancar tapi masih agak malu").');
                return;
            }

            const btn = document.getElementById('btnAiQuick');
            const btnText = document.getElementById('btnAiText');
            btn.disabled = true;
            btnText.innerText = 'AI sedang merapikan...';

            try {
                const response = await fetch("{{ route('ai-asisten.generate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        siswa_id: siswaId,
                        aspek_perkembangan: aspek,
                        catatan_kasar: catatan
                    })
                });

                const data = await response.json();
                if (data.status === 'success') {
                    document.getElementById('catatan').value = data.catatan_terapikan;
                    document.getElementById('rekomendasi').value = data.rekomendasi_ai;
                }
            } catch (err) {
                alert('Terjadi kesalahan saat memproses AI.');
            } finally {
                btn.disabled = false;
                btnText.innerText = 'Rapikan Catatan dengan AI';
            }
        }
    </script>
</x-app-layout>
