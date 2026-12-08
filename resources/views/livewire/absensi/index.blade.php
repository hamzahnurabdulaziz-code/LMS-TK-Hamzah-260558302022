<div class="space-y-6">
    <!-- Page Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Kedisiplinan & Presensi
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">TKIT Al-Kautsar</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                Presensi & Kehadiran Santri
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Pencatatan kehadiran harian santri TKIT Al-Kautsar secara langsung tanpa reload</p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('laporan.absensi') }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-slate-700 font-bold text-xs hover:bg-slate-50 border border-slate-200 shadow-2xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Rekap & Cetak Laporan
            </a>
        </div>
    </div>

    <!-- FILTER & CONTROL BAR (Date, Class, Search, Realtime Toast) -->
    <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <!-- Date Picker -->
            <div class="sm:col-span-4">
                <label for="absensi-tanggal" class="block text-[11px] font-bold text-slate-500 uppercase mb-1">
                    Tanggal Presensi
                </label>
                <input id="absensi-tanggal"
                       type="date"
                       wire:model.live="tanggal"
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Class Picker -->
            <div class="sm:col-span-4">
                <label for="absensi-kelas-id" class="block text-[11px] font-bold text-slate-500 uppercase mb-1">
                    Rombel / Kelas
                </label>
                <select id="absensi-kelas-id"
                        wire:model.live="kelas_id"
                        class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Rombel</option>
                    @foreach($kelasList as $k)
                        <option wire:key="absensi-kelas-{{ $k->id }}" value="{{ $k->id }}">
                            {{ $k->nama_kelas }} ({{ $k->tahun_ajaran }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Search Filter -->
            <div class="sm:col-span-4">
                <label for="absensi-cari-santri" class="block text-[11px] font-bold text-slate-500 uppercase mb-1">
                    Cari Santri
                </label>
                <input id="absensi-cari-santri"
                       type="search"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Ketik nama / NIS santri..."
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2.5 focus:ring-2 focus:ring-emerald-500">
            </div>
        </div>

        <!-- Real-time Status / Auto-save Indicator -->
        <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Livewire Real-Time Aktif
                </span>

                @if($lastSavedAt)
                    <span class="text-[11px] text-slate-400">
                        Terakhir tersimpan: <strong>{{ $lastSavedAt }}</strong>
                    </span>
                @endif
            </div>

            @if($errorMessage)
                <div role="alert" class="inline-flex items-center gap-1.5 text-rose-700 font-bold text-[11px]">
                    <span>⚠️</span>
                    <span>{{ $errorMessage }}</span>
                </div>
            @elseif($toastMessage)
                <div role="status" class="inline-flex items-center gap-1.5 text-emerald-700 font-bold text-[11px] animate-fade-in">
                    <span>✓</span>
                    <span>{{ $toastMessage }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- STATS INFO PILLS & STATUS FILTER -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <!-- ALL -->
        <button type="button"
                wire:click="$set('status_filter', '')"
                class="p-3.5 rounded-2xl border transition text-center cursor-pointer {{ empty($status_filter) ? 'bg-slate-900 text-white border-slate-900 shadow-md' : 'bg-white hover:bg-slate-50 border-slate-200/90 text-slate-700' }}">
            <p class="text-[10px] font-bold uppercase {{ empty($status_filter) ? 'text-slate-300' : 'text-slate-400' }}">Semua Santri</p>
            <p class="text-xl sm:text-2xl font-extrabold mt-0.5">{{ $totalCount }}</p>
        </button>

        <!-- HADIR -->
        <button type="button"
                wire:click="$set('status_filter', 'hadir')"
                class="p-3.5 rounded-2xl border transition text-center cursor-pointer {{ $status_filter === 'hadir' ? 'bg-emerald-600 text-white border-emerald-600 shadow-md' : 'bg-emerald-50 hover:bg-emerald-100/70 border-emerald-200 text-emerald-800' }}">
            <p class="text-[10px] font-bold uppercase {{ $status_filter === 'hadir' ? 'text-emerald-100' : 'text-emerald-700' }}">✓ Hadir</p>
            <p class="text-xl sm:text-2xl font-extrabold mt-0.5">{{ $hadirCount }}</p>
        </button>

        <!-- IZIN -->
        <button type="button"
                wire:click="$set('status_filter', 'izin')"
                class="p-3.5 rounded-2xl border transition text-center cursor-pointer {{ $status_filter === 'izin' ? 'bg-blue-600 text-white border-blue-600 shadow-md' : 'bg-blue-50 hover:bg-blue-100/70 border-blue-200 text-blue-800' }}">
            <p class="text-[10px] font-bold uppercase {{ $status_filter === 'izin' ? 'text-blue-100' : 'text-blue-700' }}">ℹ️ Izin</p>
            <p class="text-xl sm:text-2xl font-extrabold mt-0.5">{{ $izinCount }}</p>
        </button>

        <!-- SAKIT -->
        <button type="button"
                wire:click="$set('status_filter', 'sakit')"
                class="p-3.5 rounded-2xl border transition text-center cursor-pointer {{ $status_filter === 'sakit' ? 'bg-amber-600 text-white border-amber-600 shadow-md' : 'bg-amber-50 hover:bg-amber-100/70 border-amber-200 text-amber-800' }}">
            <p class="text-[10px] font-bold uppercase {{ $status_filter === 'sakit' ? 'text-amber-100' : 'text-amber-700' }}">🩺 Sakit</p>
            <p class="text-xl sm:text-2xl font-extrabold mt-0.5">{{ $sakitCount }}</p>
        </button>

        <!-- ALPHA -->
        <button type="button"
                wire:click="$set('status_filter', 'alpa')"
                class="p-3.5 rounded-2xl border transition text-center cursor-pointer {{ $status_filter === 'alpa' ? 'bg-rose-600 text-white border-rose-600 shadow-md' : 'bg-rose-50 hover:bg-rose-100/70 border-rose-200 text-rose-800' }}">
            <p class="text-[10px] font-bold uppercase {{ $status_filter === 'alpa' ? 'text-rose-100' : 'text-rose-700' }}">⚠️ Alpha</p>
            <p class="text-xl sm:text-2xl font-extrabold mt-0.5">{{ $alpaCount }}</p>
        </button>
    </div>

    <!-- ALPHA WARNING BANNER -->
    @if($alpaCount > 0)
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-rose-900 text-xs shadow-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-rose-200 text-rose-800 flex items-center justify-center font-bold text-sm flex-shrink-0">⚠️</span>
                <div>
                    <p class="font-extrabold text-rose-800">Perhatian: Ada {{ $alpaCount }} santri tercatat ALPHA hari ini.</p>
                    <p class="text-[11px] text-rose-700">Sistem otomatis mencatat dan mengirimkan pesan notifikasi ke akun wali santri terkait.</p>
                </div>
            </div>
            <button type="button"
                    wire:click="$set('status_filter', 'alpa')"
                    class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition self-start sm:self-auto">
                Filter Santri Alpha →
            </button>
        </div>
    @endif

    <!-- STUDENT ATTENDANCE LIST -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        
        <!-- Header Strip -->
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/50">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-800">
                        Presensi {{ filled($tanggal) ? \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') : now()->translatedFormat('l, d F Y') }}
                    </h3>
                    @if($status_filter)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-800 uppercase">
                            Filter: {{ $status_filter === 'alpa' ? 'Alpha' : ucfirst($status_filter) }}
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-400">Klik tombol status untuk mengubah kehadiran santri secara real-time</p>
            </div>

            <!-- Fast Action: Set All Hadir -->
            <button type="button"
                    wire:click="setAllHadir"
                    wire:confirm="Tandai semua santri yang belum berstatus Sakit/Izin sebagai Hadir?"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-100 hover:bg-emerald-200 disabled:opacity-60 text-emerald-800 text-xs font-bold border border-emerald-300 transition cursor-pointer">
                <span>✓</span>
                <span>Tandai Semua Hadir (1-Klik)</span>
            </button>
        </div>

        @if(!empty($hasNoAssignedClass))
            <div class="p-4 sm:p-5 bg-amber-50 border-b border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <p class="font-extrabold">Anda Belum Ditugaskan Sebagai Wali Kelas Aktif</p>
                    <p class="text-[11px] text-amber-800 mt-0.5">Daftar santri pada modul presensi otomatis difilter ke kelas yang Anda ampu. Hubungi Administrator apabila Anda perlu ditugaskan pada rombel aktif.</p>
                </div>
            </div>
        @endif

        <!-- Student Items -->
        <div class="divide-y divide-slate-100">
            @forelse($siswas as $s)
                @php
                    $currentStatus = $kehadiran[$s->id]['status'] ?? 'belum_diabsen';
                    $currentKet = $kehadiran[$s->id]['keterangan'] ?? '';
                    $approvalStatus = $kehadiran[$s->id]['approval_status'] ?? null;
                @endphp
                <div wire:key="absensi-siswa-{{ $s->id }}" class="p-4 sm:px-6 hover:bg-slate-50 transition flex flex-col lg:flex-row lg:items-center justify-between gap-3 {{ $currentStatus === 'alpa' ? 'bg-rose-50/30' : '' }}">
                    
                    <!-- Student Info -->
                    <div class="flex items-center gap-3 min-w-0 lg:w-1/3">
                        <div class="w-10 h-10 rounded-xl {{ $s->jenis_kelamin === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700' }} flex items-center justify-center font-bold text-xs flex-shrink-0">
                            {{ mb_strtoupper(mb_substr($s->nama_lengkap, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h4 class="text-xs sm:text-sm font-bold text-slate-800 truncate">{{ $s->nama_lengkap }}</h4>
                                @if($currentStatus === 'alpa')
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200">Alpha</span>
                                @elseif($currentStatus === 'izin')
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-blue-100 text-blue-700 border border-blue-200">Izin</span>
                                @elseif($currentStatus === 'sakit')
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-amber-100 text-amber-700 border border-amber-200">Sakit</span>
                                @elseif($currentStatus === 'belum_diabsen')
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">Belum Diabsen</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-400">
                                {{ $s->kelasModel->nama_kelas ?? ($s->kelas ?? 'Rombel') }} • NIS: {{ $s->nis }}
                            </p>
                        </div>
                    </div>

                    <!-- Interactive Status Button Pills -->
                    <div class="flex items-center gap-1.5 flex-wrap sm:flex-nowrap">
                        <!-- HADIR -->
                        <button type="button"
                                wire:click="setStatus({{ $s->id }}, 'hadir')"
                                wire:loading.attr="disabled"
                                wire:target="setStatus"
                                class="min-h-[38px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer {{ $currentStatus === 'hadir' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                            <span>✓</span>
                            <span>Hadir</span>
                        </button>

                        <!-- IZIN -->
                        <button type="button"
                                wire:click="setStatus({{ $s->id }}, 'izin')"
                                wire:loading.attr="disabled"
                                wire:target="setStatus"
                                class="min-h-[38px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer {{ $currentStatus === 'izin' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                            <span>ℹ️</span>
                            <span>Izin</span>
                        </button>

                        <!-- SAKIT -->
                        <button type="button"
                                wire:click="setStatus({{ $s->id }}, 'sakit')"
                                wire:loading.attr="disabled"
                                wire:target="setStatus"
                                class="min-h-[38px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer {{ $currentStatus === 'sakit' ? 'bg-amber-600 text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                            <span>🩺</span>
                            <span>Sakit</span>
                        </button>

                        <!-- ALPHA -->
                        <button type="button"
                                wire:click="setStatus({{ $s->id }}, 'alpa')"
                                wire:loading.attr="disabled"
                                wire:target="setStatus"
                                class="min-h-[38px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer {{ $currentStatus === 'alpa' ? 'bg-rose-600 text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                            <span>⚠️</span>
                            <span>Alpha</span>
                        </button>
                    </div>

                    <!-- Keterangan Input with Blur auto-save & Leave Approval Controls -->
                    <div class="w-full lg:w-1/3 space-y-1.5">
                        @if($approvalStatus === 'pending')
                            <div class="flex flex-wrap items-center justify-between gap-1.5 text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-2.5 py-1.5">
                                <span>⏳ Surat Izin Wali (Menunggu Persetujuan)</span>
                                <div class="flex items-center gap-1">
                                    <button type="button"
                                            wire:click="approveIzin({{ $s->id }})"
                                            class="px-2 py-0.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition">
                                        Setujui
                                    </button>
                                    <button type="button"
                                            wire:click="rejectIzin({{ $s->id }}, 'Pengajuan izin ditolak wali kelas')"
                                            class="px-2 py-0.5 rounded-lg bg-rose-600 text-white hover:bg-rose-700 transition">
                                        Tolak
                                    </button>
                                </div>
                            </div>
                        @elseif(str_contains(strtolower($currentKet), 'wali') || str_contains($currentKet, '[ai') || in_array($approvalStatus, ['approved', 'rejected'], true))
                            <div class="flex items-center gap-1.5 text-[10px] font-bold">
                                @if($approvalStatus === 'rejected')
                                    <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 border border-rose-200">Surat Wali Ditolak</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-200">Surat Wali Disetujui</span>
                                @endif
                            </div>
                        @endif
                        <label for="absensi-ket-{{ $s->id }}" class="sr-only">Catatan kehadiran {{ $s->nama_lengkap }}</label>
                        <input id="absensi-ket-{{ $s->id }}"
                               type="text"
                               wire:model="kehadiran.{{ $s->id }}.keterangan"
                               wire:blur="saveKeterangan({{ $s->id }})"
                               wire:keydown.enter="saveKeterangan({{ $s->id }})"
                               placeholder="Catatan / alasan izin / keperluan..."
                               class="w-full text-xs rounded-xl border {{ $approvalStatus === 'pending' ? 'border-amber-300 bg-amber-50/20' : 'border-slate-200' }} px-3 py-2 focus:ring-2 focus:ring-emerald-500">
                    </div>

                </div>
            @empty
                <div class="p-10 text-center text-slate-400 text-xs">
                    <p class="text-2xl mb-1">🔍</p>
                    <p class="font-bold text-slate-600">Tidak ada santri yang sesuai kriteria.</p>
                </div>
            @endforelse
        </div>

    </div>

</div>
