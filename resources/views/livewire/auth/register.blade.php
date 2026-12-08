<div>
    <div class="mb-5 text-center">
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">Pendaftaran Akun Wali Santri</h2>
        <p class="text-xs text-slate-500 mt-1">Sistem Informasi Manajemen TKIT Al-Kautsar</p>
    </div>

    <div class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
        <p class="font-bold">Pendaftaran Mandiri Wali Santri</p>
        <p class="mt-1 text-emerald-800 leading-relaxed">
            Orang tua / Wali dapat mendaftar mandiri dengan mengisi nama ananda atau memasukkan <strong>Kode Undangan</strong> dari sekolah. Penautan data anak diaktifkan setelah verifikasi email dan pencocokan bukti yang sah atau persetujuan Administrator. Akun Tenaga Pendidik (Guru) dibuat khusus oleh Administrator.
        </p>
    </div>

    <form wire:submit="register" class="space-y-4">
        @csrf

        <!-- Informasi Santri yang Ditautkan (Self-Service) -->
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
            <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600">
                Identitas Santri / Ananda
            </p>
            <div>
                <label for="child_name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Nama Lengkap Anak @if(trim($kode_undangan) === '') <span class="text-rose-500">*</span> @endif
                </label>
                <input id="child_name"
                       type="text"
                       wire:model="child_name"
                       placeholder="Contoh: Muhammad Fatih Al-Kautsar"
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('child_name') border-rose-500 @enderror">
                @error('child_name') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="child_identifier" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                        NIS / NISN / NIK Anak (Opsional)
                    </label>
                    <input id="child_identifier"
                           type="text"
                           wire:model="child_identifier"
                           placeholder="Masukkan jika sudah mengetahui"
                           class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('child_identifier') border-rose-500 @enderror">
                    @error('child_identifier') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="child_birth_date" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                        Tanggal Lahir Anak (Opsional)
                    </label>
                    <input id="child_birth_date"
                           type="date"
                           max="{{ date('Y-m-d') }}"
                           wire:model="child_birth_date"
                           class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('child_birth_date') border-rose-500 @enderror">
                    @error('child_birth_date') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Kode Undangan Sekolah (Opsional) -->
            <div>
                <label for="kode_undangan" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Kode Undangan Wali Santri <span class="text-slate-400 font-normal normal-case">(Opsional — jika diberi pihak TU)</span>
                </label>
                <input id="kode_undangan"
                       type="text"
                       wire:model.live="kode_undangan"
                       autocomplete="off"
                       placeholder="Kosongkan jika mendaftar mandiri tanpa kode"
                       class="w-full text-xs font-mono uppercase rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('kode_undangan') border-rose-500 @enderror">
                @error('kode_undangan') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Nama Lengkap -->
        <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Nama Lengkap Wali <span class="text-rose-500">*</span>
            </label>
            <input id="name"
                   type="text"
                   wire:model="name"
                   required
                   placeholder="Contoh: Ayah Fatih / Bunda Aisyah"
                   class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('name') border-rose-500 @enderror">
            @error('name') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Alamat Email Aktif <span class="text-rose-500">*</span>
            </label>
            <input id="email"
                   type="email"
                   wire:model="email"
                   required
                   placeholder="nama@email.com"
                   class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('email') border-rose-500 @enderror">
            @error('email') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <!-- Password & Confirmation -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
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
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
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

        <!-- No HP & Hubungan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="no_hp" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Nomor WhatsApp / HP <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                </label>
                <input id="no_hp"
                       type="text"
                       wire:model="no_hp"
                       placeholder="0812xxxx"
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500 @error('no_hp') border-rose-500 @enderror">
                @error('no_hp') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="hubungan" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                    Hubungan dengan Santri <span class="text-rose-500">*</span>
                </label>
                <select id="hubungan"
                        wire:model="hubungan"
                        class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500">
                    <option value="Ayah">Ayah Kandung</option>
                    <option value="Ibu">Ibu Kandung</option>
                    <option value="Orang Tua">Orang Tua</option>
                    <option value="Wali">Wali / Keluarga</option>
                </select>
                @error('hubungan') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="alamat" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                Alamat Domisili <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
            </label>
            <textarea id="alamat"
                      wire:model="alamat"
                      rows="2"
                      placeholder="Alamat tempat tinggal lengkap..."
                      class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-emerald-500 @error('alamat') border-rose-500 @enderror"></textarea>
            @error('alamat') <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
                wire:loading.attr="disabled"
                wire:target="register"
                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2">
            <span wire:loading.remove wire:target="register">Daftar Akun Wali Santri →</span>
            <span wire:loading wire:target="register">Memproses Pendaftaran...</span>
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
