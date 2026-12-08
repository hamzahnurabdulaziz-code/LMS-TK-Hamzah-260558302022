<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-emerald-800 via-teal-800 to-amber-700 text-white">
            <h3 class="text-xl font-bold">Formulir Pendaftaran Santri Baru</h3>
            <p class="text-emerald-100/90 text-sm mt-0.5">Lengkapi identitas santri dan data orang tua/wali.</p>
        </div>

        <div class="p-6 sm:p-8">
            <form wire:submit.prevent="save" action="{{ route('siswa.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- Foto Profil Santri JPG/JPEG -->
                <div class="mb-6 pb-4 border-b border-slate-200">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        Pas Foto Profil Santri (JPG / JPEG / PNG / WebP)
                    </h4>
                    <div class="flex items-center gap-6 p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="w-20 h-20 rounded-2xl bg-slate-200 border-2 border-dashed border-slate-300 flex items-center justify-center text-slate-400 text-2xl flex-shrink-0 overflow-hidden">
                            @if($foto || $foto_profil)
                                <img src="{{ ($foto_profil ?? $foto)->temporaryUrl() }}" alt="Preview Foto" class="w-full h-full object-cover">
                            @else
                                🧒
                            @endif
                        </div>
                        <div class="flex-1">
                            <input type="file" wire:model="foto_profil" name="foto_profil" id="fotoSiswaInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition">
                            <p class="text-[11px] text-slate-400 mt-1">Format resmi yang diizinkan: <strong>.JPG, .JPEG, .PNG, .WebP</strong>, ukuran maksimal 2 MB.</p>
                            @error('foto_profil') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                            @error('foto') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Data Pribadi Santri -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Lengkap Santri <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Nama lengkap sesuai akta kelahiran"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nama_lengkap') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Panggilan</label>
                        <input type="text" wire:model="nama_panggilan" name="nama_panggilan" value="{{ old('nama_panggilan') }}" placeholder="Nama panggilan santri"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nama_panggilan') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">NIS (Nomor Induk Siswa) <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="nis" name="nis" value="{{ old('nis') }}" required placeholder="Nomor induk siswa unik"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nis') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">NISN (Opsional, 10 Digit)</label>
                        <input type="text" wire:model="nisn" name="nisn" value="{{ old('nisn') }}" inputmode="numeric" maxlength="10" placeholder="10 digit NISN jika sudah diterbitkan"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nisn') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">NIK (Nomor Induk Kependudukan)</label>
                        <input type="text" wire:model="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" placeholder="Tepat 16 digit NIK dari Kartu Keluarga"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">Opsional; jika diisi wajib tepat 16 digit angka (disimpan sebagai teks).</p>
                        @error('nik') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Jenis Kelamin <span class="text-rose-500">*</span></label>
                        <select wire:model="jenis_kelamin" name="jenis_kelamin" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                        @error('jenis_kelamin') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Rombongan Belajar (Kelas)</label>
                        <select wire:model="kelas_id" name="kelas_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($kelasList as $kelas)
                                <option wire:key="siswa-create-kelas-{{ $kelas->id }}" value="{{ $kelas->id }}">
                                    {{ $kelas->nama_kelas }} ({{ $kelas->tahun_ajaran }})
                                </option>
                            @endforeach
                        </select>
                        @if($kelasList->isEmpty())
                            <div class="mt-2 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800">
                                <p class="font-bold">Belum ada kelas aktif yang tersedia.</p>
                                @can('create', \App\Models\Kelas::class)
                                    <a href="{{ route('kelas.index') }}" class="font-bold text-emerald-700 hover:underline">Tambah Data Kelas →</a>
                                @else
                                    <p>Hubungi Administrator sekolah untuk penugasan kelas ampuan.</p>
                                @endcan
                            </div>
                        @endif
                        @error('kelas_id') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tempat Lahir</label>
                        <input type="text" wire:model="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" placeholder="Contoh: Bekasi"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('tempat_lahir') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Lahir</label>
                        <input type="date" wire:model="tanggal_lahir" name="tanggal_lahir" max="{{ date('Y-m-d') }}" value="{{ old('tanggal_lahir') }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('tanggal_lahir') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Data Orang Tua & Kontak -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6 pt-4 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Ayah Kandung</label>
                        <input type="text" wire:model="nama_ayah" name="nama_ayah" value="{{ old('nama_ayah') }}" placeholder="Nama lengkap ayah"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nama_ayah') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Ibu Kandung</label>
                        <input type="text" wire:model="nama_ibu" name="nama_ibu" value="{{ old('nama_ibu') }}" placeholder="Nama lengkap ibu"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nama_ibu') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">No. HP Orang Tua / WhatsApp</label>
                        <input type="text" wire:model="no_hp_orang_tua" name="no_hp_orang_tua" value="{{ old('no_hp_orang_tua') }}" placeholder="Contoh: 081234567890"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('no_hp_orang_tua') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Email Resmi Orang Tua / Wali (Opsional)</label>
                        <input type="email" wire:model="email_wali" name="email_wali" value="{{ old('email_wali') }}" placeholder="ortu@email.com (untuk verifikasi otomatis)"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('email_wali') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status Santri</label>
                        <select wire:model="status" name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="aktif">Aktif</option>
                            <option value="lulus">Lulus</option>
                            <option value="keluar">Keluar</option>
                            <option value="pindah">Pindah</option>
                        </select>
                        @error('status') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Domisili</label>
                    <textarea wire:model="alamat" name="alamat" rows="2" placeholder="Alamat lengkap tempat tinggal santri..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">{{ old('alamat') }}</textarea>
                    @error('alamat') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                </div>

                <div class="pt-5 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('siswa.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition disabled:opacity-60">
                        <span wire:loading.remove wire:target="save">Simpan Data Santri</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
