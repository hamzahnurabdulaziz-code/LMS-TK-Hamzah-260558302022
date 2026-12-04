<div class="max-w-4xl mx-auto space-y-6">
    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800 text-xs font-bold">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-200/90 overflow-hidden shadow-xs">
        <div class="p-6 sm:p-8 bg-gradient-to-r from-emerald-800 to-teal-800 text-white flex flex-col sm:flex-row items-center gap-6">
            <div class="w-24 h-24 rounded-2xl bg-white/20 p-1 flex-shrink-0">
                @if($guru->foto)
                    <img src="{{ $guru->foto_url }}" alt="{{ $guru->nama_lengkap }}" class="w-full h-full object-cover rounded-xl">
                @else
                    <div class="w-full h-full rounded-xl bg-emerald-950 flex items-center justify-center text-3xl font-bold text-amber-300">
                        {{ mb_substr($guru->nama_lengkap, 0, 2) }}
                    </div>
                @endif
            </div>

            <div class="text-center sm:text-left flex-1 min-w-0">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-white/20 text-emerald-200">
                        {{ $guru->jabatan }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $guru->isActive() ? 'bg-emerald-400 text-slate-950' : ($guru->isArchived() ? 'bg-indigo-300 text-slate-950' : 'bg-amber-300 text-slate-950') }}">
                        {{ $guru->isActive() ? 'Aktif' : ($guru->isArchived() ? 'Diarsipkan' : 'Tidak Aktif') }}
                    </span>
                </div>
                <h1 class="text-2xl font-extrabold text-white truncate">{{ $guru->nama_lengkap }}</h1>
                <p class="text-xs text-emerald-200 mt-0.5">NIP: {{ $guru->nip ?? '-' }} • Email: {{ $guru->email ?? '-' }}</p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2">
                @if($canEdit)
                    <a href="{{ route('gurus.edit', $guru) }}"
                       class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs shadow-sm transition">
                        Edit Data
                    </a>
                @endif
                <a href="{{ route('gurus.riwayat', $guru) }}"
                   class="px-4 py-2 rounded-xl bg-emerald-950/60 hover:bg-emerald-950 text-white font-bold text-xs transition">
                    Riwayat Mengajar
                </a>
                <a href="{{ route('gurus.index') }}"
                   class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition">
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
            <div class="space-y-4">
                <h2 class="font-extrabold uppercase text-slate-400 text-[10px] tracking-wider">Biodata Pribadi &amp; Kepegawaian</h2>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2.5">
                    <p class="flex justify-between"><span class="text-slate-400">Jenis Kelamin:</span> <span class="font-bold text-slate-800">{{ $guru->jenis_kelamin === 'L' ? 'Laki-laki (Ustadz)' : 'Perempuan (Ustadzah)' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Tempat, Tgl Lahir:</span> <span class="font-bold text-slate-800">{{ $guru->tempat_lahir ?? '-' }}{{ $guru->tanggal_lahir ? ', ' . $guru->tanggal_lahir->translatedFormat('d F Y') : '' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">No. HP / Telepon:</span> <span class="font-bold text-slate-800">{{ $guru->no_telepon ?? ($guru->no_hp ?? '-') }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Mulai Mengajar:</span> <span class="font-bold text-slate-800">{{ $guru->tanggal_mulai_mengajar ? $guru->tanggal_mulai_mengajar->translatedFormat('d F Y') : '-' }}</span></p>
                    <div class="pt-2 border-t border-slate-200">
                        <span class="text-slate-400 block mb-1">Alamat Domisili:</span>
                        <span class="text-slate-700 leading-relaxed font-medium">{{ $guru->alamat ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <h2 class="font-extrabold uppercase text-slate-400 text-[10px] tracking-wider">Akun, Undangan &amp; Penugasan</h2>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2.5">
                    <p class="flex justify-between"><span class="text-slate-400">Kelas Diampu Aktif:</span> <span class="font-bold text-emerald-700">{{ $guru->getActiveKelasAmpuan()->pluck('nama_kelas')->join(', ') ?: 'Belum Ditugaskan' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Akun Login:</span> <span class="font-bold text-slate-800">{{ $guru->user?->email ?? 'Belum Terhubung' }}</span></p>
                    <p class="flex justify-between">
                        <span class="text-slate-400">Status Aktivasi Akun:</span>
                        <span class="font-bold text-slate-800">
                            @if(!$guru->user)
                                Belum dibuat
                            @elseif(($guru->user->account_status ?? 'active') === 'pending_invitation')
                                Menunggu Aktivasi Undangan
                            @elseif(($guru->user->account_status ?? 'active') === 'inactive')
                                Nonaktif
                            @else
                                Aktif &amp; Terverifikasi
                            @endif
                        </span>
                    </p>
                    @if($guru->latestInvitation)
                        <p class="flex justify-between"><span class="text-slate-400">Status Undangan Terakhir:</span> <span class="font-bold text-indigo-700">{{ $guru->latestInvitation->status_label }}</span></p>
                    @endif

                    @if($canInvite && !empty($guru->email) && (!$guru->user || ($guru->user->account_status ?? 'active') !== 'active' || $guru->user->email_verified_at === null))
                        <div class="pt-2">
                            <button type="button" wire:click="resendInvitation" wire:loading.attr="disabled" wire:target="resendInvitation" class="w-full py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold transition cursor-pointer disabled:opacity-50">
                                <span wire:loading.remove wire:target="resendInvitation">✉️ Kirim / Kirim Ulang Undangan Akun</span>
                                <span wire:loading wire:target="resendInvitation">Mengirim Undangan...</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                    <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-100">
                        <p class="text-[10px] text-emerald-700 font-bold">Kegiatan</p>
                        <p class="text-base font-extrabold text-emerald-900">{{ $guru->kegiatans_count }}</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-teal-50 border border-teal-100">
                        <p class="text-[10px] text-teal-700 font-bold">Penilaian</p>
                        <p class="text-base font-extrabold text-teal-900">{{ $guru->penilaians_count }}</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-blue-50 border border-blue-100">
                        <p class="text-[10px] text-blue-700 font-bold">Observasi</p>
                        <p class="text-base font-extrabold text-blue-900">{{ $guru->perkembangans_count }}</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-100">
                        <p class="text-[10px] text-amber-700 font-bold">Absensi</p>
                        <p class="text-base font-extrabold text-amber-900">{{ $guru->absensis_count }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
