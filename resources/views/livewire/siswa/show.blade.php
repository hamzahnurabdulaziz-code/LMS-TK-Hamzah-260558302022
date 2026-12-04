<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white rounded-3xl border border-slate-200/90 overflow-hidden shadow-xs">
        <div class="p-6 sm:p-8 bg-gradient-to-r from-emerald-800 via-teal-800 to-amber-700 text-white flex flex-col sm:flex-row items-center gap-6">
            <div class="w-24 h-24 rounded-2xl bg-white/20 p-1 flex-shrink-0">
                @if($siswa->foto || $siswa->foto_profil)
                    <img src="{{ $siswa->foto_url }}" alt="{{ $siswa->nama_lengkap }}" class="w-full h-full object-cover rounded-xl">
                @else
                    <div class="w-full h-full rounded-xl bg-slate-950 flex items-center justify-center text-3xl font-bold text-amber-300">
                        {{ substr($siswa->nama_lengkap, 0, 2) }}
                    </div>
                @endif
            </div>

            <div class="text-center sm:text-left flex-1 min-w-0">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-white/20 text-white">
                        {{ $siswa->kelasModel?->nama_kelas ?? ($siswa->kelas ?? 'TKIT Al-Kautsar') }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-400 text-slate-950">
                        {{ ucfirst($siswa->status) }}
                    </span>
                </div>
                <h2 class="text-2xl font-extrabold text-white truncate">{{ $siswa->nama_lengkap }}</h2>
                <p class="text-xs text-amber-200 mt-0.5">NIS: {{ $siswa->nis ?? '-' }} • NIK: {{ $siswa->nik ?? '-' }}</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('siswa.edit', $siswa) }}"
                   class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs shadow-sm transition">
                    Edit Data
                </a>
                <a href="{{ route('siswa.index') }}"
                   class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition">
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
            <div class="space-y-4">
                <h4 class="font-extrabold uppercase text-slate-400 text-[10px] tracking-wider">Biodata Santri</h4>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                    <p class="flex justify-between"><span class="text-slate-400">Nama Panggilan:</span> <span class="font-bold text-slate-800">{{ $siswa->nama_panggilan ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Jenis Kelamin:</span> <span class="font-bold text-slate-800">{{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Tempat Lahir:</span> <span class="font-bold text-slate-800">{{ $siswa->tempat_lahir ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Tanggal Lahir:</span> <span class="font-bold text-slate-800">{{ $siswa->tanggal_lahir ? $siswa->tanggal_lahir->translatedFormat('d F Y') : '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Tahun Ajaran:</span> <span class="font-bold text-emerald-700">{{ $siswa->tahun_ajaran ?? '-' }}</span></p>
                </div>
            </div>

            <div class="space-y-4">
                <h4 class="font-extrabold uppercase text-slate-400 text-[10px] tracking-wider">Orang Tua / Wali & Kontak</h4>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                    <p class="flex justify-between"><span class="text-slate-400">Nama Ayah:</span> <span class="font-bold text-slate-800">{{ $siswa->nama_ayah ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Nama Ibu:</span> <span class="font-bold text-slate-800">{{ $siswa->nama_ibu ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">No. HP Orang Tua:</span> <span class="font-bold text-slate-800">{{ $siswa->no_hp_orang_tua ?? '-' }}</span></p>
                    <div class="pt-2 border-t border-slate-200">
                        <span class="text-slate-400 block mb-1">Alamat Tempat Tinggal:</span>
                        <span class="text-slate-700 leading-relaxed font-medium">{{ $siswa->alamat ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
