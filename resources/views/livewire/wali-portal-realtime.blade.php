<div class="space-y-6">

    <!-- TAB SELECTOR -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-1.5 overflow-x-auto">
        <button type="button"
                wire:click="setTab('ringkasan')"
                class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'ringkasan' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>👶</span>
            <span>Perkembangan & Presensi Anak</span>
        </button>

        <button type="button"
                wire:click="setTab('izin')"
                class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'izin' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>📝</span>
            <span>Kirim Surat Izin / Sakit</span>
        </button>

        <button type="button"
                wire:click="setTab('notifikasi')"
                class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'notifikasi' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>🔔</span>
            <span>Pemberitahuan Sekolah</span>
            @if($unreadCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold bg-rose-500 text-white">
                    {{ $unreadCount }}
                </span>
            @endif
        </button>
    </div>

    <!-- ALERTS -->
    @if($successAlert)
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="text-emerald-600 text-base">✓</span>
                <span>{{ $successAlert }}</span>
            </div>
            <button type="button" wire:click="$set('successAlert', '')" class="text-emerald-500 hover:text-emerald-800 font-bold">&times;</button>
        </div>
    @endif

    @if($errorMessage)
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="text-rose-600 text-base">⚠️</span>
                <span>{{ $errorMessage }}</span>
            </div>
            <button type="button" wire:click="$set('errorMessage', '')" class="text-rose-500 hover:text-rose-800 font-bold">&times;</button>
        </div>
    @endif

    <!-- TAB 1: RINGKASAN ANAK & OBSERVASI -->
    @if($activeTab === 'ringkasan')
        <div class="space-y-6">
            @forelse($anaks as $anak)
                <div wire:key="wali-portal-anak-{{ $anak->id }}" class="rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-7 shadow-xs space-y-5">
                    
                    <!-- Child Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-2xl {{ $anak->jenis_kelamin === 'L' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700' }} flex items-center justify-center font-extrabold text-base flex-shrink-0 shadow-xs">
                                {{ strtoupper(substr($anak->nama_lengkap, 0, 1)) }}
                            </div>
                            <div>
                                <h3 class="text-base sm:text-lg font-bold text-slate-800">{{ $anak->nama_lengkap }}</h3>
                                <p class="text-xs text-slate-400">
                                    NIS: <strong>{{ $anak->nis }}</strong> • Rombel: <strong>{{ $anak->kelasModel->nama_kelas ?? $anak->kelas }}</strong>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('wali.perkembangan') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                Rapor Perkembangan Lengkap →
                            </a>
                        </div>
                    </div>

                    <!-- Grid: 7-Day Attendance Recap & Latest Teacher Observation -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        
                        <!-- Left: Presensi 7 Hari Terakhir -->
                        <div class="lg:col-span-5 p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <span>📅</span> Riwayat Kehadiran Terkini:
                                </span>
                                <a href="{{ route('wali.absensi') }}" class="text-[11px] font-bold text-emerald-700 hover:underline">
                                    Detail Presensi
                                </a>
                            </div>

                            <div class="space-y-1.5">
                                @forelse($anak->absensis as $ab)
                                    @php $st = strtolower($ab->status_hadir); @endphp
                                    <div wire:key="wali-portal-ab-{{ $ab->id }}" class="p-2 rounded-xl bg-white border border-slate-200/80 text-xs flex items-center justify-between">
                                        <span class="text-slate-600 font-medium">
                                            {{ \Carbon\Carbon::parse($ab->tanggal)->translatedFormat('D, d M Y') }}
                                        </span>
                                        @if($st === 'hadir')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">✓ Hadir</span>
                                        @elseif($st === 'izin')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-100 text-blue-800">ℹ️ Izin</span>
                                        @elseif($st === 'sakit')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">🩺 Sakit</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">⚠️ Alpha</span>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 py-3 text-center">Belum ada catatan presensi.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Right: Catatan Observasi Guru Terakhir -->
                        <div class="lg:col-span-7 p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/60 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-emerald-950 flex items-center gap-1.5">
                                    <span>📝</span> Catatan Observasi Guru Terkini:
                                </span>
                                <a href="{{ route('wali.perkembangan') }}" class="text-[11px] font-bold text-emerald-700 hover:underline">
                                    Lihat Semua
                                </a>
                            </div>

                            @if($anak->perkembangans->isNotEmpty())
                                @php $topPerk = $anak->perkembangans->first(); @endphp
                                <div class="bg-white p-3.5 rounded-xl border border-emerald-200 text-xs space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800">
                                            {{ $topPerk->aspek_perkembangan }}
                                        </span>
                                        <span class="text-[10px] text-slate-400">
                                            {{ \Carbon\Carbon::parse($topPerk->tanggal)->translatedFormat('d M Y') }}
                                        </span>
                                    </div>
                                    <p class="text-slate-800 leading-relaxed font-medium">
                                        "{{ $topPerk->catatan }}"
                                    </p>
                                    @if($topPerk->rekomendasi)
                                        <div class="pt-2 border-t border-slate-100 text-amber-900 bg-amber-50/60 p-2.5 rounded-lg">
                                            <strong class="text-[10px] uppercase block mb-0.5">Saran Ayah Bunda:</strong>
                                            <p class="text-[11px] leading-relaxed">{{ $topPerk->rekomendasi }}</p>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="bg-white p-6 rounded-xl border border-slate-200 text-center text-xs text-slate-400">
                                    Belum ada catatan observasi guru untuk ananda.
                                </div>
                            @endif
                        </div>

                    </div>
                </div>
            @empty
                <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                    <p class="text-3xl mb-2">👶</p>
                    <p class="font-bold text-slate-600 text-sm">Akun Anda Belum Terhubung dengan Data Santri</p>
                    <p class="mt-1">Silakan hubungi administrator sekolah untuk menghubungkan akun wali murid dengan santri.</p>
                </div>
            @endforelse
        </div>

    <!-- TAB 2: KIRIM SURAT IZIN / SAKIT SECARA REAL-TIME -->
    @elseif($activeTab === 'izin')
        <div class="bg-white p-5 sm:p-7 rounded-3xl border border-slate-200/90 shadow-xs max-w-xl mx-auto space-y-5">
            <div>
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <span>📝</span>
                    <span>Kirim Pemberitahuan Izin / Sakit Santri</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Surat izin yang Anda kirimkan akan otomatis tercatat di sistem presensi guru dan ustadzah secara real-time.
                </p>
            </div>

            <form wire:submit="kirimIzin" class="space-y-4 text-xs">
                <!-- Santri -->
                <div>
                    <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                        Pilih Ananda <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model="izin_siswa_id" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500">
                        <option value="">-- Pilih Ananda --</option>
                        @foreach($anaks as $a)
                            <option wire:key="wali-portal-izin-anak-{{ $a->id }}" value="{{ $a->id }}">{{ $a->nama_lengkap }} ({{ $a->kelasModel->nama_kelas ?? $a->kelas }})</option>
                        @endforeach
                    </select>
                    @error('izin_siswa_id') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                </div>

                <!-- Tanggal & Status -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                            Tanggal Tidak Hadir <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" wire:model="izin_tanggal" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500">
                        @error('izin_tanggal') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                            Kategori Ketidakhadiran <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model="izin_status" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500">
                            <option value="izin">ℹ️ Izin (Acara / Keperluan Keluarga)</option>
                            <option value="sakit">🩺 Sakit (Istirahat / Periksa Dokter)</option>
                        </select>
                    </div>
                </div>

                <!-- Alasan / Keterangan -->
                <div>
                    <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                        Keterangan / Alasan Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <textarea wire:model="izin_keterangan"
                              rows="3"
                              placeholder="Misal: Ananda sedang demam dan istirahat di rumah sesuai anjuran dokter..."
                              class="w-full text-xs rounded-xl border border-slate-300 p-3 focus:ring-2 focus:ring-emerald-500"></textarea>
                    @error('izin_keterangan') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                </div>

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-700/20 transition flex items-center justify-center gap-2 cursor-pointer">
                    <span wire:loading.remove wire:target="kirimIzin">Kirim Surat Izin Sekarang</span>
                    <span wire:loading wire:target="kirimIzin">Sedang mengirim...</span>
                </button>
            </form>
        </div>

    <!-- TAB 3: PEMBERITAHUAN & NOTIFIKASI -->
    @elseif($activeTab === 'notifikasi')
        <div class="bg-white p-5 sm:p-7 rounded-3xl border border-slate-200/90 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <span>🔔</span>
                        <span>Pemberitahuan Khusus Wali Santri</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pesan pribadi dari ustadz/ustadzah seputar ananda</p>
                </div>

                @if($unreadCount > 0)
                    <button type="button"
                            wire:click="markAllNotifRead"
                            wire:loading.attr="disabled"
                            class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition disabled:opacity-50">
                        Tandai Semua Dibaca
                    </button>
                @endif
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($notifikasis as $ntf)
                    <div wire:key="wali-portal-ntf-{{ $ntf->id }}" class="py-3.5 flex items-start justify-between gap-3 {{ is_null($ntf->dibaca_pada) ? 'bg-emerald-50/40 px-3 rounded-2xl' : '' }}">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full mt-1.5 flex-shrink-0 {{ is_null($ntf->dibaca_pada) ? 'bg-rose-500 animate-pulse' : 'bg-slate-300' }}"></span>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">{{ $ntf->judul }}</h4>
                                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">{{ $ntf->isi }}</p>
                                <span class="text-[10px] text-slate-400 mt-1 block">{{ $ntf->created_at->diffForHumans() }}</span>
                            </div>
                        </div>

                        @if(is_null($ntf->dibaca_pada))
                            <button type="button"
                                    wire:click="markNotifRead({{ $ntf->id }})"
                                    wire:loading.attr="disabled"
                                    class="text-[11px] font-bold text-emerald-600 hover:underline flex-shrink-0 disabled:opacity-50">
                                Tandai Dibaca
                            </button>
                        @endif
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400 text-xs">
                        Belum ada pesan notifikasi.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

</div>
