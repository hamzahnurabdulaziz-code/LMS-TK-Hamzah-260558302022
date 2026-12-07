<div class="max-w-4xl mx-auto space-y-6">
    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($anakList->count() > 1)
        <div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-xs flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold uppercase text-slate-400 px-2">Pilih Ananda:</span>
            @foreach($anakList as $anakOption)
                <button type="button"
                        wire:key="anak-switch-{{ $anakOption->id }}"
                        wire:click="selectAnak({{ $anakOption->id }})"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $selectedAnak?->id === $anakOption->id ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $anakOption->nama_lengkap }}
                </button>
            @endforeach
        </div>
    @endif

    @if($selectedAnak)
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
            <!-- TOP PROFILE HEADER -->
            <div class="bg-gradient-to-r from-emerald-800 via-teal-800 to-slate-900 p-6 sm:p-8 text-white flex flex-col sm:flex-row items-center gap-6">
                <div class="w-24 h-24 rounded-3xl bg-gradient-to-tr from-amber-400 to-emerald-400 p-1 flex-shrink-0 shadow-lg">
                    <div class="w-full h-full rounded-[22px] bg-slate-950 flex items-center justify-center font-black text-3xl text-amber-300">
                        {{ strtoupper(substr($selectedAnak->nama_lengkap, 0, 1)) }}
                    </div>
                </div>

                <div class="text-center sm:text-left">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-xs font-bold mb-2">
                        <span>Status: {{ ucfirst($selectedAnak->status) }}</span>
                    </div>
                    <h1 class="text-2xl font-extrabold text-white">{{ $selectedAnak->nama_lengkap }}</h1>
                    <p class="text-xs text-slate-300 mt-1">
                        NIS: <strong>{{ $selectedAnak->nis }}</strong> • NIK: {{ $selectedAnak->nik ?? '-' }}
                    </p>
                </div>
            </div>

            <!-- PROFILE DETAILS -->
            <div class="p-6 sm:p-8">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 pb-3 border-b border-slate-100 mb-4">
                    Informasi Akademik & Pribadi
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-xs">
                    <div>
                        <span class="text-slate-400 block mb-0.5">Rombongan Belajar / Kelas:</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $selectedAnak->kelasModel->nama_kelas ?? $selectedAnak->kelas }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block mb-0.5">Tahun Ajaran:</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $selectedAnak->tahun_ajaran ?? '2026/2027' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block mb-0.5">Jenis Kelamin:</span>
                        <span class="font-bold text-slate-800">{{ $selectedAnak->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block mb-0.5">Tempat & Tanggal Lahir:</span>
                        <span class="font-bold text-slate-800">{{ $selectedAnak->tempat_lahir }}, {{ $selectedAnak->tanggal_lahir ? $selectedAnak->tanggal_lahir->format('d F Y') : '-' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block mb-0.5">Tanggal Masuk Sekolah:</span>
                        <span class="font-bold text-slate-800">{{ $selectedAnak->tanggal_masuk ? $selectedAnak->tanggal_masuk->format('d F Y') : '-' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block mb-0.5">Agama:</span>
                        <span class="font-bold text-slate-800">{{ $selectedAnak->agama ?? 'Islam' }}</span>
                    </div>

                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block mb-0.5">Alamat Tempat Tinggal:</span>
                        <span class="font-semibold text-slate-800">{{ $selectedAnak->alamat ?? '-' }}</span>
                    </div>
                </div>

                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 pb-3 border-b border-slate-100 mt-8 mb-4">
                    Informasi Orang Tua / Wali
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-xs">
                    <div>
                        <span class="text-slate-400 block mb-0.5">Nama Ayah:</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $selectedAnak->nama_ayah ?? '-' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block mb-0.5">Nama Ibu:</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $selectedAnak->nama_ibu ?? '-' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block mb-0.5">Nomor Telepon / WhatsApp:</span>
                        <span class="font-bold text-emerald-700 text-sm">{{ $selectedAnak->no_hp_orang_tua ?: ($selectedAnak->no_telepon_orang_tua ?? '-') }}</span>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="p-8 text-center bg-white rounded-3xl border border-slate-200 text-slate-600 text-xs space-y-2">
            <p class="font-bold text-slate-800">
                @if(($pendingCount ?? 0) > 0 || ($wali?->verification_status ?? '') === 'menunggu_verifikasi')
                    Akun Anda Sedang Menunggu Verifikasi Sekolah
                @else
                    Belum Ada Data Santri Tertaut
                @endif
            </p>
            <p class="text-slate-500 max-w-md mx-auto">
                Demi keamanan privasi anak didik, informasi profil santri hanya ditampilkan setelah verifikasi email wali atau persetujuan resmi Administrator sekolah.
            </p>
        </div>
    @endif

    @if(Auth::user()?->isWaliMurid())
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-xs space-y-4 text-xs">
            <div>
                <h3 class="text-sm font-extrabold text-slate-800">Ajukan Penautan Santri / Tambah Anak</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Memiliki lebih dari satu putra/putri di TKIT Al-Kautsar? Ajukan penautan data ananda di bawah ini.
                </p>
            </div>

            <form wire:submit="submitChildLinkRequest" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label for="reqChildName" class="block font-bold text-slate-600 mb-1">Nama Lengkap Ananda <span class="text-rose-500">*</span></label>
                    <input id="reqChildName" type="text" wire:model="child_name" required placeholder="Nama lengkap santri..." class="w-full rounded-xl border border-slate-300 p-2.5">
                    @error('child_name') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reqChildId" class="block font-bold text-slate-600 mb-1">NIS / NISN / NIK</label>
                    <input id="reqChildId" type="text" wire:model="child_identifier" placeholder="Opsional" class="w-full rounded-xl border border-slate-300 p-2.5">
                    @error('child_identifier') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reqChildDob" class="block font-bold text-slate-600 mb-1">Tanggal Lahir</label>
                    <input id="reqChildDob" type="date" max="{{ date('Y-m-d') }}" wire:model="child_birth_date" class="w-full rounded-xl border border-slate-300 p-2.5">
                    @error('child_birth_date') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reqHubungan" class="block font-bold text-slate-600 mb-1">Hubungan</label>
                    <select id="reqHubungan" wire:model="hubungan" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="Ayah">Ayah</option>
                        <option value="Ibu">Ibu</option>
                        <option value="Wali">Wali</option>
                        <option value="Orang Tua">Orang Tua</option>
                    </select>
                </div>
                <div class="sm:col-span-3 flex justify-end">
                    <button type="submit" wire:loading.attr="disabled" wire:target="submitChildLinkRequest" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-50">
                        + Ajukan Penautan Anak
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
