<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-emerald-800 to-teal-800 text-white flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold">Formulir Tenaga Pendidik Baru</h1>
                <p class="text-emerald-100/90 text-sm mt-0.5">Tambahkan data Ustadz/Ustadzah lengkap beserta penugasan &amp; undangan akun.</p>
            </div>
            <a href="{{ route('gurus.index') }}" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition">
                ← Kembali
            </a>
        </div>

        <div class="p-6 sm:p-8">
            <form wire:submit="save" action="{{ route('gurus.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- Foto Profil -->
                <div class="mb-6 pb-4 border-b border-slate-200">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        <span>Pas Foto Profil Pendidik (Opsional)</span>
                    </h2>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="w-20 h-20 rounded-2xl bg-white border border-slate-300 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-xs">
                            @if($foto)
                                <img src="{{ $foto->temporaryUrl() }}" alt="Preview Foto" class="w-full h-full object-cover">
                            @else
                                <span class="text-2xl text-slate-400" aria-hidden="true">📷</span>
                            @endif
                        </div>
                        <div class="flex-1">
                            <label for="fotoGuruInput" class="block text-xs font-bold text-slate-700 mb-1">Unggah Foto</label>
                            <input type="file" wire:model="foto" name="foto" id="fotoGuruInput" accept=".jpg,.jpeg,.png,.webp"
                                   class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition">
                            <p class="text-[11px] text-slate-400 mt-1">Format: <strong>JPG, JPEG, PNG, WEBP</strong>, maks 2 MB.</p>
                            @error('foto') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Biodata & Kepegawaian -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                    <div>
                        <label for="namaLengkapInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                        <input id="namaLengkapInput" type="text" wire:model="namaLengkap" name="nama_lengkap" autocomplete="name" required placeholder="Contoh: Ustadzah Fatimah, S.Pd.I"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('namaLengkap') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="nipInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">NIP / Nomor Induk Pendidik (Opsional)</label>
                        <input id="nipInput" type="text" wire:model="nip" name="nip" inputmode="numeric" placeholder="Kosongkan jika belum memiliki NIP"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nip') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="jkInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Jenis Kelamin <span class="text-rose-500">*</span></label>
                        <select id="jkInput" wire:model="jenisKelamin" name="jenis_kelamin" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="P">Perempuan (Ustadzah)</option>
                            <option value="L">Laki-laki (Ustadz)</option>
                        </select>
                        @error('jenisKelamin') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="jabatanInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Jabatan <span class="text-rose-500">*</span></label>
                        <input id="jabatanInput" type="text" list="jabatan-list" wire:model="jabatan" name="jabatan" required placeholder="Contoh: Guru Kelas / Kepala Sekolah"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <datalist id="jabatan-list">
                            @foreach($jabatanSuggestions as $j)
                                <option wire:key="guru-create-jab-{{ Str::slug($j) }}" value="{{ $j }}">
                            @endforeach
                        </datalist>
                        @error('jabatan') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="emailInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Email Akun</label>
                        <input id="emailInput" type="email" wire:model="email" name="email" autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="ustadzah@tkit-alkautsar.sch.id"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('email') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="hpInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nomor HP / WhatsApp</label>
                        <input id="hpInput" type="text" inputmode="tel" autocomplete="tel" wire:model="noTelepon" name="no_telepon" placeholder="Contoh: 081234567890"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('noTelepon') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="tglMulaiInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Mulai Mengajar</label>
                        <input id="tglMulaiInput" type="date" wire:model="tanggalMulaiMengajar" name="tanggal_mulai_mengajar"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('tanggalMulaiMengajar') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="statusGuruSelect" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status Guru <span class="text-rose-500">*</span></label>
                        <select id="statusGuruSelect" wire:model="statusGuru" name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="aktif">Aktif Mengajar</option>
                            <option value="tidak_aktif">Tidak Aktif</option>
                            <option value="arsip">Arsip</option>
                        </select>
                        @error('statusGuru') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="waliKelasSelect" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Penugasan Wali Kelas (Opsional)</label>
                        <select id="waliKelasSelect" wire:model="waliKelasId" name="wali_kelas_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="">-- Belum Ditugaskan --</option>
                            @foreach($kelasOptions as $kls)
                                <option wire:key="guru-create-kelas-{{ $kls->id }}" value="{{ $kls->id }}">{{ $kls->nama_kelas }} ({{ $kls->tahunAjaran?->nama ?? $kls->tahun_ajaran }})</option>
                            @endforeach
                        </select>
                        @error('waliKelasId') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="tahunAjaranSelect" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tahun Ajaran Penugasan</label>
                        <select id="tahunAjaranSelect" wire:model="tahunAjaranId" name="tahun_ajaran_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="">-- Pilih Tahun Ajaran --</option>
                            @foreach($tahunAjaranOptions as $ta)
                                <option wire:key="guru-create-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }} ({{ ucfirst($ta->status) }})</option>
                            @endforeach
                        </select>
                        @error('tahunAjaranId') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="tempatLahirInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tempat Lahir</label>
                        <input id="tempatLahirInput" type="text" wire:model="tempatLahir" name="tempat_lahir" placeholder="Contoh: Bekasi"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                    </div>

                    <div>
                        <label for="tglLahirInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Lahir</label>
                        <input id="tglLahirInput" type="date" wire:model="tanggalLahir" name="tanggal_lahir"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                    </div>
                </div>

                <div class="mb-6">
                    <label for="alamatInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Tempat Tinggal</label>
                    <textarea id="alamatInput" wire:model="alamat" name="alamat" rows="2" placeholder="Alamat lengkap domisili saat ini..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none"></textarea>
                </div>

                <!-- Opsi Undangan & Delegasi -->
                <div class="mb-6 p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3">
                    <label class="flex items-start gap-2.5 cursor-pointer text-xs">
                        <input type="checkbox" wire:model="sendInvitation" name="send_invitation" value="1" class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <strong class="text-emerald-950 block">Kirim undangan pembuatan akun melalui email.</strong>
                            <span class="text-emerald-800 text-[11px]">Akun dibuat dengan status Menunggu dan Guru akan membuat kata sandi pribadi melalui tautan sekali pakai.</span>
                        </span>
                    </label>

                    @if($isAdmin)
                        <label class="flex items-start gap-2.5 cursor-pointer text-xs pt-2 border-t border-emerald-200/70">
                            <input type="checkbox" wire:model="canManageTeachers" name="can_manage_teachers" value="1" class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                            <span>
                                <strong class="text-slate-800 block">Izinkan Guru mengelola data Tenaga Pendidik (Koordinator SDM)</strong>
                                <span class="text-slate-600 text-[11px]">Memberi izin tambah/edit/import data guru tanpa menjadikan pengguna ini Administrator penuh.</span>
                            </span>
                        </label>
                    @endif
                </div>

                <div class="pt-5 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('gurus.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="save"
                            class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        <span wire:loading.remove wire:target="save">Simpan Data Guru</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
