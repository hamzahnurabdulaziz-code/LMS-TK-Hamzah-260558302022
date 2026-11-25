<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white rounded-3xl border border-slate-200/90 overflow-hidden shadow-xs">
        <div class="p-6 sm:p-8 bg-gradient-to-r from-emerald-800 to-teal-800 text-white flex flex-col sm:flex-row items-center gap-6">
            <div class="w-24 h-24 rounded-2xl bg-white/20 p-1 flex-shrink-0">
                @if($guru->foto)
                    <img src="{{ asset('storage/' . $guru->foto) }}" alt="{{ $guru->nama_lengkap }}" class="w-full h-full object-cover rounded-xl">
                @else
                    <div class="w-full h-full rounded-xl bg-emerald-950 flex items-center justify-center text-3xl font-bold text-amber-300">
                        {{ substr($guru->nama_lengkap, 0, 2) }}
                    </div>
                @endif
            </div>

            <div class="text-center sm:text-left flex-1 min-w-0">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-white/20 text-emerald-200">
                        {{ $guru->jabatan }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $guru->is_active ? 'bg-emerald-400 text-slate-950' : 'bg-rose-400 text-slate-950' }}">
                        {{ $guru->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <h2 class="text-2xl font-extrabold text-white truncate">{{ $guru->nama_lengkap }}</h2>
                <p class="text-xs text-emerald-200 mt-0.5">NIP: {{ $guru->nip ?? '-' }} • Email: {{ $guru->email ?? '-' }}</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('gurus.edit', $guru) }}"
                   class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs shadow-sm transition">
                    Edit Data
                </a>
                <a href="{{ route('gurus.index') }}"
                   class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition">
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
            <div class="space-y-4">
                <h4 class="font-extrabold uppercase text-slate-400 text-[10px] tracking-wider">Biodata Pribadi</h4>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                    <p class="flex justify-between"><span class="text-slate-400">Jenis Kelamin:</span> <span class="font-bold text-slate-800">{{ $guru->jenis_kelamin === 'L' ? 'Laki-laki (Ustadz)' : 'Perempuan (Ustadzah)' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Tempat Lahir:</span> <span class="font-bold text-slate-800">{{ $guru->tempat_lahir ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Tanggal Lahir:</span> <span class="font-bold text-slate-800">{{ $guru->tanggal_lahir ? $guru->tanggal_lahir->translatedFormat('d F Y') : '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">No. HP / Telepon:</span> <span class="font-bold text-slate-800">{{ $guru->no_hp ?? ($guru->no_telepon ?? '-') }}</span></p>
                </div>
            </div>

            <div class="space-y-4">
                <h4 class="font-extrabold uppercase text-slate-400 text-[10px] tracking-wider">Penugasan & Domisili</h4>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                    <p class="flex justify-between"><span class="text-slate-400">Kelas Diampu:</span> <span class="font-bold text-emerald-700">{{ $guru->kelasAmpuan->pluck('nama_kelas')->join(', ') ?: 'Belum Ditugaskan' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Akun Terhubung:</span> <span class="font-bold text-slate-800">{{ $guru->user?->email ?? 'Belum Terhubung' }}</span></p>
                    <div class="pt-2 border-t border-slate-200">
                        <span class="text-slate-400 block mb-1">Alamat Lengkap:</span>
                        <span class="text-slate-700 leading-relaxed font-medium">{{ $guru->alamat ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
