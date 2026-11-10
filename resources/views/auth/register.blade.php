<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-xl font-extrabold text-slate-800 tracking-tight">Pendaftaran Akun Baru</h2>
        <p class="text-xs text-slate-500 mt-1">Sistem Informasi Terintegrasi TKIT Al-Kautsar</p>
    </div>

    <form method="POST" action="{{ route('register', [], false) }}" class="space-y-4">
        @csrf

        <!-- PILIHAN PERAN PENDAFTAR -->
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2 text-center">
                Daftar Sebagai:
            </label>
            <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-2xl border border-slate-200">
                <button type="button"
                        id="tabWali"
                        onclick="switchRegisterRole('wali_murid')"
                        class="py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 bg-emerald-600 text-white shadow-sm">
                    <span>👨‍👩‍👧</span>
                    <span>Wali Santri</span>
                </button>
                <button type="button"
                        id="tabGuru"
                        onclick="switchRegisterRole('guru')"
                        class="py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5">
                    <span>👩‍🏫</span>
                    <span>Guru / Pendidik</span>
                </button>
            </div>
            <input type="hidden" name="role" id="roleInput" value="wali_murid">
        </div>

        <!-- NAMA LENGKAP -->
        <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                <span id="nameLabel">Nama Lengkap Orang Tua / Wali</span> <span class="text-rose-500">*</span>
            </label>
            <input id="name"
                   type="text"
                   name="name"
                   value="{{ old('name') }}"
                   required
                   autocomplete="name"
                   placeholder="Misal: Bapak Rahmat Hidayat, S.T"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 placeholder-slate-400">
            <x-input-error :messages="$errors->get('name')" class="mt-1 text-xs text-rose-600" />
        </div>

        <!-- ALAMAT EMAIL -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                Alamat Email (Untuk Tautan Akun) <span class="text-rose-500">*</span>
            </label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autocomplete="username"
                   placeholder="nama@email.com"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 placeholder-slate-400">
            <x-input-error :messages="$errors->get('email')" class="mt-1 text-xs text-rose-600" />
        </div>

        <!-- NOMOR HP / WHATSAPP -->
        <div>
            <label for="no_hp" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                Nomor WhatsApp / HP Aktif <span class="text-rose-500">*</span>
            </label>
            <input id="no_hp"
                   type="text"
                   name="no_hp"
                   value="{{ old('no_hp') }}"
                   required
                   placeholder="081234567890"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800 placeholder-slate-400">
            <x-input-error :messages="$errors->get('no_hp')" class="mt-1 text-xs text-rose-600" />
        </div>

        <!-- KHUSUS FORM WALI MURID: TAUTKAN DATA SANTRI -->
        <div id="sectionWali" class="space-y-4 pt-2 border-t border-slate-100">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="hubungan" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Hubungan dengan Santri <span class="text-rose-500">*</span>
                    </label>
                    <select id="hubungan"
                            name="hubungan"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 text-slate-800">
                        <option value="Ayah" {{ old('hubungan') == 'Ayah' ? 'selected' : '' }}>Ayah</option>
                        <option value="Ibu" {{ old('hubungan') == 'Ibu' ? 'selected' : '' }}>Ibu</option>
                        <option value="Wali" {{ old('hubungan') == 'Wali' ? 'selected' : '' }}>Wali / Saudara</option>
                    </select>
                </div>

                <div>
                    <label for="siswa_id" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Tautkan Santri Terdaftar
                    </label>
                    <select id="siswa_id"
                            name="siswa_id"
                            onchange="checkSantriSelect(this.value)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 text-slate-800">
                        <option value="">-- Pilih Nama Santri --</option>
                        @foreach($siswas as $s)
                            <option value="{{ $s->id }}" {{ old('siswa_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->nama_lengkap }} ({{ $s->nis }}) - {{ $s->kelasModel->nama_kelas ?? 'TKIT' }}
                            </option>
                        @endforeach
                        <option value="new">+ Daftarkan Santri Baru</option>
                    </select>
                </div>
            </div>

            <!-- Bagian Santri Baru jika belum ada di database -->
            <div id="newSantriBox" class="hidden p-3.5 rounded-2xl bg-amber-50 border border-amber-200/80 space-y-3">
                <p class="text-[11px] font-bold text-amber-900 flex items-center gap-1.5">
                    <span>👶</span> Identitas Santri Baru yang Akan Didaftarkan:
                </p>
                <div>
                    <input type="text"
                           name="nama_santri_baru"
                           placeholder="Nama Lengkap Calon Santri..."
                           class="w-full px-3 py-2 rounded-xl border border-amber-300 text-xs focus:ring-2 focus:ring-amber-500">
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <select name="jk_santri_baru" class="w-full px-2.5 py-2 rounded-xl border border-amber-300 text-xs">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <input type="date" name="tgl_lahir_santri_baru" class="w-full px-2.5 py-2 rounded-xl border border-amber-300 text-xs">
                    </div>
                </div>
            </div>
        </div>

        <!-- KHUSUS FORM GURU -->
        <div id="sectionGuru" class="hidden space-y-4 pt-2 border-t border-slate-100">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="nip" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        NIP / NUPTK (Opsional)
                    </label>
                    <input id="nip"
                           type="text"
                           name="nip"
                           value="{{ old('nip') }}"
                           placeholder="19890615..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 text-slate-800">
                    <x-input-error :messages="$errors->get('nip')" class="mt-1 text-xs text-rose-600" />
                </div>

                <div>
                    <label for="jenis_kelamin" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Jenis Kelamin <span class="text-rose-500">*</span>
                    </label>
                    <select id="jenis_kelamin"
                            name="jenis_kelamin"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 text-slate-800">
                        <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan (Ustadzah)</option>
                        <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki (Ustadz)</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="jabatan" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Tugas / Jabatan Pendidik <span class="text-rose-500">*</span>
                </label>
                <input id="jabatan"
                       type="text"
                       name="jabatan"
                       value="{{ old('jabatan', 'Guru Kelas') }}"
                       placeholder="Misal: Wali Kelas TK-A, Guru Tahfidz, dsb"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 text-slate-800">
                <x-input-error :messages="$errors->get('jabatan')" class="mt-1 text-xs text-rose-600" />
            </div>
        </div>

        <!-- ALAMAT -->
        <div>
            <label for="alamat" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                Alamat Domisili
            </label>
            <textarea id="alamat"
                      name="alamat"
                      rows="2"
                      placeholder="Kabupaten / Kota Bekasi..."
                      class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800">{{ old('alamat') }}</textarea>
            <x-input-error :messages="$errors->get('alamat')" class="mt-1 text-xs text-rose-600" />
        </div>

        <!-- KATA SANDI -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       placeholder="••••••••"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800">
                <x-input-error :messages="$errors->get('password')" class="mt-1 text-xs text-rose-600" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Konfirmasi Sandi <span class="text-rose-500">*</span>
                </label>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="••••••••"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition shadow-xs text-slate-800">
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1 text-xs text-rose-600" />
            </div>
        </div>

        <!-- TOMBOL DAFTAR -->
        <div class="pt-3">
            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold text-sm shadow-lg shadow-emerald-700/25 transition flex items-center justify-center gap-2">
                <span>Daftarkan Akun & Tautkan</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>

        <!-- LINK SUDAH PUNYA AKUN -->
        <div class="text-center pt-2">
            <span class="text-xs text-slate-500">Sudah memiliki akun terdaftar?</span>
            <a href="{{ route('login') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline ms-1">
                Masuk di Sini
            </a>
        </div>
    </form>

    <script>
        function switchRegisterRole(role) {
            const tabWali = document.getElementById('tabWali');
            const tabGuru = document.getElementById('tabGuru');
            const roleInput = document.getElementById('roleInput');
            const secWali = document.getElementById('sectionWali');
            const secGuru = document.getElementById('sectionGuru');
            const nameLabel = document.getElementById('nameLabel');
            const nameInput = document.getElementById('name');

            roleInput.value = role;

            if (role === 'wali_murid') {
                tabWali.className = "py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 bg-emerald-600 text-white shadow-sm";
                tabGuru.className = "py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5";
                secWali.classList.remove('hidden');
                secGuru.classList.add('hidden');
                nameLabel.innerText = "Nama Lengkap Orang Tua / Wali";
                nameInput.placeholder = "Misal: Bapak Rahmat Hidayat, S.T";
            } else {
                tabGuru.className = "py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 bg-emerald-600 text-white shadow-sm";
                tabWali.className = "py-2.5 px-3 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5";
                secGuru.classList.remove('hidden');
                secWali.classList.add('hidden');
                nameLabel.innerText = "Nama Lengkap Pendidik (dengan gelar)";
                nameInput.placeholder = "Misal: Ustadzah Siti Fatimah, S.Pd.I";
            }
        }

        function checkSantriSelect(val) {
            const box = document.getElementById('newSantriBox');
            if (val === 'new') {
                box.classList.remove('hidden');
            } else {
                box.classList.add('hidden');
            }
        }
    </script>
</x-guest-layout>
