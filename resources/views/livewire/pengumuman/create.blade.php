<div class="max-w-4xl mx-auto space-y-6">

    <!-- BREADCRUMB & HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('pengumuman.index') }}" class="hover:text-emerald-700 transition">Papan Pengumuman</a>
                <span>/</span>
                <span class="text-slate-700 font-bold">Buat Pengumuman Baru</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Buat Pengumuman Baru
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Kirimkan surat edaran, agenda outing class, rapat wali santri, atau pengumuman resmi ke seluruh kelas atau rombel tertentu.
            </p>
        </div>

        <!-- AI ASSISTANT BUTTON -->
        <div>
            <button type="button"
                    wire:click="openAiModal"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition cursor-pointer">
                <span>✨</span>
                <span>Bantu Buat dengan AI</span>
            </button>
        </div>
    </div>

    @if(session()->has('ai_success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <span>✨</span>
                <span>{{ session('ai_success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600">&times;</button>
        </div>
    @endif

    @if(session()->has('class_created_success'))
        <div class="p-4 rounded-2xl bg-teal-50 border border-teal-200 text-teal-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <span>🏫</span>
                <span>{{ session('class_created_success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-teal-600">&times;</button>
        </div>
    @endif

    <!-- MAIN FORM CARD -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs">
        <form wire:submit.prevent="publish" class="space-y-6">

            <!-- 1. JUDUL PENGUMUMAN -->
            <div>
                <label for="judul" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    1. Judul Pengumuman <span class="text-rose-500">*</span>
                </label>
                <input id="judul"
                       type="text"
                       wire:model="judul"
                       required
                       placeholder="Contoh: Pemberitahuan Kegiatan Outing Class Seluruh Santri Semester Ganjil"
                       class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
                <x-input-error :messages="$errors->get('judul')" class="mt-1 text-xs text-rose-600" />
            </div>

            <!-- 2. KATEGORI, TAHUN AJARAN & TANGGAL PUBLISH -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="kategori" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        2. Kategori Pengumuman <span class="text-rose-500">*</span>
                    </label>
                    <select id="kategori"
                            wire:model="kategori"
                            required
                            class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="Umum">Umum</option>
                        <option value="Kegiatan">Kegiatan</option>
                        <option value="Akademik">Akademik</option>
                        <option value="Parenting">Parenting</option>
                    </select>
                    <x-input-error :messages="$errors->get('kategori')" class="mt-1 text-xs text-rose-600" />
                </div>

                <div>
                    <label for="tahun_ajaran_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tahun Ajaran <span class="text-rose-500">*</span>
                    </label>
                    <select id="tahun_ajaran_id"
                            wire:model.live="tahun_ajaran_id"
                            class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        @foreach($tahunAjaranList as $ta)
                            <option wire:key="pengumuman-create-ta-{{ $ta->id }}" value="{{ $ta->id }}">
                                {{ $ta->nama }} {{ $ta->status === 'aktif' ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('tahun_ajaran_id')" class="mt-1 text-xs text-rose-600" />
                </div>

                <div>
                    <label for="tanggal_publish" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tanggal Publikasi <span class="text-rose-500">*</span>
                    </label>
                    <input id="tanggal_publish"
                           type="date"
                           wire:model="tanggalPublish"
                           required
                           class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
                    <x-input-error :messages="$errors->get('tanggalPublish')" class="mt-1 text-xs text-rose-600" />
                </div>
            </div>

            <!-- 3. SASARAN PENERIMA & KELAS -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        3. Sasaran Penerima Pengumuman <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $target === 'Semua Kelas' ? 'bg-emerald-50/80 border-emerald-500 text-emerald-950 font-bold ring-2 ring-emerald-500/20' : 'bg-white border-slate-200 text-slate-700' }}">
                            <input type="radio" wire:model.live="target" value="Semua Kelas" class="text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="text-xs block font-bold">Semua Kelas TKIT</span>
                                <span class="text-[10px] text-slate-400 block font-normal">Seluruh rombel aktif</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $target === 'Kelas' ? 'bg-emerald-50/80 border-emerald-500 text-emerald-950 font-bold ring-2 ring-emerald-500/20' : 'bg-white border-slate-200 text-slate-700' }}">
                            <input type="radio" wire:model.live="target" value="Kelas" class="text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="text-xs block font-bold">Kelas Tertentu</span>
                                <span class="text-[10px] text-slate-400 block font-normal">Pilih rombel binaan</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $target === 'Semua' ? 'bg-emerald-50/80 border-emerald-500 text-emerald-950 font-bold ring-2 ring-emerald-500/20' : 'bg-white border-slate-200 text-slate-700' }}">
                            <input type="radio" wire:model.live="target" value="Semua" class="text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="text-xs block font-bold">Semua Sekolah</span>
                                <span class="text-[10px] text-slate-400 block font-normal">Wali &amp; Dewan Guru</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition {{ $target === 'Wali Murid' ? 'bg-emerald-50/80 border-emerald-500 text-emerald-950 font-bold ring-2 ring-emerald-500/20' : 'bg-white border-slate-200 text-slate-700' }}">
                            <input type="radio" wire:model.live="target" value="Wali Murid" class="text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="text-xs block font-bold">Semua Wali Murid</span>
                                <span class="text-[10px] text-slate-400 block font-normal">Wali murid umum</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- INFO JIKA TARGET = SEMUA KELAS -->
                @if($target === 'Semua Kelas')
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs space-y-1">
                        <div class="flex items-center gap-2 font-bold text-emerald-800">
                            <span>🏫</span>
                            <span>Target: Seluruh Kelas Aktif TKIT Al-Kautsar</span>
                        </div>
                        <p class="text-[11px] text-emerald-700 leading-relaxed">
                            Pengumuman ini otomatis ditujukan kepada seluruh rombongan belajar aktif pada tahun ajaran yang dipilih. Setiap wali santri yang memiliki anak terdaftar aktif di kelas-kelas tersebut akan menerima satu notifikasi resmi tanpa duplikasi.
                        </p>
                    </div>
                @endif

                <!-- 4. PILIHAN KELAS (JIKA TARGET = KELAS) -->
                @if($target === 'Kelas')
                    <div class="pt-3 border-t border-slate-200">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                    4. Pilih Rombongan Belajar / Kelas Tujuan <span class="text-rose-500">*</span>
                                </label>
                                <p class="text-[11px] text-slate-500">
                                    Pilih rombel sasaran pengumuman atau tambahkan rombel baru:
                                </p>
                            </div>
                            @can('create', \App\Models\Kelas::class)
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            wire:click="openTambahKelasModal"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200 transition cursor-pointer">
                                        <span>+</span>
                                        <span>Tambah Kelas Baru</span>
                                    </button>
                                    <button type="button"
                                            wire:click="openGunakanKelasLamaModal"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-200 transition cursor-pointer">
                                        <span>🔄</span>
                                        <span>Gunakan Kelas Lama</span>
                                    </button>
                                </div>
                            @endcan
                        </div>

                        @if($authorizedClasses->isEmpty())
                            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                                ⚠️ Anda belum terdaftar sebagai wali kelas dari rombongan belajar manapun pada tahun ajaran ini. Anda dapat menekan tombol <strong>+ Tambah Kelas Baru</strong> di atas untuk membuat kelas baru.
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                @foreach($authorizedClasses as $cls)
                                    <label wire:key="pengumuman-create-cls-{{ $cls->id }}" class="flex items-center gap-2.5 p-2.5 rounded-xl border bg-white cursor-pointer hover:border-emerald-400 transition {{ in_array($cls->id, $selected_kelas_ids) ? 'border-emerald-500 bg-emerald-50/50 text-emerald-900 font-bold' : 'border-slate-200 text-slate-700' }}">
                                        <input type="checkbox"
                                               wire:model="selected_kelas_ids"
                                               value="{{ $cls->id }}"
                                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        <div class="text-xs">
                                            <p class="font-bold">{{ $cls->nama_kelas }}</p>
                                            <p class="text-[10px] text-slate-400">{{ $cls->tingkat ?? 'TKIT' }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        <x-input-error :messages="$errors->get('selected_kelas_ids')" class="mt-1 text-xs text-rose-600" />
                    </div>
                @endif
            </div>

            <!-- 5. INFORMASI KEGIATAN (OPSIONAL / JIKA RELEVAN) -->
            <div class="p-4 rounded-2xl bg-amber-50/40 border border-amber-200/60 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-900">
                        5. Rincian Agenda Kegiatan (Opsional)
                    </span>
                    <span class="text-[10px] text-amber-700">Isi bila pengumuman terkait acara/kegiatan fisik</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="tanggal_kegiatan" class="block text-[11px] font-bold text-slate-700 mb-1">
                            Tanggal Kegiatan
                        </label>
                        <input id="tanggal_kegiatan"
                               type="date"
                               wire:model="tanggal_kegiatan"
                               class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-emerald-500 bg-white">
                        <x-input-error :messages="$errors->get('tanggal_kegiatan')" class="mt-1 text-xs text-rose-600" />
                    </div>

                    <div>
                        <label for="waktu_kegiatan" class="block text-[11px] font-bold text-slate-700 mb-1">
                            Waktu Kegiatan
                        </label>
                        <input id="waktu_kegiatan"
                               type="text"
                               wire:model="waktu_kegiatan"
                               placeholder="Contoh: 08:00 - 11:30 WIB"
                               class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-emerald-500 bg-white">
                        <x-input-error :messages="$errors->get('waktu_kegiatan')" class="mt-1 text-xs text-rose-600" />
                    </div>

                    <div>
                        <label for="tempat_kegiatan" class="block text-[11px] font-bold text-slate-700 mb-1">
                            Tempat / Lokasi
                        </label>
                        <input id="tempat_kegiatan"
                               type="text"
                               wire:model="tempat_kegiatan"
                               placeholder="Contoh: Aula Utama TKIT Al-Kautsar"
                               class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-emerald-500 bg-white">
                        <x-input-error :messages="$errors->get('tempat_kegiatan')" class="mt-1 text-xs text-rose-600" />
                    </div>
                </div>
            </div>

            <!-- 6. ISI PENGUMUMAN -->
            <div>
                <label for="isi" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    6. Isi Pengumuman <span class="text-rose-500">*</span>
                </label>
                <textarea id="isi"
                          wire:model="isi"
                          rows="7"
                          required
                          placeholder="Tuliskan isi surat edaran atau rincian pengumuman secara lengkap, jelas, dan santun..."
                          class="w-full text-xs rounded-xl border border-slate-300 p-3.5 focus:ring-2 focus:ring-emerald-500 leading-relaxed font-sans"></textarea>
                <x-input-error :messages="$errors->get('isi')" class="mt-1 text-xs text-rose-600" />
            </div>

            <!-- 7. LAMPIRAN BERKAS (GAMBAR ATAU PDF) -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    7. Lampiran Berkas (Gambar / Surat Edaran PDF - Maksimal 5MB)
                </label>
                <div class="flex items-center gap-3">
                    <input type="file"
                           wire:model="lampiran"
                           accept="image/png,image/jpeg,image/webp,application/pdf"
                           class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
                    <div wire:loading wire:target="lampiran" class="text-xs text-emerald-600 font-bold flex items-center gap-1">
                        <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <span>Mengunggah berkas...</span>
                    </div>
                </div>
                <x-input-error :messages="$errors->get('lampiran')" class="mt-1 text-xs text-rose-600" />

                <!-- UPLOAD PREVIEW -->
                @if($lampiran)
                    <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            @if(in_array($lampiran->getClientOriginalExtension(), ['jpg','jpeg','png','webp']))
                                <span class="text-base">🖼️</span>
                            @else
                                <span class="text-base">📄</span>
                            @endif
                            <span class="font-semibold text-slate-700">{{ $lampiran->getClientOriginalName() }}</span>
                            <span class="text-[10px] text-slate-400">({{ round($lampiran->getSize() / 1024) }} KB)</span>
                        </div>
                        <button type="button" wire:click="$set('lampiran', null)" class="text-rose-500 hover:text-rose-700 font-bold">
                            Hapus
                        </button>
                    </div>
                @endif
            </div>

            <!-- BUTTONS ROW -->
            <div class="pt-5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <a href="{{ route('pengumuman.index') }}"
                       class="w-full sm:w-auto text-center px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="button"
                            wire:click="openPreview"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                        👁️ Preview
                    </button>
                </div>

                <div class="flex items-center gap-2.5 w-full sm:w-auto">
                    <button type="button"
                            wire:click="saveDraft"
                            wire:loading.attr="disabled"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-bold transition cursor-pointer">
                        <span wire:loading.remove wire:target="saveDraft">💾 Simpan Draft</span>
                        <span wire:loading wire:target="saveDraft">Menyimpan...</span>
                    </button>

                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:confirm="Apakah Anda yakin ingin mempublikasikan pengumuman ini? Notifikasi akan langsung dikirimkan ke wali murid terkait."
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition cursor-pointer">
                        <span wire:loading.remove wire:target="publish">🚀 Publikasikan Pengumuman</span>
                        <span wire:loading wire:target="publish">Memproses...</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL TAMBAH KELAS BARU -->
    @if($showTambahKelasModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl border border-slate-200 max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🏫</span>
                        <h3 class="font-extrabold text-slate-800 text-base">Tambah Rombel / Kelas Baru</h3>
                    </div>
                    <button type="button" wire:click="closeTambahKelasModal" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">
                            Nama Kelas <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               wire:model="newKelasNama"
                               placeholder="Contoh: TK-A Abu Bakar / TK-B Utsman"
                               class="w-full rounded-xl border border-slate-300 p-2.5">
                        <x-input-error :messages="$errors->get('newKelasNama')" class="mt-1 text-xs text-rose-600" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">
                                Kelompok Rombel <span class="text-rose-500">*</span>
                            </label>
                            <select wire:model="newKelasTingkat" class="w-full rounded-xl border border-slate-300 p-2 bg-white">
                                @foreach(\App\Models\Kelas::allowedLevels() as $lvl)
                                    <option value="{{ $lvl }}">Kelompok {{ $lvl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">
                                Kapasitas Siswa
                            </label>
                            <input type="number"
                                   wire:model="newKelasKapasitas"
                                   min="1"
                                   max="100"
                                   class="w-full rounded-xl border border-slate-300 p-2">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">
                            Wali Kelas Pengampu
                        </label>
                        <select wire:model="newKelasWaliId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                            <option value="">-- Tetapkan Wali Kelas --</option>
                            @foreach($activeGurus as $g)
                                <option wire:key="pengumuman-create-guru-{{ $g->id }}" value="{{ $g->id }}">{{ $g->nama_lengkap }} ({{ $g->jabatan ?? 'Guru' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">
                            Keterangan / Deskripsi (Opsional)
                        </label>
                        <textarea wire:model="newKelasDeskripsi"
                                  rows="2"
                                  placeholder="Karakteristik kelas atau catatan rombel..."
                                  class="w-full rounded-xl border border-slate-300 p-2.5"></textarea>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            wire:click="closeTambahKelasModal"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="saveNewKelas"
                            wire:loading.attr="disabled"
                            wire:target="saveNewKelas"
                            class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                        Simpan Kelas Baru
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL GUNAKAN KELAS LAMA -->
    @if($showGunakanKelasLamaModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🔄</span>
                        <h3 class="font-extrabold text-slate-800 text-base">Gunakan Nama Kelas dari Tahun Sebelumnya</h3>
                    </div>
                    <button type="button" wire:click="closeGunakanKelasLamaModal" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
                </div>

                <p class="text-xs text-slate-600">
                    Aktifkan kembali rombel historis untuk tahun ajaran aktif saat ini. Seluruh rekap penilaian, absensi, dan data santri lama pada tahun sebelumnya tetap tersimpan utuh dan tidak berubah.
                </p>

                <div class="space-y-3 max-h-64 overflow-y-auto pr-1">
                    @forelse($historicalClasses as $hk)
                        <div wire:key="pengumuman-create-hist-{{ $hk->id }}" class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3 text-xs">
                            <div>
                                <p class="font-bold text-slate-800">{{ $hk->nama_kelas }}</p>
                                <p class="text-[10px] text-slate-400">Periode Terakhir: {{ $hk->tahun_ajaran ?? 'Historis' }} • Wali: {{ $hk->waliKelas->nama_lengkap ?? 'Tidak Ada' }}</p>
                            </div>
                            <button type="button"
                                    wire:click="useOldKelas({{ $hk->id }})"
                                    wire:loading.attr="disabled"
                                    class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-2xs transition cursor-pointer disabled:opacity-50">
                                Gunakan di Tahun Ini
                            </button>
                        </div>
                    @empty
                        <div class="p-4 rounded-xl bg-slate-50 text-center text-xs text-slate-500">
                            Tidak ada rombongan belajar historis dari tahun ajaran lain.
                        </div>
                    @endforelse
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
                    <button type="button"
                            wire:click="closeGunakanKelasLamaModal"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- AI ASSISTANT MODAL -->
    @if($showAiModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl border border-slate-200 max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">✨</span>
                        <h3 class="font-extrabold text-slate-800 text-base">Asisten AI Penyusun Pengumuman</h3>
                    </div>
                    <button type="button" wire:click="closeAiModal" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
                </div>

                <p class="text-xs text-slate-600">
                    Sebutkan agenda atau rencana kegiatan Anda. AI akan menyusunkan redaksi pengumuman resmi beradab Islami untuk wali santri.
                </p>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Topik Kegiatan / Pengumuman <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               wire:model="aiTopik"
                               placeholder="Misal: Outing Class ke Taman Buah Mekarsari / Rapat Komite Sekolah"
                               class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-500">
                        <x-input-error :messages="$errors->get('aiTopik')" class="mt-1 text-xs text-rose-600" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Detail Tambahan / Poin Penting (Opsional)
                        </label>
                        <textarea wire:model="aiDetail"
                                  rows="3"
                                  placeholder="Misal: Biaya Rp50.000, bawa baju ganti dan bekal sehat, kumpul di sekolah jam 07:30 WIB"
                                  class="w-full text-xs rounded-xl border border-slate-300 p-3 focus:ring-2 focus:ring-emerald-500"></textarea>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            wire:click="closeAiModal"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="generateWithAi"
                            wire:loading.attr="disabled"
                            class="px-5 py-2 rounded-xl bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition cursor-pointer">
                        <span wire:loading.remove wire:target="generateWithAi">✨ Susun dengan AI</span>
                        <span wire:loading wire:target="generateWithAi">Sedang Menyusun...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- PREVIEW MODAL -->
    @if($showPreviewModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl border border-slate-200 max-w-2xl w-full p-6 sm:p-8 shadow-2xl max-h-[90vh] overflow-y-auto space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-base">👁️</span>
                        <h3 class="font-extrabold text-slate-800 text-sm">Pratinjau Pengumuman untuk Wali Santri</h3>
                    </div>
                    <button type="button" wire:click="closePreview" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
                </div>

                <!-- PREVIEW CARD CONTENT -->
                @php
                    try {
                        $previewPublishLabel = \Carbon\Carbon::parse($tanggalPublish ?: date('Y-m-d'))->translatedFormat('l, d F Y');
                    } catch (\Throwable $e) {
                        $previewPublishLabel = now()->translatedFormat('l, d F Y');
                    }
                    $previewKegiatanLabel = null;
                    if (!empty($tanggal_kegiatan)) {
                        try {
                            $previewKegiatanLabel = \Carbon\Carbon::parse($tanggal_kegiatan)->translatedFormat('l, d F Y');
                        } catch (\Throwable $e) {
                            $previewKegiatanLabel = $tanggal_kegiatan;
                        }
                    }
                @endphp
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200">
                            {{ $kategori }}
                        </span>
                        <span class="text-xs text-slate-400">
                            {{ $previewPublishLabel }}
                        </span>
                    </div>

                    <h2 class="text-lg font-extrabold text-slate-800 leading-snug">
                        {{ $judul }}
                    </h2>

                    <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs">
                        <p class="font-bold text-emerald-900">
                            👥 Sasaran: 
                            @if($target === 'Semua Kelas')
                                Seluruh Kelas TKIT Al-Kautsar
                            @elseif($target === 'Kelas')
                                Kelas Pilihan
                            @elseif($target === 'Wali Murid')
                                Seluruh Wali Murid
                            @else
                                Seluruh Sekolah
                            @endif
                        </p>
                    </div>

                    @if($previewKegiatanLabel || $tempat_kegiatan)
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                            @if($previewKegiatanLabel)
                                <p><strong>📅 Tanggal:</strong> {{ $previewKegiatanLabel }} {{ $waktu_kegiatan ? '• ' . $waktu_kegiatan : '' }}</p>
                            @endif
                            @if($tempat_kegiatan)
                                <p><strong>📍 Tempat:</strong> {{ $tempat_kegiatan }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="p-4 rounded-2xl bg-slate-50 text-slate-700 text-xs leading-relaxed whitespace-pre-line border border-slate-100">
{{ $isi }}
                    </div>

                    @if($lampiran)
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
                            <span>📎</span>
                            <span>Berkas lampiran siap dilampirkan: <strong>{{ $lampiran->getClientOriginalName() }}</strong></span>
                        </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
                    <button type="button"
                            wire:click="closePreview"
                            class="px-5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
                        Tutup Pratinjau
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
