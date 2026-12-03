<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-emerald-800 to-teal-800 text-white flex items-center justify-between gap-4">
            <div>
                <span class="inline-block px-3 py-1 bg-white/20 rounded-full text-xs font-semibold text-emerald-100 mb-2">
                    NIP: {{ $guru->nip ?? 'Belum ada NIP' }}
                </span>
                <h1 class="text-xl font-bold">{{ $guru->nama_lengkap }}</h1>
                <p class="text-emerald-100/90 text-sm mt-0.5">Jabatan: {{ $guru->jabatan }}</p>
            </div>
            <a href="{{ route('gurus.index') }}" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition">
                ← Kembali
            </a>
        </div>

        <div class="p-6 sm:p-8">
            <form wire:submit="update" action="{{ route('gurus.update', $guru) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Pas Foto Profil Guru -->
                <div class="mb-6 pb-4 border-b border-slate-200">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        <span>Pas Foto Profil Pendidik</span>
                    </h2>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="w-20 h-20 rounded-2xl bg-white border border-slate-300 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-xs">
                            @if($foto)
                                <img src="{{ $foto->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover">
                            @elseif($guru->foto)
                                <img src="{{ $guru->foto_url }}" alt="{{ $guru->nama_lengkap }}" class="w-full h-full object-cover">
                            @else
                                <span class="text-2xl text-slate-400" aria-hidden="true">📷</span>
                            @endif
                        </div>
                        <div class="flex-1">
                            <label for="fotoGuruInputEdit" class="block text-xs font-bold text-slate-700 mb-1">Perbarui Foto (Opsional)</label>
                            <input type="file" wire:model="foto" name="foto" id="fotoGuruInputEdit" accept=".jpg,.jpeg,.png,.webp"
                                   class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition">
                            @error('foto') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Informasi Dasar -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                    <div>
                        <label for="editNama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                        <input id="editNama" type="text" wire:model="namaLengkap" name="nama_lengkap" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('namaLengkap') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="editNip" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">NIP (Opsional)</label>
                        <input id="editNip" type="text" wire:model="nip" name="nip" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        @error('nip') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="editJk" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Jenis Kelamin <span class="text-rose-500">*</span></label>
                        <select id="editJk" wire:model="jenisKelamin" name="jenis_kelamin" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                            <option value="P">Perempuan (Ustadzah)</option>
                            <option value="L">Laki-laki (Ustadz)</option>
                        </select>
                        @error('jenisKelamin') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="editJabatan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Jabatan <span class="text-rose-500">*</span></label>
                        <input id="editJabatan" type="text" wire:model="jabatan" name="jabatan" @disabled(!$canManage) required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none disabled:bg-slate-50">
                        @error('jabatan') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="editTempatLahir" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tempat Lahir</label>
                        <input id="editTempatLahir" type="text" wire:model="tempatLahir" name="tempat_lahir" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                    </div>

                    <div>
                        <label for="editTglLahir" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Lahir</label>
                        <input id="editTglLahir" type="date" wire:model="tanggalLahir" name="tanggal_lahir" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                    </div>

                    <div>
                        <label for="editHp" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">No. HP / WhatsApp</label>
                        <input id="editHp" type="text" inputmode="tel" wire:model="noTelepon" name="no_telepon" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                    </div>

                    <div>
                        <label for="editEmail" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Email</label>
                        <input id="editEmail" type="email" wire:model="email" name="email" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">Perubahan email akun terverifikasi akan mengirim tautan konfirmasi terlebih dahulu.</p>
                        @error('email') <span class="text-xs text-rose-500 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="editTglMulai" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Mulai Mengajar</label>
                        <input id="editTglMulai" type="date" wire:model="tanggalMulaiMengajar" name="tanggal_mulai_mengajar" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                    </div>

                    @if($canManage)
                        <div>
                            <label for="editStatusGuru" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status Guru</label>
                            <select id="editStatusGuru" wire:model="statusGuru" name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                                <option value="aktif">Aktif</option>
                                <option value="tidak_aktif">Tidak Aktif</option>
                                <option value="arsip">Arsip</option>
                            </select>
                        </div>

                        <div>
                            <label for="editWaliKelas" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Penugasan Wali Kelas Aktif</label>
                            <select id="editWaliKelas" wire:model="waliKelasId" name="wali_kelas_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                                <option value="">-- Tidak Mengubah / Tanpa Kelas --</option>
                                @foreach($kelasOptions as $kls)
                                    <option wire:key="guru-edit-kelas-{{ $kls->id }}" value="{{ $kls->id }}">{{ $kls->nama_kelas }} ({{ $kls->tahunAjaran?->nama ?? $kls->tahun_ajaran }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="editTa" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tahun Ajaran Penugasan</label>
                            <select id="editTa" wire:model="tahunAjaranId" name="tahun_ajaran_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                                @foreach($tahunAjaranOptions as $ta)
                                    <option wire:key="guru-edit-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                @if($isAdmin && (!$guru->user || !$guru->user->isAdmin()))
                    <div class="mb-6 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer text-xs">
                            <input type="checkbox" wire:model="canManageTeachers" class="rounded text-emerald-600 focus:ring-emerald-500">
                            <span class="font-bold text-slate-700">Izinkan guru ini mengelola data Tenaga Pendidik (Koordinator SDM)</span>
                        </label>
                    </div>
                @endif

                <div class="mb-6">
                    <label for="editAlamat" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Alamat Tempat Tinggal</label>
                    <textarea id="editAlamat" wire:model="alamat" name="alamat" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none"></textarea>
                </div>

                <div class="pt-5 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('gurus.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </a>
                    <button type="submit" wire:loading.attr="disabled" wire:target="update" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        <span wire:loading.remove wire:target="update">Perbarui Data Guru</span>
                        <span wire:loading wire:target="update">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
