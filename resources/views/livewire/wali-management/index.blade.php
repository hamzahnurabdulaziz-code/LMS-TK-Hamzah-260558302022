<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/70">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-100 text-amber-800 border border-amber-200">
                    Administrasi Akun Wali Murid
                </span>
                @if($pendingCount > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-600 text-white">
                        {{ $pendingCount }} Menunggu Verifikasi
                    </span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Manajemen Wali Murid &amp; Verifikasi Tautan Anak</h1>
            <p class="text-xs text-slate-500 mt-0.5">Validasi pendaftaran mandiri orang tua, penautan multi-anak, pencabutan akses, dan penerbitan kode undangan opsional</p>
        </div>

        <a href="{{ route('siswa.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition self-start sm:self-auto">
            ← Data Santri
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if ($generatedInviteCode)
        <div class="rounded-2xl border border-emerald-300 bg-emerald-50 p-4 text-xs text-emerald-900 space-y-2">
            <p class="font-extrabold">Kode Undangan Opsional Berhasil Dibuat (Sekali Pakai — Berlaku 72 Jam):</p>
            <p class="font-mono text-base font-black tracking-widest text-emerald-800 select-all">{{ $generatedInviteCode }}</p>
            <div>
                <label for="wali_mgmt_invite_url" class="block text-[11px] font-bold text-emerald-800 mb-1">Tautan Pendaftaran Langsung (Salin &amp; bagikan ke Wali Murid):</label>
                <input id="wali_mgmt_invite_url"
                       type="text"
                       readonly
                       value="{{ route('register', ['kode' => $generatedInviteCode]) }}"
                       onclick="this.select()"
                       class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 font-mono text-[11px] text-slate-700">
            </div>
        </div>
    @endif

    <!-- Generator Kode Undangan Opsional -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Terbitkan &amp; Kelola Kode Undangan Opsional</h2>
        <form wire:submit="generateInvite" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-xs">
            <div>
                <label for="inv_siswa_id" class="block font-bold text-slate-600 mb-1">Santri Tujuan <span class="text-rose-500">*</span></label>
                <select id="inv_siswa_id" wire:model="inviteSiswaId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                    <option value="">-- Pilih Santri Aktif --</option>
                    @foreach($siswaList as $s)
                        <option wire:key="inv-s-{{ $s->id }}" value="{{ $s->id }}">
                            {{ $s->nama_lengkap }} ({{ $s->kelas ?? 'Tanpa Kelas' }})
                        </option>
                    @endforeach
                </select>
                @error('inviteSiswaId') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="inv_email" class="block font-bold text-slate-600 mb-1">Email Wali (Opsional Pengunci)</label>
                <input id="inv_email" type="email" wire:model="inviteEmail" placeholder="kosongkan untuk umum" class="w-full rounded-xl border border-slate-300 p-2.5">
                @error('inviteEmail') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="inv_hubungan" class="block font-bold text-slate-600 mb-1">Hubungan</label>
                <select id="inv_hubungan" wire:model="inviteHubungan" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                    <option value="Ayah">Ayah</option>
                    <option value="Ibu">Ibu</option>
                    <option value="Wali">Wali</option>
                    <option value="Orang Tua">Orang Tua</option>
                </select>
            </div>
            <button type="submit" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-50">
                + Buat Kode Undangan
            </button>
        </form>

        @if(isset($recentInvites) && $recentInvites->isNotEmpty())
            <div class="pt-3 border-t border-slate-100 space-y-2 text-xs">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Daftar Kode Undangan Terbaru ({{ $recentInvites->count() }})</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    @foreach($recentInvites as $inv)
                        @php
                            $isUsed = $inv->used_at !== null;
                            $isRevoked = $inv->revoked_at !== null;
                            $isExpired = !$isUsed && !$isRevoked && $inv->expires_at && $inv->expires_at->isPast();
                            $statusLabel = $isUsed ? 'Digunakan' : ($isRevoked ? 'Dicabut' : ($isExpired ? 'Kedaluwarsa' : 'Aktif'));
                            $statusClass = $isUsed
                                ? 'bg-emerald-100 text-emerald-800'
                                : ($isRevoked || $isExpired ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800');
                        @endphp
                        <div wire:key="mgmt-inv-{{ $inv->id }}" class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                                    <span class="font-bold text-slate-800 truncate">{{ $inv->siswa?->nama_lengkap ?? 'Santri' }}</span>
                                    <span class="text-slate-400">({{ $inv->hubungan }})</span>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">
                                    {{ $inv->target_email ?: 'Tanpa kunci email' }}
                                    @if($inv->expires_at)
                                        • s/d {{ $inv->expires_at->translatedFormat('d M Y H:i') }}
                                    @endif
                                    @if($isUsed && $inv->usedBy)
                                        • Dipakai: {{ $inv->usedBy->email }}
                                    @endif
                                </p>
                            </div>
                            @if(!$isUsed && !$isRevoked && !$isExpired)
                                <button type="button"
                                        wire:click="revokeInvite({{ $inv->id }})"
                                        wire:confirm="Cabut kode undangan ini?"
                                        wire:loading.attr="disabled"
                                        class="px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold hover:bg-rose-100 flex-shrink-0 cursor-pointer">
                                    Cabut
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Filter & Search -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5 text-xs">
            @foreach([
                'semua' => 'Semua Akun',
                'menunggu_verifikasi' => 'Menunggu Verifikasi (' . $pendingCount . ')',
                'terverifikasi' => 'Terverifikasi',
                'ditolak_dicabut' => 'Ditolak / Dicabut',
                'suspended' => 'Nonaktif / Suspended',
            ] as $key => $label)
                <button type="button"
                        wire:key="wali-filter-{{ $key }}"
                        wire:click="$set('statusFilter', '{{ $key }}')"
                        class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer {{ $statusFilter === $key ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <input type="text"
               wire:model.live.debounce.300ms="search"
               placeholder="Cari nama wali, email, HP, nama santri..."
               class="w-full md:w-72 text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-emerald-500">
    </div>

    <!-- List Akun Wali Murid -->
    <div class="space-y-4">
        @forelse($walis as $wali)
            <div wire:key="wali-card-{{ $wali->id }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-extrabold text-slate-800">{{ $wali->nama }}</h3>
                            @if($wali->user?->email_verified_at)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Email Terverifikasi</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">Email Belum Verifikasi</span>
                            @endif

                            @if($wali->user?->account_status !== 'active')
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">Akun Suspended</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600">
                            Email: <strong>{{ $wali->user?->email ?? '-' }}</strong> • HP: <strong>{{ $wali->no_hp ?? '-' }}</strong>
                        </p>
                        @if(!empty($wali->catatan_pengajuan['child_name']))
                            <p class="text-[11px] bg-amber-50 border border-amber-200 text-amber-900 px-2.5 py-1.5 rounded-lg">
                                Klaim Pendaftaran Mandiri: <strong>{{ $wali->catatan_pengajuan['child_name'] }}</strong>
                                @if(!empty($wali->catatan_pengajuan['child_identifier']))
                                    • ID: <span class="font-mono">{{ $wali->catatan_pengajuan['child_identifier'] }}</span>
                                @endif
                                @if(!empty($wali->catatan_pengajuan['child_birth_date']))
                                    • Tgl Lahir: {{ $wali->catatan_pengajuan['child_birth_date'] }}
                                @endif
                                ({{ $wali->catatan_pengajuan['hubungan'] ?? 'Orang Tua' }})
                            </p>
                        @endif
                        @if(!empty($wali->catatan_pengajuan['additional_claims']))
                            <div class="space-y-1">
                                @foreach($wali->catatan_pengajuan['additional_claims'] as $ac)
                                    <p wire:key="wali-add-claim-{{ $wali->id }}-{{ $loop->index }}" class="text-[11px] bg-blue-50 border border-blue-200 text-blue-900 px-2.5 py-1 rounded-lg">
                                        Pengajuan Tambahan Anak: <strong>{{ $ac['child_name'] ?? '-' }}</strong>
                                        @if(!empty($ac['child_identifier']))
                                            • ID: <span class="font-mono">{{ $ac['child_identifier'] }}</span>
                                        @endif
                                        @if(!empty($ac['child_birth_date']))
                                            • Tgl Lahir: {{ $ac['child_birth_date'] }}
                                        @endif
                                        ({{ $ac['hubungan'] ?? 'Orang Tua' }})
                                    </p>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                wire:click="openLinkModal({{ $wali->id }})"
                                wire:loading.attr="disabled"
                                class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                            + Tautkan Anak
                        </button>
                        @if($wali->user)
                            <button type="button"
                                    wire:click="toggleAccountStatus({{ $wali->id }})"
                                    wire:loading.attr="disabled"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer disabled:opacity-50 {{ $wali->user->account_status === 'active' ? 'border-rose-200 text-rose-700 bg-rose-50 hover:bg-rose-100' : 'border-emerald-200 text-emerald-700 bg-emerald-50 hover:bg-emerald-100' }}">
                                {{ $wali->user->account_status === 'active' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Tautan Santri -->
                <div>
                    <p class="text-[11px] font-bold uppercase text-slate-400 mb-2">Tautan Santri Terdaftar</p>
                    @if($wali->allSiswaLinks->isEmpty())
                        <p class="text-xs text-slate-400 italic">Belum ada tautan santri. Klik "+ Tautkan Anak" apabila pengajuan tervalidasi.</p>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                            @foreach($wali->allSiswaLinks as $linked)
                                <div wire:key="wali-{{ $wali->id }}-siswa-{{ $linked->id }}" class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $linked->nama_lengkap }} <span class="text-slate-400 font-normal">({{ $linked->pivot->hubungan ?? 'Wali' }})</span></p>
                                        <p class="text-[11px] text-slate-500">
                                            {{ $linked->kelasModel?->nama_kelas ?? $linked->kelas ?? 'Tanpa Kelas' }} • NIS: {{ $linked->nis }}
                                        </p>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ match($linked->pivot->status) {
                                            'terverifikasi' => 'bg-emerald-100 text-emerald-800',
                                            'menunggu_verifikasi' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-rose-100 text-rose-700',
                                        } }}">
                                            {{ ucfirst(str_replace('_', ' ', $linked->pivot->status)) }}
                                            @if($linked->pivot->verification_method)
                                                ({{ str_replace('_', ' ', $linked->pivot->verification_method) }})
                                            @endif
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-1.5 flex-shrink-0">
                                        @if($linked->pivot->status !== 'terverifikasi')
                                            <button type="button"
                                                    wire:click="approveLink({{ $wali->id }}, {{ $linked->id }})"
                                                    wire:loading.attr="disabled"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 cursor-pointer disabled:opacity-50">
                                                Setujui
                                            </button>
                                        @endif
                                        @if($linked->pivot->status === 'menunggu_verifikasi')
                                            <button type="button"
                                                    wire:click="rejectLink({{ $wali->id }}, {{ $linked->id }})"
                                                    wire:loading.attr="disabled"
                                                    class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold hover:bg-rose-700 cursor-pointer disabled:opacity-50">
                                                Tolak
                                            </button>
                                        @elseif($linked->pivot->status === 'terverifikasi')
                                            <button type="button"
                                                    wire:click="revokeLink({{ $wali->id }}, {{ $linked->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:confirm="Cabut akses wali ini ke data santri {{ $linked->nama_lengkap }}?"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 font-bold hover:bg-rose-100 hover:text-rose-700 cursor-pointer disabled:opacity-50">
                                                Cabut Akses
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                Belum ada data akun Wali Murid yang sesuai filter.
            </div>
        @endforelse
    </div>

    <div>
        {{ $walis->links() }}
    </div>

    <!-- Modal Penautan & Verifikasi Manual -->
    @if($showLinkModal)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-4">
                <h3 class="text-base font-extrabold text-slate-800">Tautkan &amp; Verifikasi Santri</h3>
                <form wire:submit="linkAndVerify" class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pilih Santri <span class="text-rose-500">*</span></label>
                        <select wire:model="linkSiswaId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                            <option value="">-- Pilih Santri --</option>
                            @foreach($siswaList as $s)
                                <option wire:key="modal-s-{{ $s->id }}" value="{{ $s->id }}">
                                    {{ $s->nama_lengkap }} ({{ $s->kelas ?? 'Tanpa Kelas' }})
                                </option>
                            @endforeach
                        </select>
                        @error('linkSiswaId') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Hubungan</label>
                        <select wire:model="linkHubungan" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                            <option value="Ayah">Ayah</option>
                            <option value="Ibu">Ibu</option>
                            <option value="Wali">Wali</option>
                            <option value="Orang Tua">Orang Tua</option>
                        </select>
                        @error('linkHubungan') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan Admin (Opsional)</label>
                        <input type="text" wire:model="linkCatatan" placeholder="Contoh: Cocok dengan KK" class="w-full rounded-xl border border-slate-300 p-2.5">
                        @error('linkCatatan') <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeLinkModal" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Simpan &amp; Verifikasi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
