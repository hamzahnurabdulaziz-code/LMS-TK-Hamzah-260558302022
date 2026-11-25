<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-emerald-800 to-teal-800 text-white">
            <h3 class="text-xl font-bold">Formulir Tenaga Pendidik Baru</h3>
            <p class="text-emerald-100/90 text-sm mt-0.5">Isi seluruh informasi dengan lengkap dan benar.</p>
        </div>

        <div class="p-6 sm:p-8">
            <form wire:submit.prevent="save" action="{{ route('gurus.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- Pas Foto Profil Guru (JPG / JPEG) -->
                <div class="mb-6 pb-4 border-b border-slate-200">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        Pas Foto Profil Pendidik / Guru (JPG / JPEG)
                    </h4>
                    <div class="flex items-center gap-6 p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="w-20 h-20 rounded-2xl bg-white border border-slate-300 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-xs">
                            @if($foto)
                                <img src="{{ $foto->temporaryUrl() }}" alt="Preview Foto" class="w-full h-full object-cover">
                            @else
                                <span class="text-2xl text-slate-400">📷</span>
                            @endif
                        </div>
                        <div class="flex-1">
                            <input type="file" wire:model="foto" name="foto" id="fotoGuruInput" accept=".jpg,.jpeg,image/jpeg"
                                   class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition">
                            <p class="text-[11px] text-slate-400 mt-1">Format resmi yang diizinkan: <strong>.JPG / .JPEG</strong>, ukuran maksimal 2 MB.</p>
                            @error('foto') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Informasi Dasar -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="namaLengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Contoh: Ustadzah Fatimah, S.Pd.I"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('namaLengkap') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">NIP / Nomor Induk Pendidik</label>
                        <input type="text" wire:model="nip" name="nip" value="{{ old('nip') }}" placeholder="Contoh: 198507122010012001"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nip') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Jenis Kelamin <span class="text-rose-500">*</span></label>
                        <select wire:model="jenisKelamin" name="jenis_kelamin" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="P">Perempuan (Ustadzah)</option>
                            <option value="L">Laki-laki (Ustadz)</option>
                        </select>
                        @error('jenisKelamin') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Jabatan / Penugasan <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="jabatan" name="jabatan" value="{{ old('jabatan', 'Guru Kelas') }}" required placeholder="Contoh: Wali Kelas TK-A / Guru Sentra"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('jabatan') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tempat Lahir</label>
                        <input type="text" wire:model="tempatLahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" placeholder="Contoh: Bekasi"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('tempatLahir') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Lahir</label>
                        <input type="date" wire:model="tanggalLahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('tanggalLahir') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">No. HP / WhatsApp</label>
                        <input type="text" wire:model="noTelepon" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="Contoh: 081234567890"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('noTelepon') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Email</label>
                        <input type="email" wire:model="email" name="email" value="{{ old('email') }}" placeholder="Contoh: ustadzah.fatimah@tkit-alkautsar.sch.id"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('email') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Tempat Tinggal</label>
                    <textarea wire:model="alamat" name="alamat" rows="2" placeholder="Alamat lengkap domisili saat ini..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('alamat') }}</textarea>
                    @error('alamat') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                </div>

                <div class="pt-5 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('gurus.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                        Simpan Data Guru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
