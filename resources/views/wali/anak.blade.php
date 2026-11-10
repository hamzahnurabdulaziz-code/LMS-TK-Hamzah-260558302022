<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Profil & Identitas Ananda
            </h2>
            <p class="text-xs text-slate-500">Data pribadi santri cilik yang terdaftar di TKIT Al-Kautsar</p>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">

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
                            <span class="font-bold text-emerald-700 text-sm">{{ $selectedAnak->no_telepon_orang_tua ?? '-' }}</span>
                        </div>
                    </div>
                </div>

            </div>
        @else
            <div class="p-8 text-center bg-white rounded-3xl border border-slate-200 text-slate-400 text-xs">
                Data santri tidak ditemukan.
            </div>
        @endif

    </div>
</x-app-layout>
