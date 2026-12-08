<div class="space-y-6">
    <!-- PAGE HEADER -->
    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                Layanan Mandiri Wali Santri
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                Surat Izin Santri AI
            </h2>
            <p class="text-xs text-slate-500">Pemberitahuan izin atau sakit dengan bantuan asisten cerdas Gemini AI</p>
        </div>
        <a href="{{ route('wali.absensi') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
            <span>← Kembali ke Presensi</span>
        </a>
    </div>

    {{-- Umpan Balik Sukses --}}
    @if ($successMessage)
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-start gap-3 shadow-xs animate-in fade-in duration-200">
            <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                ✓
            </div>
            <div class="flex-1">
                <h4 class="font-bold text-sm text-emerald-950">Surat Izin Berhasil Dikirim</h4>
                <p class="text-xs text-emerald-800 mt-0.5 leading-relaxed">{{ $successMessage }}</p>
            </div>
            <button type="button" wire:click="$set('successMessage', '')" class="text-emerald-700 hover:text-emerald-900 text-sm">✕</button>
        </div>
    @endif

    {{-- Umpan Balik Error --}}
    @if ($errorMessage)
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 flex items-start gap-3 shadow-xs animate-in fade-in duration-200">
            <div class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                !
            </div>
            <div class="flex-1">
                <h4 class="font-bold text-sm text-rose-950">Pemberitahuan</h4>
                <p class="text-xs text-rose-800 mt-0.5 leading-relaxed">{{ $errorMessage }}</p>
            </div>
            <button type="button" wire:click="$set('errorMessage', '')" class="text-rose-700 hover:text-rose-900 text-sm">✕</button>
        </div>
    @endif

    {{-- Kartu Utama Formulir Surat Izin AI --}}
    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-100">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-700 text-white flex items-center justify-center text-2xl shadow-md shadow-emerald-500/20">
                    ✉️
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-extrabold text-slate-800">Formulir Surat Izin Santri</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200 flex items-center gap-1">
                            <span>✨</span> Powered by Gemini AI
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Kirim izin ketidakhadiran santri ke wali kelas dan otomatis dicatat pada buku presensi sekolah</p>
                </div>
            </div>

            <div class="text-xs text-slate-400 font-medium sm:text-right">
                <span>Hari Ini:</span>
                <span class="font-bold text-slate-700">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
            </div>
        </div>

        @if($anakList->isEmpty())
            <div class="py-12 text-center">
                <div class="w-16 h-16 rounded-full bg-amber-50 text-amber-500 flex items-center justify-center text-3xl mx-auto mb-3">
                    👶
                </div>
                <h4 class="font-bold text-slate-800 text-base">Belum Ada Data Santri Terhubung</h4>
                <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">Akun Anda belum ditautkan dengan data santri aktif TKIT Al-Kautsar. Silakan hubungi bagian Tata Usaha / Admin sekolah.</p>
            </div>
        @else
            <form wire:submit.prevent="kirimSurat" class="mt-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Pilihan Ananda --}}
                    <div>
                        <label for="siswa_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Pilih Ananda <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model.live="siswa_id" id="siswa_id" class="w-full rounded-2xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50/50 py-3 px-4 font-semibold text-slate-800">
                            @foreach($anakList as $anak)
                                <option wire:key="surat-izin-anak-{{ $anak->id }}" value="{{ $anak->id }}">
                                    {{ $anak->nama_lengkap }} ({{ $anak->kelasModel?->nama_kelas ?? ($anak->kelas ?? 'Kelas TK') }})
                                </option>
                            @endforeach
                        </select>
                        @error('siswa_id') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Tanggal Ketidakhadiran --}}
                    <div>
                        <label for="tanggal" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Tanggal Tidak Masuk <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" wire:model.live="tanggal" id="tanggal" class="w-full rounded-2xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50/50 py-3 px-4 font-medium text-slate-800">
                        @error('tanggal') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Jenis Ketidakhadiran (Sakit / Izin) --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Jenis Ketidakhadiran <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-4 max-w-md">
                        <button type="button"
                                wire:click="$set('status_hadir', 'sakit')"
                                class="flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl border-2 transition font-bold text-xs {{ $status_hadir === 'sakit' ? 'border-rose-500 bg-rose-50/50 text-rose-700 shadow-xs' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            <span class="text-base">🤒</span>
                            <span>Sakit</span>
                        </button>

                        <button type="button"
                                wire:click="$set('status_hadir', 'izin')"
                                class="flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl border-2 transition font-bold text-xs {{ $status_hadir === 'izin' ? 'border-amber-500 bg-amber-50/50 text-amber-800 shadow-xs' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            <span class="text-base">📋</span>
                            <span>Izin Keperluan</span>
                        </button>
                    </div>
                    @error('status_hadir') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- Alasan / Keterangan --}}
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="alasan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Alasan / Keterangan Singkat dari Ayah/Bunda <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-slate-400 font-medium">Contoh: Demam tinggi sejak semalam / Acara keluarga di luar kota</span>
                    </div>
                    <textarea wire:model="alasan" id="alasan" rows="3"
                              placeholder="Tuliskan keterangan sakit atau izin ananda di sini..."
                              class="w-full rounded-2xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50/50 p-4 text-slate-800"></textarea>
                    @error('alasan') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- AI Action & Helper Buttons --}}
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button type="button"
                            wire:click="buatDrafAi"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-purple-600 to-indigo-600 text-white text-xs font-extrabold shadow-md shadow-purple-500/20 hover:from-purple-700 hover:to-indigo-700 transition disabled:opacity-50">
                        <span wire:loading.remove wire:target="buatDrafAi">✨ Buat Draf Surat dengan Gemini AI</span>
                        <span wire:loading wire:target="buatDrafAi" class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Menyusun Surat Santun Islami...</span>
                        </span>
                    </button>

                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md shadow-emerald-600/20 transition disabled:opacity-50">
                        <span wire:loading.remove wire:target="kirimSurat">📨 Langsung Kirim Surat</span>
                        <span wire:loading wire:target="kirimSurat">Mengirim...</span>
                    </button>
                </div>

                {{-- Area Preview Draf Surat AI yang Dapat Diedit --}}
                @if($isAiGenerated || $usedFallback || $draf_surat !== '')
                    <div class="mt-6 p-6 rounded-3xl bg-gradient-to-br from-purple-50/60 to-indigo-50/60 border border-purple-100 shadow-inner animate-in fade-in duration-300">
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-purple-100">
                            <div class="flex items-center gap-2">
                                <span class="text-base">📄</span>
                                <h4 class="font-extrabold text-xs text-purple-950 uppercase tracking-wider">
                                    {{ $usedFallback ? 'Draf Surat Izin (Templat Otomatis - Dapat Diedit Sebelum Kirim)' : 'Hasil Draf Surat Izin Gemini AI (Dapat Diedit Sebelum Kirim)' }}
                                </h4>
                            </div>
                            <button type="button" wire:click="batalDraf" class="text-xs text-slate-400 hover:text-rose-600 font-semibold">
                                Batalkan Draf ✕
                            </button>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="draf_surat" class="block text-xs font-bold text-purple-900 mb-1">
                                    Pesan Pemberitahuan Resmi ke Ustadzah Wali Kelas:
                                </label>
                                <textarea wire:model="draf_surat" id="draf_surat" rows="4"
                                          class="w-full rounded-2xl border-purple-200 text-sm focus:border-purple-500 focus:ring-purple-500 bg-white p-4 font-medium text-slate-800 shadow-xs"></textarea>
                            </div>

                            @if($catatan_resmi)
                                <div class="p-3 rounded-xl bg-white/80 border border-purple-100 text-xs">
                                    <span class="font-bold text-purple-900">Catatan Buku Presensi:</span>
                                    <span class="text-slate-700 ml-1 font-semibold">{{ $catatan_resmi }}</span>
                                </div>
                            @endif

                            @if($balasan_ke_wali)
                                <div class="p-3 rounded-xl bg-emerald-50/80 border border-emerald-100 text-xs text-emerald-900">
                                    <span class="font-bold">Konfirmasi Otomatis Sekolah:</span>
                                    <span class="ml-1 italic">{{ $balasan_ke_wali }}</span>
                                </div>
                            @endif

                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button type="button" wire:click="batalDraf" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-bold transition">
                                    Reset
                                </button>
                                <button type="submit"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-purple-700 hover:bg-purple-800 text-white text-xs font-extrabold shadow-md shadow-purple-600/20 transition disabled:opacity-50">
                                    <span>Setujui & Kirim ke Sekolah 🚀</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            </form>
        @endif
    </div>

    {{-- Riwayat Surat Izin Santri --}}
    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-100">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
            <div>
                <h3 class="text-base font-extrabold text-slate-800">Riwayat Surat Izin & Ketidakhadiran</h3>
                <p class="text-xs text-slate-500 mt-0.5">Daftar pemberitahuan izin atau sakit ananda yang tercatat resmi pada sistem presensi TKIT Al-Kautsar</p>
            </div>

            @if($anakList->count() > 1)
                <div>
                    <select wire:model.live="filterAnakId" class="rounded-xl border-slate-200 text-xs py-2 px-3 focus:ring-emerald-500 focus:border-emerald-500 font-medium text-slate-700">
                        <option value="">Semua Ananda</option>
                        @foreach($anakList as $a)
                            <option wire:key="surat-izin-filter-anak-{{ $a->id }}" value="{{ $a->id }}">{{ $a->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="mt-4 overflow-x-auto">
            @if($riwayatIzin->isEmpty())
                <div class="py-12 text-center">
                    <div class="w-12 h-12 rounded-full bg-slate-50 text-slate-400 flex items-center justify-center text-xl mx-auto mb-2">
                        📋
                    </div>
                    <p class="text-xs font-bold text-slate-600">Belum Ada Riwayat Surat Izin</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Seluruh kehadiran ananda selama ini tercatat lengkap di kelas.</p>
                </div>
            @else
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 text-[11px] uppercase tracking-wider text-slate-400 font-bold">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4">Jenis</th>
                            <th class="py-3 px-4">Catatan Presensi</th>
                            <th class="py-3 px-4 text-center">Status Presensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-xs">
                        @foreach($riwayatIzin as $r)
                            <tr wire:key="surat-izin-row-{{ $r->id }}" class="hover:bg-slate-50/50 transition">
                                <td class="py-3.5 px-4 font-bold text-slate-700 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($r->tanggal)->translatedFormat('d M Y') }}
                                    <span class="block text-[10px] text-slate-400 font-normal">
                                        {{ \Carbon\Carbon::parse($r->tanggal)->translatedFormat('l') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-800 whitespace-nowrap">
                                    {{ $r->siswa?->nama_lengkap ?? 'Santri' }}
                                    <span class="block text-[10px] text-slate-400 font-normal">
                                        {{ $r->siswa?->kelasModel?->nama_kelas ?? ($r->siswa?->kelas ?? 'TKIT') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($r->status_hadir === 'sakit')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span>🤒</span> Sakit
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            <span>📋</span> Izin
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 max-w-xs break-words">
                                    {{ $r->keterangan ?: 'Pemberitahuan Orang Tua' }}
                                    @if($r->catatan_persetujuan)
                                        <span class="block text-[10px] text-slate-500 mt-1 italic">
                                            Catatan Guru: {{ $r->catatan_persetujuan }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($r->approval_status === 'pending')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            <span>⏳</span> Menunggu Konfirmasi
                                        </span>
                                    @elseif($r->approval_status === 'rejected')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span>✕</span> Ditolak Wali Kelas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span>✓</span> Disetujui & Tercatat
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
