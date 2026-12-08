<div>
    <div class="space-y-6">

        <!-- FITUR NOTIFIKASI LANGSUNG DI HALAMAN PERTAMA WALI SANTRI -->
        @if($notifikasis->whereNull('dibaca_pada')->isNotEmpty())
            @php $topUnreadNotif = $notifikasis->whereNull('dibaca_pada')->first(); @endphp
            <div id="waliAlertNotif" class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-amber-500 via-orange-600 to-emerald-700 text-white p-4 sm:p-5 shadow-lg border border-amber-300/40">
                <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-white text-amber-600 flex items-center justify-center font-bold text-lg flex-shrink-0 shadow-md">
                            🔔
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-white/20 text-white border border-white/40">
                                    Pemberitahuan Baru
                                </span>
                                <span class="text-xs text-amber-100">{{ $topUnreadNotif->created_at->diffForHumans() }}</span>
                            </div>
                            <h4 class="text-sm sm:text-base font-bold text-white mt-0.5">
                                {{ $topUnreadNotif->judul }}
                            </h4>
                            <p class="text-xs text-amber-50 mt-0.5 line-clamp-1">
                                {{ $topUnreadNotif->isi }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-center">
                        <a href="{{ route('wali.notifikasi') }}"
                           class="px-3.5 py-1.5 rounded-xl bg-white text-slate-900 text-xs font-bold transition shadow-sm hover:bg-amber-100">
                            Buka Pesan
                        </a>
                        <button type="button"
                                onclick="document.getElementById('waliAlertNotif').remove()"
                                aria-label="Tutup pemberitahuan"
                                class="p-1.5 rounded-xl bg-black/20 hover:bg-black/40 text-white transition text-xs"
                                title="Tutup">
                            ✕
                        </button>
                    </div>
                </div>
            </div>
        @elseif($pengumumans->isNotEmpty())
            @php $topPengumumanWali = $pengumumans->first(); @endphp
            <div id="waliAlertPengumuman" class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 text-white p-4 sm:p-5 shadow-lg border border-emerald-500/30">
                <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center font-bold text-lg flex-shrink-0 shadow-md">
                            📢
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-400/20 text-amber-300 border border-amber-400/40">
                                    Informasi Sekolah
                                </span>
                                <span class="text-xs text-slate-300">{{ $topPengumumanWali->tanggal_publish->translatedFormat('d F Y') }}</span>
                            </div>
                            <h4 class="text-sm sm:text-base font-bold text-white mt-0.5">
                                {{ $topPengumumanWali->judul }}
                            </h4>
                            <p class="text-xs text-slate-200 mt-0.5 line-clamp-1">
                                {{ Str::limit(strip_tags($topPengumumanWali->isi), 120) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-center">
                        <a href="{{ route('pengumuman.show', $topPengumumanWali) }}"
                           class="px-3.5 py-1.5 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold transition backdrop-blur-xs">
                            Baca Informasi
                        </a>
                        <button type="button"
                                onclick="document.getElementById('waliAlertPengumuman').remove()"
                                aria-label="Tutup pengumuman"
                                class="p-1.5 rounded-xl bg-black/20 hover:bg-black/40 text-slate-300 hover:text-white transition text-xs"
                                title="Tutup">
                            ✕
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @if($anakList->count() > 1)
            <div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-xs flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold uppercase text-slate-400 px-2">Ananda Terhubung:</span>
                @foreach($anakList as $anakOption)
                    <button type="button"
                            wire:key="dash-anak-{{ $anakOption->id }}"
                            wire:click="selectAnak({{ $anakOption->id }})"
                            class="min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $selectedAnak?->id === $anakOption->id ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $anakOption->nama_lengkap }}
                    </button>
                @endforeach
            </div>
        @endif

        @if($selectedAnak)
            <!-- 1. HERO CARD ANANDA -->
            <div class="rounded-3xl bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-tr from-amber-400 to-emerald-500 p-1 flex-shrink-0 shadow-md">
                            <div class="w-full h-full rounded-[14px] bg-slate-950 flex items-center justify-center font-extrabold text-2xl text-amber-300">
                                {{ strtoupper(substr($selectedAnak->nama_lengkap, 0, 1)) }}
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                    {{ $selectedAnak->kelasModel->nama_kelas ?? ($selectedAnak->kelas ?? 'TKIT Al-Kautsar') }}
                                </span>
                                <span class="text-xs text-slate-400">• NIS: {{ $selectedAnak->nis }}</span>
                            </div>

                            <h1 class="text-xl sm:text-2xl font-extrabold text-white mt-1">
                                {{ $selectedAnak->nama_lengkap }}
                            </h1>

                            <p class="text-xs text-slate-300 mt-0.5">
                                Wali Kelas: <strong class="text-amber-300">{{ $selectedAnak->kelasModel->waliKelas->nama_lengkap ?? 'Ustadzah Wali Kelas' }}</strong>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('wali.surat-izin') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs transition shadow-sm flex items-center gap-1.5">
                            <span>✨</span>
                            <span>Surat Izin AI</span>
                        </a>
                        <a href="{{ route('wali.anak') }}" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs backdrop-blur-xs transition">
                            Lihat Profil Lengkap
                        </a>
                        <a href="{{ route('wali.perkembangan') }}" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs transition shadow-sm">
                            Buku Observasi Guru
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. QUICK STATS SUMMARY ANANDA -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-bold uppercase text-slate-400">Kehadiran (Hadir)</p>
                    <p class="text-2xl font-black text-emerald-600 mt-1">{{ $statsAbsensi['hadir'] }} Hari</p>
                </div>
                <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-bold uppercase text-slate-400">Sakit / Izin</p>
                    <p class="text-2xl font-black text-amber-500 mt-1">{{ $statsAbsensi['sakit'] + $statsAbsensi['izin'] }} Hari</p>
                </div>
                <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-bold uppercase text-slate-400">Observasi Guru</p>
                    <p class="text-2xl font-black text-teal-600 mt-1">{{ $recentPerkembangan->count() }} Aspek</p>
                </div>
                <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-bold uppercase text-slate-400">Status Santri</p>
                    <p class="text-2xl font-black text-emerald-700 mt-1 capitalize">{{ $selectedAnak->status }}</p>
                </div>
            </div>

            <!-- LIVEWIRE REAL-TIME INTERACTIVE PORTAL (Kirim Izin & Pemberitahuan Real-Time) -->
            <livewire:wali-portal-realtime />

            <!-- 3. CATATAN GURU TERKINI & AGENDA SEKOLAH -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Left: Recent Observations -->
                <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="text-lg">📝</span>
                            <h3 class="text-sm font-bold text-slate-800">Catatan Observasi Ustadzah Terbaru</h3>
                        </div>
                        <a href="{{ route('wali.perkembangan') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                            Semua Catatan →
                        </a>
                    </div>

                    <div class="space-y-3">
                        @forelse($recentPerkembangan as $p)
                            <div wire:key="wali-dash-perkembangan-{{ $p->id }}" class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="px-2 py-0.5 rounded font-bold text-[10px] bg-teal-100 text-teal-800">
                                        {{ $p->aspek_perkembangan }}
                                    </span>
                                    <span class="text-[11px] text-slate-400">
                                        {{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d F Y') }}
                                    </span>
                                </div>
                                <p class="text-slate-700 leading-relaxed">{{ $p->catatan }}</p>
                                @if($p->rekomendasi)
                                    <div class="mt-2 pt-2 border-t border-slate-200 text-amber-900 font-medium">
                                        💡 <strong>Saran untuk Ayah Bunda:</strong> {{ $p->rekomendasi }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-slate-400 text-xs text-center py-4">Belum ada catatan observasi untuk ananda.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Right: Agenda & Pengumuman -->
                <div class="lg:col-span-5 space-y-6">

                    <!-- Agenda Kegiatan -->
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="text-lg">📅</span>
                                <h3 class="text-sm font-bold text-slate-800">Agenda & Jadwal Kegiatan</h3>
                            </div>
                            <a href="{{ route('wali.jadwal') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                                Semua →
                            </a>
                        </div>

                        <div class="space-y-2.5">
                            @forelse($jadwals as $j)
                                <div wire:key="wali-dash-jadwal-{{ $j->id }}" class="p-3 rounded-2xl bg-slate-50 border border-slate-100 text-xs flex items-center justify-between gap-3">
                                    <div>
                                        <h4 class="font-bold text-slate-800">{{ $j->kegiatan }}</h4>
                                        <p class="text-[11px] text-slate-400">{{ $j->lokasi }} • {{ $j->waktu }}</p>
                                    </div>
                                    <span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-amber-100 text-amber-800 text-center flex-shrink-0">
                                        {{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('d M') }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-slate-400 text-xs text-center py-2">Belum ada jadwal kegiatan terdekat.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- Pengumuman Singkat -->
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="text-lg">📢</span>
                                <h3 class="text-sm font-bold text-slate-800">Pengumuman Sekolah</h3>
                            </div>
                            <a href="{{ route('wali.pengumuman') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                                Semua →
                            </a>
                        </div>

                        <div class="space-y-2.5">
                            @forelse($pengumumans as $p)
                                <div wire:key="wali-dash-pengumuman-{{ $p->id }}" class="p-3 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="font-bold text-slate-800 line-clamp-1">{{ $p->judul }}</h4>
                                        <span class="text-[10px] text-slate-400 flex-shrink-0">{{ $p->tanggal_publish?->translatedFormat('d M Y') ?? '-' }}</span>
                                    </div>
                                    <p class="text-slate-500 line-clamp-2 mt-0.5 text-[11px]">{{ $p->isi }}</p>
                                </div>
                            @empty
                                <p class="text-slate-400 text-xs text-center py-2">Belum ada pengumuman.</p>
                            @endforelse
                        </div>
                    </div>

                </div>

            </div>

        @else
            <div class="p-8 sm:p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-600 space-y-3">
                <p class="text-4xl">{{ (($pendingCount ?? 0) > 0 || ($wali?->verification_status ?? '') === 'menunggu_verifikasi') ? '⏳' : '👨‍👩‍👧' }}</p>
                <h3 class="text-base font-extrabold text-slate-800">
                    @if(($pendingCount ?? 0) > 0 || ($wali?->verification_status ?? '') === 'menunggu_verifikasi')
                        Akun Wali Sedang Menunggu Verifikasi Sekolah
                    @else
                        Belum Ada Santri Terhubung
                    @endif
                </h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                    @if(($pendingCount ?? 0) > 0 || ($wali?->verification_status ?? '') === 'menunggu_verifikasi')
                        Pendaftaran Anda telah diterima. Silakan verifikasi email Anda terlebih dahulu atau tunggu persetujuan Administrator sekolah sebelum data santri dapat ditampilkan.
                    @else
                        Akun wali murid Anda belum tertaut dengan data ananda. Anda dapat mengajukan penautan santri langsung atau menghubungi bagian administrasi sekolah.
                    @endif
                </p>
                <div class="pt-1">
                    <a href="{{ route('wali.anak') }}"
                       class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        Ajukan Penautan Anak →
                    </a>
                </div>
            </div>
        @endif

    </div>
</div>