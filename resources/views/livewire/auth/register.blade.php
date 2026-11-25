<div>
    <div class="mb-5 text-center">
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">Pendaftaran Pengguna Baru</h2>
        <p class="text-xs text-slate-500 mt-1">Sistem Informasi Manajemen TKIT Al-Kautsar</p>
    </div>

    <!-- Pilihan Peran: Wali Santri vs Guru -->
    <div class="mb-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
            Daftar Sebagai:
        </label>
    </div>
    <div class="mb-5 p-1 bg-slate-100 rounded-2xl border border-slate-200 grid grid-cols-2 gap-1">
        <button type="button"
                wire:click="$set('role', 'wali_murid')"
                class="py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 {{ $role === 'wali_murid' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
            <span>👨‍👩‍👦</span>
            <span>Wali Santri</span>
        </button>
        <button type="button"
                wire:click="$set('role', 'guru')"
                class="py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 {{ $role === 'guru' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
            <span>👩‍🏫</span>
            <span>Guru / Pendidik</span>
        </button>
    </div>

    <form wire:submit="register" class="space-y-4">
        @csrf
        <!-- Nama Lengkap -->
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Nama Lengkap & Gelar <span class="text-rose-500">*</span>
            </label>
            <input type="text"
                   wire:model="name"
                   placeholder="Contoh: Ayah Fatih / Ustadzah Fatimah, S.Pd"
                   class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('name') border-rose-500 @enderror">
            @error('name') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <!-- Email -->
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Alamat Email Aktif <span class="text-rose-500">*</span>
            </label>
            <input type="email"
                   wire:model="email"
                   placeholder="nama@email.com"
                   class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('email') border-rose-500 @enderror">
            @error('email') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <!-- Password & Confirmation -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                <x-forms.password-input
                    id="password"
                    name="password"
                    wire:model="password"
                    required
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter..."
                    :error="$errors->has('password')"
                />
                @error('password') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Konfirmasi Sandi <span class="text-rose-500">*</span>
                </label>
                <x-forms.password-input
                    id="password_confirmation"
                    name="password_confirmation"
                    wire:model="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi..."
                    :error="$errors->has('password_confirmation')"
                />
            </div>
        </div>

        <!-- No HP & Alamat -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Nomor WhatsApp / HP <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       wire:model="no_hp"
                       placeholder="0812xxxx"
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('no_hp') border-rose-500 @enderror">
                @error('no_hp') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>

            @if($role === 'wali_murid')
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                        Hubungan dengan Santri <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model="hubungan"
                            class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500">
                        <option value="Ayah">Ayah Kandung</option>
                        <option value="Ibu">Ibu Kandung</option>
                        <option value="Wali">Wali / Keluarga</option>
                    </select>
                </div>
            @else
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                        NIP / Nomor Induk Guru <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           wire:model="nip"
                           placeholder="19890615..."
                           class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('nip') border-rose-500 @enderror">
                    @error('nip') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
            @endif
        </div>

        @if($role === 'wali_murid')
            <!-- Tautkan Santri -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Tautkan Santri Terdaftar <span class="text-rose-500">*</span>
                </label>
                <select wire:model="siswa_id"
                        class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('siswa_id') border-rose-500 @enderror">
                    <option value="">-- Pilih Santri Ananda --</option>
                    @foreach($siswas as $s)
                        <option value="{{ $s->id }}">
                            {{ $s->nama_lengkap }} (NIS: {{ $s->nis }}) - {{ $s->kelasModel->nama_kelas ?? ($s->kelas ?? 'TKIT') }}
                        </option>
                    @endforeach
                </select>
                @error('siswa_id') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>
        @endif

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Alamat Domisili <span class="text-rose-500">*</span>
            </label>
            <textarea wire:model="alamat"
                      rows="2"
                      placeholder="Alamat tempat tinggal lengkap..."
                      class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-emerald-500 @error('alamat') border-rose-500 @enderror"></textarea>
            @error('alamat') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2">
            <span wire:loading.remove>Daftar Sekarang →</span>
            <span wire:loading>Memproses Pendaftaran...</span>
        </button>

        <div class="pt-3 text-center border-t border-slate-100">
            <p class="text-xs text-slate-500">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="font-bold text-emerald-700 hover:underline">
                    Masuk ke Sistem
                </a>
            </p>
        </div>
    </form>
</div>
