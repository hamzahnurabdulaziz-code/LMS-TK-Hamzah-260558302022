<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-emerald-800 to-teal-800 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <span class="inline-block px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-xs font-semibold text-emerald-100 mb-2">
                        NIP: {{ $guru->nip ?? 'Belum ada NIP' }}
                    </span>
                    <h3 class="text-xl font-bold">{{ $guru->nama_lengkap }}</h3>
                    <p class="text-emerald-100/90 text-sm mt-0.5">Jabatan: {{ $guru->jabatan }}</p>
                </div>
                <div class="w-16 h-16 rounded-full bg-white/10 border-2 border-white/30 flex items-center justify-center text-2xl font-bold">
                    {{ strtoupper(substr($guru->nama_lengkap, 0, 1)) }}
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8">
            <form wire:submit.prevent="update" action="{{ route('gurus.update', $guru) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Pas Foto Profil Guru (JPG / JPEG) -->
                <div class="mb-6 pb-4 border-b border-slate-200">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        Pas Foto Profil Pendidik / Guru (JPG / JPEG)
                    </h4>
                    <div class="flex items-center gap-6 p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="w-20 h-20 rounded-2xl bg-white border border-slate-300 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-xs">
                            @if($foto)
                                <img src="{{ $foto->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover">
                            @elseif($guru->foto)
                                <img src="{{ asset('storage/' . $guru->foto) }}" alt="{{ $guru->nama_lengkap }}" class="w-full h-full object-cover">
                            @else
                                <span class="text-2xl text-slate-400">📷</span>
                            @endif
                        </div>
                        <div class="flex-1">
                            <input type="file" wire:model="foto" name="foto" id="fotoGuruInputEdit" accept=".jpg,.jpeg,image/jpeg"
                                   class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition">
                            <p class="text-[11px] text-slate-400 mt-1">Kosongkan jika tidak ingin mengubah foto. Format resmi: <strong>.JPG / .JPEG</strong>, maks 2 MB.</p>
                            @error('foto') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Informasi Dasar -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="namaLengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $guru->nama_lengkap) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('namaLengkap') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">NIP / Nomor Induk Pendidik</label>
                        <input type="text" wire:model="nip" name="nip" value="{{ old('nip', $guru->nip) }}"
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
                        <input type="text" wire:model="jabatan" name="jabatan" value="{{ old('jabatan', $guru->jabatan) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('jabatan') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tempat Lahir</label>
                        <input type="text" wire:model="tempatLahir" name="tempat_lahir" value="{{ old('tempat_lahir', $guru->tempat_lahir) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('tempatLahir') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Lahir</label>
                        <input type="date" wire:model="tanggalLahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $guru->tanggal_lahir?->format('Y-m-d')) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('tanggalLahir') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">No. HP / WhatsApp</label>
                        <input type="text" wire:model="noTelepon" name="no_telepon" value="{{ old('no_telepon', $guru->no_hp ?? $guru->no_telepon) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('noTelepon') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Email</label>
                        <input type="email" wire:model="email" name="email" value="{{ old('email', $guru->email) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('email') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status Keaktifan</label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="isActive" name="is_active" value="1"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-sm font-semibold text-slate-700">Pendidik Aktif Mengajar</span>
                    </label>
                </div>

                <div class="mb-6">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Tempat Tinggal</label>
                    <textarea wire:model="alamat" name="alamat" rows="2"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('alamat', $guru->alamat) }}</textarea>
                    @error('alamat') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                </div>

                <div class="pt-5 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('gurus.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                        Perbarui Data Guru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
