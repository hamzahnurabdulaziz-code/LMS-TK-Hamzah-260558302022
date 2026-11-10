<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl shadow-sm">
                        🧒
                    </span>
                    Tambah Data Santri (Siswa)
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Daftarkan peserta didik baru TKIT Al-Kautsar
                </p>
            </div>

            <a href="{{ route('siswa.index') }}"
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
                <div class="p-6 bg-gradient-to-r from-emerald-800 via-teal-800 to-amber-700 text-white">
                    <h3 class="text-xl font-bold">Formulir Pendaftaran Santri Baru</h3>
                    <p class="text-emerald-100/90 text-sm mt-0.5">Lengkapi identitas santri dan data orang tua/wali.</p>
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

                    <form action="{{ route('siswa.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- Foto Profil Santri JPG/JPEG -->
                        <div class="mb-6 pb-4 border-b border-slate-200">
                            <h4 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Pas Foto Profil Santri (JPG / JPEG)
                            </h4>
                            <div class="flex items-center gap-6 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <img id="siswa-foto-preview" src="https://ui-avatars.com/api/?name=Santri+Baru&background=059669&color=ffffff&bold=true" alt="Preview Foto" class="w-20 h-20 rounded-2xl object-cover border-2 border-emerald-500 shadow-md">
                                <div class="flex-1">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Unggah Pas Foto Santri</label>
                                    <input type="file" name="foto_profil" accept=".jpg,.jpeg,image/jpeg" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer" onchange="previewSiswaPhoto(this)">
                                    <p class="text-[11px] text-slate-500 mt-1">Format wajib .jpg / .jpeg, maksimal ukuran 2 MB. Pas foto digunakan untuk buku induk, rapor, dan identitas fisik santri.</p>
                                </div>
                            </div>
                        </div>

                        <script>
                            function previewSiswaPhoto(input) {
                                if (input.files && input.files[0]) {
                                    const reader = new FileReader();
                                    reader.onload = function(e) {
                                        document.getElementById('siswa-foto-preview').src = e.target.result;
                                    };
                                    reader.readAsDataURL(input.files[0]);
                                }
                            }
                        </script>

                        <!-- Identitas Santri -->
                        <div class="mb-6 pb-4 border-b border-slate-200">
                            <h4 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                1. Identitas Santri
                            </h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        NIS (Nomor Induk Siswa) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text"
                                           name="nis"
                                           value="{{ old('nis') }}"
                                           required
                                           placeholder="Contoh: TKIT-2611"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        NIK (Nomor Induk Kependudukan)
                                    </label>
                                    <input type="text"
                                           name="nik"
                                           value="{{ old('nik') }}"
                                           placeholder="16 digit NIK santri"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Nama Lengkap Santri <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text"
                                           name="nama_lengkap"
                                           value="{{ old('nama_lengkap') }}"
                                           required
                                           placeholder="Contoh: Muhammad Hafizh Al-Ghifari"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Jenis Kelamin <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="jenis_kelamin"
                                            required
                                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm bg-white">
                                        <option value="">-- Pilih Jenis Kelamin --</option>
                                        <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki (Ikhwan)</option>
                                        <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan (Akhwat)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Rombel / Kelas <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="kelas"
                                            required
                                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm bg-white">
                                        <option value="">-- Pilih Kelas --</option>
                                        <option value="TK-A Ar-Rahman" {{ old('kelas') == 'TK-A Ar-Rahman' ? 'selected' : '' }}>TK-A Ar-Rahman</option>
                                        <option value="TK-A Ar-Rahim" {{ old('kelas') == 'TK-A Ar-Rahim' ? 'selected' : '' }}>TK-A Ar-Rahim</option>
                                        <option value="TK-B Al-Fatih" {{ old('kelas') == 'TK-B Al-Fatih' ? 'selected' : '' }}>TK-B Al-Fatih</option>
                                        <option value="TK-B Al-Ikhlas" {{ old('kelas') == 'TK-B Al-Ikhlas' ? 'selected' : '' }}>TK-B Al-Ikhlas</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Tempat Lahir
                                    </label>
                                    <input type="text"
                                           name="tempat_lahir"
                                           value="{{ old('tempat_lahir') }}"
                                           placeholder="Contoh: Bandung"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Tanggal Lahir
                                    </label>
                                    <input type="date"
                                           name="tanggal_lahir"
                                           value="{{ old('tanggal_lahir') }}"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Agama
                                    </label>
                                    <input type="text"
                                           name="agama"
                                           value="{{ old('agama', 'Islam') }}"
                                           required
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Tahun Ajaran
                                    </label>
                                    <input type="text"
                                           name="tahun_ajaran"
                                           value="{{ old('tahun_ajaran', '2026/2027') }}"
                                           placeholder="2026/2027"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>
                            </div>
                        </div>

                        <!-- Data Orang Tua & Kontak -->
                        <div class="mb-6">
                            <h4 class="text-sm font-bold uppercase tracking-wider text-amber-800 mb-4 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                                2. Data Orang Tua / Wali & Alamat
                            </h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Nama Ayah Kandung
                                    </label>
                                    <input type="text"
                                           name="nama_ayah"
                                           value="{{ old('nama_ayah') }}"
                                           placeholder="Nama lengkap ayah"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Nama Ibu Kandung
                                    </label>
                                    <input type="text"
                                           name="nama_ibu"
                                           value="{{ old('nama_ibu') }}"
                                           placeholder="Nama lengkap ibu"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Nama Wali (Opsional)
                                    </label>
                                    <input type="text"
                                           name="nama_wali"
                                           value="{{ old('nama_wali') }}"
                                           placeholder="Diisi jika diasuh wali"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        No. Telepon / WhatsApp Ortu
                                    </label>
                                    <input type="text"
                                           name="no_telepon_orang_tua"
                                           value="{{ old('no_telepon_orang_tua') }}"
                                           placeholder="0813xxxxxxxx"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Alamat Tempat Tinggal
                                    </label>
                                    <textarea name="alamat"
                                              rows="3"
                                              placeholder="Alamat tempat tinggal santri..."
                                              class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">{{ old('alamat') }}</textarea>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Tanggal Masuk
                                    </label>
                                    <input type="date"
                                           name="tanggal_masuk"
                                           value="{{ old('tanggal_masuk', date('Y-m-d')) }}"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                                        Status Santri
                                    </label>
                                    <select name="status"
                                            required
                                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-sm bg-white">
                                        <option value="aktif" {{ old('status', 'aktif') == 'aktif' ? 'selected' : '' }}>Aktif Belajar</option>
                                        <option value="lulus" {{ old('status') == 'lulus' ? 'selected' : '' }}>Lulus (Alumni)</option>
                                        <option value="keluar" {{ old('status') == 'keluar' ? 'selected' : '' }}>Pindah / Keluar</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 pt-6 border-t border-slate-200 flex items-center justify-end gap-3">
                            <a href="{{ route('siswa.index') }}"
                               class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                                Batal
                            </a>
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-sm hover:from-emerald-700 hover:to-teal-700 transition shadow-lg shadow-emerald-600/25">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Simpan Data Santri
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
