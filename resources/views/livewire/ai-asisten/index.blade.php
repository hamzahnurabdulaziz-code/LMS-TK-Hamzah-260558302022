<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-purple-700 bg-purple-50 px-2.5 py-0.5 rounded-full border border-purple-200">
                    Kecerdasan Buatan (Google Gemini AI)
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Pusat Asisten Cerdas AI TKIT Al-Kautsar
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Asisten pedagogik guru, perapian narasi catatan observasi santri, generator pengumuman ramah orang tua, dan FAQ sekolah</p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold {{ $hasGemini ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                <span class="w-2 h-2 rounded-full {{ $hasGemini ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                {{ $hasGemini ? 'Gemini AI Aktif' : 'API Key Belum Diset' }}
            </span>
        </div>
    </div>

    <!-- TAB NAVIGATION BAR -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-1.5 overflow-x-auto">
        <button type="button"
                wire:click="setTab('rapikan')"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'rapikan' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>📝</span>
            <span>1. Asisten Guru (Rapikan Catatan)</span>
        </button>

        <button type="button"
                wire:click="setTab('pengumuman')"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'pengumuman' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>📢</span>
            <span>2. Asisten Pengumuman Sekolah</span>
        </button>

        <button type="button"
                wire:click="setTab('faq')"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'faq' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>💬</span>
            <span>3. Informasi Sekolah & FAQ</span>
        </button>

        <button type="button"
                wire:click="setTab('pengaturan')"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'pengaturan' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>⚙️</span>
            <span>4. Pengaturan API Gemini</span>
            @if($hasGemini)
                <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
            @endif
        </button>
    </div>

    <!-- NOTIFICATION ALERTS -->
    @if($successAlert)
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between shadow-xs transition">
            <div class="flex items-center gap-2.5">
                <span class="text-emerald-600 text-base">✓</span>
                <span>{{ $successAlert }}</span>
            </div>
            <button type="button" wire:click="$set('successAlert', '')" class="text-emerald-500 hover:text-emerald-800 text-sm font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    @if($errorMessage)
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-center justify-between shadow-xs transition">
            <div class="flex items-center gap-2.5">
                <span class="text-rose-600 text-base">⚠️</span>
                <span>{{ $errorMessage }}</span>
            </div>
            <button type="button" wire:click="$set('errorMessage', '')" class="text-rose-500 hover:text-rose-800 text-sm font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- TAB 1: RAPIKAN CATATAN OBSERVASI GURU                     -->
    <!-- ======================================================== -->
    @if($activeTab === 'rapikan')
        <!-- HERO BANNER -->
        <div class="rounded-3xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-800 p-5 sm:p-6 text-white shadow-md relative overflow-hidden">
            <div class="relative z-10 max-w-2xl">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-white/20 text-white mb-2 backdrop-blur-xs">
                    <span>✨</span> Google Gemini & Islamic NLP Engine
                </div>
                <h3 class="text-lg sm:text-xl font-black mb-1">
                    AI Asisten Guru: Rapikan Catatan Observasi Santri
                </h3>
                <p class="text-xs sm:text-sm text-emerald-50 leading-relaxed">
                    Merapikan catatan pengamatan kasar menjadi narasi pedagogis yang santun, memperbaiki tata bahasa, mempertahankan fakta asli perkembangan anak, serta menyusun rekomendasi bagi orang tua di rumah.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- INPUT FORM COLUMN -->
            <div class="lg:col-span-6 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                        <span>📝</span>
                        <span>Form Observasi Guru di Kelas</span>
                    </h3>
                    <span class="text-[11px] text-slate-400">Pilih santri & tulis poin</span>
                </div>

                <!-- 1. Pilih Santri -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Pilih Peserta Didik (Santri) <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model.live="siswa_id"
                            class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">-- Pilih Santri --</option>
                        @foreach($siswas as $s)
                            <option wire:key="ai-idx-siswa-{{ $s->id }}" value="{{ $s->id }}">
                                {{ $s->nis }} - {{ $s->nama_lengkap }} ({{ $s->kelasModel?->nama_kelas ?? 'Kelas -' }})
                            </option>
                        @endforeach
                    </select>
                    @error('siswa_id') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- 2. Aspek Perkembangan -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            Aspek Perkembangan <span class="text-rose-500">*</span>
                        </label>
                        <button type="button"
                                wire:click="isiContoh"
                                class="text-[11px] font-bold text-emerald-700 hover:text-emerald-900 cursor-pointer">
                            + Isi Contoh Kasar
                        </button>
                    </div>
                    <select wire:model.live="aspek"
                            class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach($aspekList as $asp)
                            <option wire:key="ai-idx-aspek-{{ Str::slug($asp) }}" value="{{ $asp }}">{{ $asp }}</option>
                        @endforeach
                    </select>
                    @error('aspek') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- 3. Catatan Kasar Pengamatan -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Catatan Pengamatan Guru (Boleh Bahasa Santai / Poin Singkat) <span class="text-rose-500">*</span>
                    </label>
                    <textarea wire:model="catatan_kasar"
                              rows="4"
                              placeholder="Contoh: hafal surat an-nas fasih, sholat dhuha tertib, senang berbagi mainan..."
                              class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                    @error('catatan_kasar') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- 4. Tone / Gaya Bahasa -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Gaya Bahasa Narasi
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="cursor-pointer border rounded-xl p-2.5 text-center text-xs transition {{ $tone === 'islami' ? 'border-emerald-500 bg-emerald-50 text-emerald-900 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            <input type="radio" wire:model="tone" value="islami" class="hidden">
                            <span>🌙 Islami & Hangat</span>
                        </label>
                        <label class="cursor-pointer border rounded-xl p-2.5 text-center text-xs transition {{ $tone === 'formal' ? 'border-emerald-500 bg-emerald-50 text-emerald-900 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            <input type="radio" wire:model="tone" value="formal" class="hidden">
                            <span>📋 Formal PAUD</span>
                        </label>
                        <label class="cursor-pointer border rounded-xl p-2.5 text-center text-xs transition {{ $tone === 'ringkas' ? 'border-emerald-500 bg-emerald-50 text-emerald-900 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            <input type="radio" wire:model="tone" value="ringkas" class="hidden">
                            <span>⚡ Ringkas Padat</span>
                        </label>
                    </div>
                </div>

                <!-- SUBMIT BUTTON -->
                <div class="pt-2">
                    <button type="button"
                            wire:click="generate"
                            wire:loading.attr="disabled"
                            class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-700/20 transition flex items-center justify-center gap-2 cursor-pointer">
                        <span wire:loading.remove wire:target="generate">
                            ✨ Rapikan Catatan dengan AI
                        </span>
                        <span wire:loading wire:target="generate" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Memproses dengan AI Gemini...</span>
                        </span>
                    </button>
                    <p class="text-[10px] text-slate-400 text-center mt-2">
                        🔒 Privasi terjaga: Identitas lengkap santri disanitasi secara aman (Zero PII).
                    </p>
                </div>
            </div>

            <!-- RESULT PREVIEW COLUMN -->
            <div class="lg:col-span-6 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                        <span>🔍</span>
                        <span>Pratinjau Hasil & Verifikasi Guru</span>
                    </h3>
                    @if($activeModel)
                        <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                            {{ $activeModel }}
                        </span>
                    @endif
                </div>

                @if(empty($outCatatan))
                    <!-- Empty State -->
                    <div class="py-12 text-center text-slate-400 space-y-2">
                        <div class="text-4xl">📄</div>
                        <p class="text-xs font-bold text-slate-600">Belum ada hasil observasi</p>
                        <p class="text-[11px] max-w-xs mx-auto">Isi form di samping lalu klik tombol "Rapikan Catatan dengan AI" untuk melihat pratinjau narasi dan rekomendasi.</p>
                    </div>
                @else
                    <!-- Hasil Terapikan -->
                    <div class="space-y-4">
                        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs">
                            <div class="flex items-center justify-between mb-1.5">
                                <p class="font-bold text-emerald-900 uppercase text-[10px] tracking-wider flex items-center gap-1">
                                    <span>📖</span> Narasi Hasil Observasi (Dapat Diedit Langsung):
                                </p>
                                <button type="button"
                                        onclick="navigator.clipboard?.writeText(document.getElementById('liveCatatanText').value); const b=this; const o=b.textContent; b.textContent='✓ Tersalin!'; setTimeout(() => b.textContent=o, 2000);"
                                        class="text-[10px] font-bold text-emerald-700 hover:underline cursor-pointer">
                                    Salin Catatan
                                </button>
                            </div>
                            <textarea id="liveCatatanText"
                                      wire:model.live="outCatatan"
                                      rows="5"
                                      class="w-full text-xs bg-white rounded-xl border border-emerald-300 p-2.5 text-emerald-950 leading-relaxed font-medium focus:ring-2 focus:ring-emerald-500"></textarea>
                        </div>

                        <!-- Rekomendasi Orang Tua -->
                        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs">
                            <div class="flex items-center justify-between mb-1.5">
                                <p class="font-bold text-amber-900 uppercase text-[10px] tracking-wider flex items-center gap-1">
                                    <span>💡</span> Rekomendasi Tindak Lanjut untuk Orang Tua:
                                </p>
                                <button type="button"
                                        onclick="navigator.clipboard?.writeText(document.getElementById('liveRekomendasiText').value); const b=this; const o=b.textContent; b.textContent='✓ Tersalin!'; setTimeout(() => b.textContent=o, 2000);"
                                        class="text-[10px] font-bold text-amber-700 hover:underline cursor-pointer">
                                    Salin Rekomendasi
                                </button>
                            </div>
                            <textarea id="liveRekomendasiText"
                                      wire:model.live="outRekomendasi"
                                      rows="4"
                                      class="w-full text-xs bg-white rounded-xl border border-amber-300 p-2.5 text-amber-950 leading-relaxed font-medium focus:ring-2 focus:ring-amber-500"></textarea>
                        </div>

                        <!-- ACTION BUTTONS: ACCEPT / REJECT -->
                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            <button type="button"
                                    wire:click="simpanKeDatabase"
                                    wire:loading.attr="disabled"
                                    class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-700/20 transition flex items-center justify-center gap-2 cursor-pointer">
                                <span>💾 Terima & Simpan ke Catatan Santri</span>
                            </button>

                            <button type="button"
                                    wire:click="tolakCatatan"
                                    class="py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 transition cursor-pointer">
                                <span>❌ Tolak / Reset</span>
                            </button>
                        </div>
                        <p class="text-[11px] text-center text-slate-400">
                            Setelah disimpan, catatan akan langsung masuk ke buku penghubung online santri dan dapat dibaca oleh wali murid.
                        </p>
                    </div>
                @endif
            </div>
        </div>

    <!-- ======================================================== -->
    <!-- TAB 2: ASISTEN PENGUMUMAN SEKOLAH                         -->
    <!-- ======================================================== -->
    @elseif($activeTab === 'pengumuman')
        <div class="rounded-3xl bg-gradient-to-r from-amber-500 to-orange-600 p-5 sm:p-6 text-white shadow-md relative overflow-hidden">
            <div class="relative z-10 max-w-2xl">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-white/20 text-white mb-2 backdrop-blur-xs">
                    <span>📢</span> Fitur Cerdas Humas & Warta Sekolah
                </div>
                <h3 class="text-lg sm:text-xl font-black mb-1">
                    AI Asisten Pengumuman & Edaran Sekolah
                </h3>
                <p class="text-xs sm:text-sm text-amber-50 leading-relaxed">
                    Bantu guru dan administrator menyusun draf pengumuman kegiatan sekolah, agenda parenting, pengingat jadwal, atau surat pemberitahuan wali murid dengan susunan kalimat santun dan rapi.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- FORM PENGUMUMAN -->
            <div class="lg:col-span-6 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                        <span>✍️</span>
                        <span>Form Rencana Pengumuman</span>
                    </h3>
                    <button type="button"
                            wire:click="isiContohPengumuman"
                            class="text-[11px] font-bold text-amber-700 hover:text-amber-900 cursor-pointer">
                        + Contoh Kegiatan Outing
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Kategori Pengumuman <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model="pengumumanKategori"
                                class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-amber-500 focus:ring-amber-500">
                            <option value="Kegiatan">Kegiatan Sekolah</option>
                            <option value="Akademik">Akademik & Kurikulum</option>
                            <option value="Parenting">Parenting & Kajian</option>
                            <option value="Umum">Pemberitahuan Umum</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Sasaran Penerima <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model="pengumumanTarget"
                                class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-amber-500 focus:ring-amber-500">
                            <option value="Semua">Semua Pengguna</option>
                            <option value="Wali Murid">Khusus Wali Murid</option>
                            <option value="Guru">Khusus Dewan Guru</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Topik / Agenda Singkat <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           wire:model="pengumumanTopik"
                           placeholder="Contoh: Tadabbur Alam Kebun Raya / Sosialisasi Parenting"
                           class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-amber-500 focus:ring-amber-500" />
                    @error('pengumumanTopik') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Rincian Pokok (Waktu, Perlengkapan, Petunjuk) <span class="text-rose-500">*</span>
                    </label>
                    <textarea wire:model="pengumumanDetail"
                              rows="4"
                              placeholder="Contoh: Dilaksanakan Kamis depan. Santri mengenakan seragam olahraga, membawa botol minum dan bekal sehat..."
                              class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-amber-500 focus:ring-amber-500"></textarea>
                    @error('pengumumanDetail') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <button type="button"
                        wire:click="susunPengumuman"
                        wire:loading.attr="disabled"
                        class="w-full py-3 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md shadow-amber-700/20 transition flex items-center justify-center gap-2 cursor-pointer">
                    <span wire:loading.remove wire:target="susunPengumuman">
                        ✨ Susun Draf Pengumuman Resmi
                    </span>
                    <span wire:loading wire:target="susunPengumuman" class="flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Menyusun pengumuman dengan AI...</span>
                    </span>
                </button>
            </div>

            <!-- HASIL PENGUMUMAN -->
            <div class="lg:col-span-6 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                        <span>📰</span>
                        <span>Pratinjau Pengumuman & Persetujuan</span>
                    </h3>
                    @if($pengumumanModel)
                        <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">
                            {{ $pengumumanModel }}
                        </span>
                    @endif
                </div>

                @if(empty($outPengumumanJudul))
                    <div class="py-12 text-center text-slate-400 space-y-2">
                        <div class="text-4xl">📢</div>
                        <p class="text-xs font-bold text-slate-600">Belum ada draf pengumuman</p>
                        <p class="text-[11px] max-w-xs mx-auto">Isi form di samping lalu klik "Susun Draf Pengumuman Resmi" untuk melihat pratinjau teks edaran.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Judul Pengumuman:</label>
                            <input type="text"
                                   wire:model.live="outPengumumanJudul"
                                   class="w-full text-xs font-bold rounded-xl border-slate-300 shadow-xs focus:ring-amber-500" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Isi Lengkap Edaran:</label>
                            <textarea wire:model.live="outPengumumanIsi"
                                      rows="9"
                                      class="w-full text-xs leading-relaxed rounded-xl border-slate-300 shadow-xs focus:ring-amber-500 font-medium"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            <button type="button"
                                    wire:click="simpanPengumuman"
                                    wire:confirm="Publikasikan pengumuman resmi ini dan kirimkan notifikasi ke sasaran penerima?"
                                    wire:loading.attr="disabled"
                                    class="flex-1 py-3 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md shadow-amber-700/20 transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60">
                                <span wire:loading.remove wire:target="simpanPengumuman">📢 Terima & Publikasikan Pengumuman</span>
                                <span wire:loading wire:target="simpanPengumuman">Mempublikasikan...</span>
                            </button>

                            <button type="button"
                                    wire:click="tolakPengumuman"
                                    class="py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 transition cursor-pointer">
                                <span>❌ Batal</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>

    <!-- ======================================================== -->
    <!-- TAB 3: INFORMASI SEKOLAH & FAQ TKIT                       -->
    <!-- ======================================================== -->
    @elseif($activeTab === 'faq')
        <div class="rounded-3xl bg-gradient-to-r from-blue-600 via-indigo-600 to-sky-700 p-5 sm:p-6 text-white shadow-md relative overflow-hidden">
            <div class="relative z-10 max-w-2xl">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-white/20 text-white mb-2 backdrop-blur-xs">
                    <span>💡</span> Pusat Informasi Resmi TKIT Al-Kautsar
                </div>
                <h3 class="text-lg sm:text-xl font-black mb-1">
                    AI Informasi Sekolah & Tanya Jawab Layanan
                </h3>
                <p class="text-xs sm:text-sm text-blue-50 leading-relaxed">
                    Asisten cerdas berbasis basis pengetahuan resmi TKIT Al-Kautsar Kabupaten Bekasi. Menjawab pertanyaan seputar jadwal kegiatan, tata cara presensi/izin, seragam, kurikulum sentra, dan panduan penggunaan website.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-extrabold text-slate-800">Pilihan Pertanyaan Cepat (FAQ)</h3>
                    <p class="text-[11px] text-slate-400">Klik salah satu pertanyaan untuk langsung dijawab:</p>
                </div>

                <div class="space-y-2">
                    <button type="button"
                            wire:click="isiContohFaq('Jam berapa kegiatan belajar di TKIT Al-Kautsar dimulai dan selesai?')"
                            class="w-full text-left p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 text-xs text-slate-700 font-medium transition cursor-pointer flex items-center justify-between">
                        <span>⏰ Jadwal masuk & kepulangan santri?</span>
                        <span class="text-blue-500 font-bold">→</span>
                    </button>

                    <button type="button"
                            wire:click="isiContohFaq('Bagaimana jadwal pemakaian seragam santri TKIT Al-Kautsar dari Senin sampai Jumat?')"
                            class="w-full text-left p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 text-xs text-slate-700 font-medium transition cursor-pointer flex items-center justify-between">
                        <span>👕 Jadwal seragam sekolah per hari?</span>
                        <span class="text-blue-500 font-bold">→</span>
                    </button>

                    <button type="button"
                            wire:click="isiContohFaq('Bagaimana prosedur mengajukan izin atau sakit jika ananda berhalangan hadir?')"
                            class="w-full text-left p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 text-xs text-slate-700 font-medium transition cursor-pointer flex items-center justify-between">
                        <span>🏥 Prosedur izin/sakit melalui website?</span>
                        <span class="text-blue-500 font-bold">→</span>
                    </button>

                    <button type="button"
                            wire:click="isiContohFaq('Apa saja kurikulum dan kegiatan unggulan sentra di TKIT Al-Kautsar?')"
                            class="w-full text-left p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 text-xs text-slate-700 font-medium transition cursor-pointer flex items-center justify-between">
                        <span>📖 Kurikulum sentra & program tahfidz?</span>
                        <span class="text-blue-500 font-bold">→</span>
                    </button>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Atau Tuliskan Pertanyaan Anda Sendiri:
                    </label>
                    <textarea wire:model="pertanyaanFaq"
                              rows="3"
                              placeholder="Tanyakan hal seputar layanan sekolah..."
                              class="w-full text-xs rounded-xl border-slate-300 shadow-xs focus:border-blue-500 focus:ring-blue-500"></textarea>

                    <div class="flex items-center gap-2 mt-2">
                        <button type="button"
                                wire:click="tanyaFaq"
                                wire:loading.attr="disabled"
                                class="flex-1 py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-700/20 transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <span wire:loading.remove wire:target="tanyaFaq">Tanyakan ke AI</span>
                            <span wire:loading wire:target="tanyaFaq">Menjawab...</span>
                        </button>
                        <button type="button"
                                wire:click="resetFaq"
                                class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 cursor-pointer">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- DISPLAY JAWABAN -->
            <div class="lg:col-span-7 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                        <span>💬</span>
                        <span>Jawaban Resmi AI Informasi Sekolah</span>
                    </h3>
                    @if($faqModel)
                        <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800">
                            {{ $faqModel }}
                        </span>
                    @endif
                </div>

                @if(empty($jawabanFaq))
                    <div class="py-16 text-center text-slate-400 space-y-2">
                        <div class="text-4xl">🤖</div>
                        <p class="text-xs font-bold text-slate-600">Asisten siap menjawab pertanyaan Anda</p>
                        <p class="text-[11px] max-w-sm mx-auto">Pilih salah satu tombol pertanyaan di sebelah kiri atau ketikkan pertanyaan seputar layanan TKIT Al-Kautsar.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        <div class="p-3 rounded-xl bg-blue-50 text-blue-900 text-xs font-bold">
                            Pertanyaan: "{{ $pertanyaanFaq }}"
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs leading-relaxed text-slate-800 font-medium whitespace-pre-line">
                            {{ $jawabanFaq }}
                        </div>

                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900">
                            🔒 <strong>Perlindungan Data Anak:</strong> AI informasi sekolah tidak menampilkan data pribadi santri perorangan kepada publik demi keamanan dan privasi ananda.
                        </div>
                    </div>
                @endif
            </div>
        </div>

    <!-- ======================================================== -->
    <!-- TAB 4: PENGATURAN API KEY GEMINI                          -->
    <!-- ======================================================== -->
    @elseif($activeTab === 'pengaturan')
        <div class="max-w-2xl mx-auto bg-white p-5 sm:p-7 rounded-3xl border border-slate-200/90 shadow-xs space-y-5">
            <div>
                <h3 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                    <span>⚙️</span>
                    <span>Pengaturan API Google Gemini & Uji Koneksi</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Sistem secara bawaan telah terhubung dengan Google Gemini API resmi. Anda dapat melakukan uji coba koneksi kapan saja atau memperbarui API key.
                </p>
            </div>

            <div class="p-4 rounded-2xl {{ $hasGemini ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }} border text-xs space-y-2">
                <div class="flex items-center gap-2 {{ $hasGemini ? 'text-emerald-900' : 'text-amber-900' }} font-bold">
                    <span>{{ $hasGemini ? '🟢' : '🟡' }}</span>
                    <span>
                        {{ $hasGemini ? 'Status Koneksi Aktif:' : 'Mode Fallback Offline (API Key Belum Diset):' }}
                        {{ config('services.gemini.model', 'gemini-3.5-flash-lite') }}
                    </span>
                </div>
                <p class="{{ $hasGemini ? 'text-emerald-800' : 'text-amber-800' }} text-[11px] leading-relaxed">
                    Sistem menggunakan model utama <strong>{{ config('services.gemini.model', 'gemini-3.5-flash-lite') }}</strong> dengan cadangan <strong>{{ implode(', ', array_diff(\App\Services\GeminiAiService::getModelsList(), [config('services.gemini.model', 'gemini-3.5-flash-lite')])) ?: 'gemini-2.5-flash' }}</strong> serta mesin cerdas <strong>Islamic Pedagogical NLP Engine</strong> untuk tetap berjalan bila API key belum diatur atau koneksi terputus.
                </p>
            </div>

            <div class="space-y-3">
                <label for="custom_api_key" class="block text-xs font-bold text-slate-700">
                    Kunci API Gemini Aktif
                </label>
                <div class="flex items-center gap-2">
                    <input id="custom_api_key"
                           type="password"
                           wire:model="custom_api_key"
                           placeholder="Masukkan Gemini API Key dari Google AI Studio..."
                           class="flex-1 text-xs rounded-xl border-slate-300 shadow-xs font-mono" />
                    <button type="button"
                            wire:click="saveApiKeyToSession"
                            wire:loading.attr="disabled"
                            wire:target="saveApiKeyToSession"
                            class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition cursor-pointer disabled:opacity-50">
                        <span wire:loading.remove wire:target="saveApiKeyToSession">Simpan Sesi</span>
                        <span wire:loading wire:target="saveApiKeyToSession">Menyimpan...</span>
                    </button>
                </div>
                <p class="text-[11px] text-slate-400">
                    Kunci API disimpan secara aman di sesi server dan tidak pernah dibocorkan ke browser.
                </p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                <button type="button"
                        wire:click="testConnection"
                        wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition flex items-center gap-2 cursor-pointer shadow-sm">
                    <span wire:loading.remove wire:target="testConnection">⚡ Uji Koneksi API Real-time</span>
                    <span wire:loading wire:target="testConnection">Menguji server Google...</span>
                </button>
                <span class="text-[11px] text-slate-400">Response time: ~1.5 detik</span>
            </div>
        </div>
    @endif

</div>
