<div class="max-w-4xl mx-auto space-y-6">
    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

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
                <p class="text-xs text-amber-200 mt-0.5">
                    NIS: {{ $siswa->nis ?? '-' }}
                    @if($siswa->nisn) • NISN: {{ $siswa->nisn }} @endif
                    • NIK: {{ $siswa->nik ?? '-' }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                @can('update', $siswa)
                    <a href="{{ route('siswa.edit', $siswa) }}"
                       class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs shadow-sm transition">
                        Edit Data
                    </a>
                @endcan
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
                <h4 class="font-extrabold uppercase text-slate-400 text-[10px] tracking-wider">Orang Tua / Wali &amp; Kontak</h4>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                    <p class="flex justify-between"><span class="text-slate-400">Nama Ayah:</span> <span class="font-bold text-slate-800">{{ $siswa->nama_ayah ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Nama Ibu:</span> <span class="font-bold text-slate-800">{{ $siswa->nama_ibu ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">Email Wali (Terpercaya):</span> <span class="font-bold text-emerald-700">{{ $siswa->email_wali ?? '-' }}</span></p>
                    <p class="flex justify-between"><span class="text-slate-400">No. HP Orang Tua:</span> <span class="font-bold text-slate-800">{{ $siswa->no_hp_orang_tua ?? '-' }}</span></p>
                    <div class="pt-2 border-t border-slate-200">
                        <span class="text-slate-400 block mb-1">Alamat Tempat Tinggal:</span>
                        <span class="text-slate-700 leading-relaxed font-medium">{{ $siswa->alamat ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Tautan Wali & Kode Undangan Opsional (Administrator & Wali Kelas Ampuan) -->
    @if(Auth::user()?->isAdmin() || ($canManageInvites ?? false))
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-5 text-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-800">Akun Wali Terhubung &amp; Kode Undangan Opsional</h3>
                    <p class="text-[11px] text-slate-500">Orang tua dapat mendaftar mandiri tanpa kode undangan, menggunakan tautan kode undangan sekali pakai, atau ditautkan langsung oleh Administrator.</p>
                </div>
                @if(Auth::user()?->isAdmin())
                    <a href="{{ route('wali-management.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                        Buka Manajemen Wali Murid →
                    </a>
                @endif
            </div>

            @if($generatedInviteCode)
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-2">
                    <p class="font-bold">Kode Undangan Baru (Sekali Pakai — Berlaku 72 Jam):</p>
                    <p class="font-mono text-base font-black tracking-widest select-all">{{ $generatedInviteCode }}</p>
                    <div class="pt-1 border-t border-emerald-200/70">
                        <p class="text-[11px] font-semibold text-emerald-800 mb-1">Tautan Pendaftaran Langsung (Salin &amp; kirim ke Wali Murid):</p>
                        <input type="text"
                               readonly
                               aria-label="Tautan pendaftaran kode undangan"
                               value="{{ route('register', ['kode' => $generatedInviteCode]) }}"
                               onclick="this.select()"
                               class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 font-mono text-[11px] text-slate-700">
                    </div>
                </div>
            @endif

            <!-- Daftar Wali Terhubung -->
            <div class="space-y-2">
                <p class="font-bold text-slate-700 uppercase text-[10px] tracking-wider">Daftar Akun Wali Tertaut</p>
                @forelse($siswa->allWaliLinks as $w)
                    <div wire:key="show-wali-{{ $w->id }}" class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-800">{{ $w->nama }} <span class="text-slate-400 font-normal">({{ $w->pivot->hubungan ?? 'Wali' }})</span></p>
                            <p class="text-[11px] text-slate-500">{{ $w->user?->email ?? '-' }} • Status: <strong>{{ str_replace('_', ' ', $w->pivot->status) }}</strong></p>
                        </div>
                        @if(Auth::user()?->isAdmin() && $w->pivot->status === 'terverifikasi')
                            <button type="button"
                                    wire:click="revokeWaliLink({{ $w->id }})"
                                    wire:loading.attr="disabled"
                                    class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold hover:bg-rose-100">
                                Cabut Tautan
                            </button>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400 italic">Belum ada akun wali murid terhubung.</p>
                @endforelse
            </div>

            @if(Auth::user()?->isAdmin())
                <!-- Tautkan Akun Wali yang Sudah Ada -->
                <form wire:submit="linkExistingWali" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end pt-3 border-t border-slate-100">
                    <div class="sm:col-span-2">
                        <label for="show_selected_wali" class="block font-bold text-slate-600 mb-1">Tautkan Akun Wali Terdaftar</label>
                        <select id="show_selected_wali" wire:model="selectedWaliId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                            <option value="">-- Pilih Akun Wali --</option>
                            @foreach($allWalis as $aw)
                                <option wire:key="opt-w-{{ $aw->id }}" value="{{ $aw->id }}">{{ $aw->nama }} ({{ $aw->user?->email ?? $aw->no_hp }})</option>
                            @endforeach
                        </select>
                        @error('selectedWaliId') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="show_hubungan" class="block font-bold text-slate-600 mb-1">Hubungan</label>
                        <select id="show_hubungan" wire:model="hubungan" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                            <option value="Ayah">Ayah</option>
                            <option value="Ibu">Ibu</option>
                            <option value="Wali">Wali</option>
                            <option value="Orang Tua">Orang Tua</option>
                        </select>
                    </div>
                    <button type="submit" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 cursor-pointer disabled:opacity-50">
                        ✓ Tautkan &amp; Verifikasi
                    </button>
                </form>
            @endif

            <!-- Terbitkan Kode Undangan Opsional -->
            <form wire:submit="generateInvite" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end pt-3 border-t border-slate-100">
                <div class="sm:col-span-2">
                    <label for="show_invite_email" class="block font-bold text-slate-600 mb-1">Buat Kode Undangan Opsional (Email Pengunci)</label>
                    <input id="show_invite_email" type="email" wire:model="inviteEmail" placeholder="email wali (opsional)" class="w-full rounded-xl border border-slate-300 p-2.5">
                    @error('inviteEmail') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="show_invite_hubungan" class="block font-bold text-slate-600 mb-1">Hubungan</label>
                    <select id="show_invite_hubungan" wire:model="inviteHubungan" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="Ayah">Ayah</option>
                        <option value="Ibu">Ibu</option>
                        <option value="Wali">Wali</option>
                        <option value="Orang Tua">Orang Tua</option>
                    </select>
                    @error('inviteHubungan') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-slate-800 text-white font-bold hover:bg-slate-900 cursor-pointer disabled:opacity-50">
                    + Kode Undangan
                </button>
            </form>

            <!-- Riwayat Kode Undangan Santri -->
            <div class="space-y-2 pt-3 border-t border-slate-100">
                <p class="font-bold text-slate-700 uppercase text-[10px] tracking-wider">Riwayat Kode Undangan Santri Ini</p>
                @forelse($siswa->invites->sortByDesc('id') as $inv)
                    @php
                        $isUsed = $inv->used_at !== null;
                        $isRevoked = $inv->revoked_at !== null;
                        $isExpired = !$isUsed && !$isRevoked && $inv->expires_at && $inv->expires_at->isPast();
                        $statusLabel = $isUsed ? 'Digunakan' : ($isRevoked ? 'Dicabut' : ($isExpired ? 'Kedaluwarsa' : 'Aktif'));
                        $statusClass = $isUsed
                            ? 'bg-emerald-100 text-emerald-800'
                            : ($isRevoked || $isExpired ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800');
                    @endphp
                    <div wire:key="siswa-invite-row-{{ $inv->id }}" class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                                <span class="font-bold text-slate-800">{{ $inv->hubungan }}</span>
                                @if($inv->target_email)
                                    <span class="text-slate-500">• Pengunci: <strong>{{ $inv->target_email }}</strong></span>
                                @else
                                    <span class="text-slate-400">• Tanpa pengunci email</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">
                                Dibuat oleh {{ $inv->creator?->name ?? 'Sistem' }}
                                @if($inv->expires_at)
                                    • Berlaku s/d {{ $inv->expires_at->translatedFormat('d M Y H:i') }}
                                @endif
                                @if($isUsed && $inv->usedBy)
                                    • Dipakai oleh <strong>{{ $inv->usedBy->email }}</strong>
                                @endif
                            </p>
                        </div>
                        @if(!$isUsed && !$isRevoked && !$isExpired)
                            <button type="button"
                                    wire:click="revokeInvite({{ $inv->id }})"
                                    wire:confirm="Cabut kode undangan ini agar tidak dapat digunakan lagi?"
                                    wire:loading.attr="disabled"
                                    class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold hover:bg-rose-100 cursor-pointer">
                                Cabut Undangan
                            </button>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400 italic">Belum ada riwayat kode undangan untuk santri ini.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
