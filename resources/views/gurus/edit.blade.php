<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl shadow-sm">
                        ✏️
                    </span>
                    Edit Data Guru
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Perbarui informasi pendidik: <strong class="text-emerald-700">{{ $guru->nama_lengkap }}</strong>
                </p>
            </div>

            <a href="{{ route('gurus.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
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
                    @if ($errors->any())
                        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                            <p class="font-bold flex items-center gap-2 mb-2">
                                <svg class="w-5 h-5 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                Mohon perbaiki isian form berikut:
                            </p>
                            <ul class="list-disc pl-6 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('gurus.update', $guru) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <!-- Foto Profil Guru JPG/JPEG -->
                        <div class="mb-6 pb-4 border-b border-slate-200">
                            <h4 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Pas Foto Profil Pendidik / Guru (JPG / JPEG)
                            </h4>
                            <div class="flex items-center gap-6 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <img id="guru-foto-preview" src="{{ $guru->foto_url }}" alt="{{ $guru->nama_lengkap }}" class="w-20 h-20 rounded-2xl object-cover border-2 border-emerald-500 shadow-md">
                                <div class="flex-1">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Pas Foto Pendidik</label>
                                    <input type="file" name="foto" accept=".jpg,.jpeg,image/jpeg" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer" onchange="previewGuruPhoto(this)">
                                    <p class="text-[11px] text-slate-500 mt-1">Format wajib .jpg / .jpeg, maksimal ukuran 2 MB. Foto lama akan diganti secara aman setelah foto baru berhasil disimpan.</p>
                                </div>
                            </div>
                        </div>

                        <script>
                            function previewGuruPhoto(input) {
                                if (input.files && input.files[0]) {
                                    const reader = new FileReader();
                                    reader.onload = function(e) {
                                        document.getElementById('guru-foto-preview').src = e.target.result;
                                    };
                                    reader.readAsDataURL(input.files[0]);
                                }
                            }
                        </script>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Nama Lengkap <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="nama_lengkap"
                                       value="{{ old('nama_lengkap', $guru->nama_lengkap) }}"
                                       required
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    NIP (Nomor Induk Pegawai)
                                </label>
                                <input type="text"
                                       name="nip"
                                       value="{{ old('nip', $guru->nip) }}"
                                       placeholder="18 digit NIP atau kosongkan"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Jabatan / Tugas Mengajar <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       name="jabatan"
                                       value="{{ old('jabatan', $guru->jabatan) }}"
                                       required
                                       placeholder="Contoh: Wali Kelas TK-A, Guru Tahfidz"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Jenis Kelamin <span class="text-rose-500">*</span>
                                </label>
                                <select name="jenis_kelamin"
                                        required
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm bg-white">
                                    <option value="P" {{ old('jenis_kelamin', $guru->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan (Ustadzah)</option>
                                    <option value="L" {{ old('jenis_kelamin', $guru->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki (Ustadz)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Tempat Lahir
                                </label>
                                <input type="text"
                                       name="tempat_lahir"
                                       value="{{ old('tempat_lahir', $guru->tempat_lahir) }}"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Tanggal Lahir
                                </label>
                                <input type="date"
                                       name="tanggal_lahir"
                                       value="{{ old('tanggal_lahir', optional($guru->tanggal_lahir)->format('Y-m-d')) }}"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Email
                                </label>
                                <input type="email"
                                       name="email"
                                       value="{{ old('email', $guru->email) }}"
                                       placeholder="nama@tkit-alkautsar.sch.id"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Nomor Telepon / WhatsApp
                                </label>
                                <input type="text"
                                       name="no_telepon"
                                       value="{{ old('no_telepon', $guru->no_telepon) }}"
                                       placeholder="0812xxxxxxxx"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Alamat Tempat Tinggal
                                </label>
                                <textarea name="alamat"
                                          rows="3"
                                          class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">{{ old('alamat', $guru->alamat) }}</textarea>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Status Keaktifan
                                </label>
                                <div class="flex items-center gap-6 mt-1">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="is_active" value="1" {{ old('is_active', $guru->is_active) ? 'checked' : '' }}
                                               class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                        <span class="text-sm font-medium text-slate-700">Aktif Mengajar</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="is_active" value="0" {{ !old('is_active', $guru->is_active) ? 'checked' : '' }}
                                               class="w-4 h-4 text-rose-600 focus:ring-rose-500 border-slate-300">
                                        <span class="text-sm font-medium text-slate-700">Non-Aktif / Cuti</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 pt-6 border-t border-slate-200 flex items-center justify-end gap-3">
                            <a href="{{ route('gurus.index') }}"
                               class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                                Batal
                            </a>
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-sm hover:from-emerald-700 hover:to-teal-700 transition shadow-lg shadow-emerald-600/25">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
