<div class="max-w-4xl mx-auto space-y-6">

    <!-- BREADCRUMB & TOP NAV -->
    <div class="flex items-center justify-between gap-3 pb-2">
        <nav class="flex items-center gap-2 text-xs text-slate-400">
            <a href="{{ route('pengumuman.index') }}" class="hover:text-emerald-700 transition">Papan Pengumuman</a>
            <span>/</span>
            <span class="text-slate-700 font-bold truncate max-w-xs sm:max-w-md">{{ $pengumuman->judul }}</span>
        </nav>

        <a href="{{ route('pengumuman.index') }}" class="text-xs font-bold text-slate-600 hover:text-emerald-700 transition flex items-center gap-1">
            <span>←</span>
            <span>Kembali</span>
        </a>
    </div>

    <!-- MAIN CARD -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-9 shadow-xs space-y-6">
        
        <!-- HEADER METADATA & ACTIONS -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-5 border-b border-slate-100">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider {{ $pengumuman->kategori === 'Parenting' ? 'bg-purple-50 text-purple-700 border border-purple-200' : ($pengumuman->kategori === 'Kegiatan' ? 'bg-amber-50 text-amber-700 border border-amber-200' : ($pengumuman->kategori === 'Akademik' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200')) }}">
                    {{ $pengumuman->kategori }}
                </span>

                @if($pengumuman->isDraft())
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold uppercase bg-amber-100 text-amber-800 border border-amber-300">
                        Status: Draf
                    </span>
                @endif

                <span class="text-xs text-slate-400">
                    {{ $pengumuman->tanggal_publish ? 'Dipublikasikan pada ' . $pengumuman->tanggal_publish->translatedFormat('l, d F Y') : 'Belum dipublikasikan' }}
                </span>
            </div>

            <!-- ACTIONS (ADMIN & AUTHOR ONLY) -->
            @php
                $canManage = Auth::check() && (Auth::user()->isAdmin() || Auth::id() === $pengumuman->user_id);
            @endphp
            @if($canManage)
                <div class="flex items-center gap-2">
                    <a href="{{ route('pengumuman.edit', $pengumuman) }}"
                       class="px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold transition">
                        ✏️ Edit
                    </a>
                    <button type="button"
                            wire:click="delete"
                            wire:loading.attr="disabled"
                            wire:target="delete"
                            wire:confirm="Apakah Anda yakin ingin menghapus pengumuman ini secara permanen?"
                            class="px-3.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-bold transition disabled:opacity-50">
                        <span wire:loading.remove wire:target="delete">🗑️ Hapus</span>
                        <span wire:loading wire:target="delete">Menghapus...</span>
                    </button>
                </div>
            @endif
        </div>

        <!-- TITLE -->
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight leading-snug">
            {{ $pengumuman->judul }}
        </h1>

        <!-- ACTIVITY DETAILS CARD (IF RELEVANT) -->
        @if($pengumuman->tanggal_kegiatan || $pengumuman->tempat_kegiatan || $pengumuman->target === 'Kelas')
            <div class="p-5 rounded-2xl bg-gradient-to-br from-emerald-50/70 to-teal-50/40 border border-emerald-200/80 space-y-3">
                <h3 class="text-xs font-extrabold text-emerald-900 uppercase tracking-wider flex items-center gap-1.5">
                    <span>📌</span>
                    <span>Informasi &amp; Agenda Pelaksanaan</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @if($pengumuman->tanggal_kegiatan)
                        <div class="flex items-start gap-2.5">
                            <span class="text-base">📅</span>
                            <div>
                                <p class="text-[10px] uppercase font-bold text-slate-400">Hari & Tanggal</p>
                                <p class="font-bold text-slate-800">
                                    {{ \Carbon\Carbon::parse($pengumuman->tanggal_kegiatan)->translatedFormat('l, d F Y') }}
                                </p>
                            </div>
                        </div>
                    @endif

                    @if($pengumuman->waktu_kegiatan)
                        <div class="flex items-start gap-2.5">
                            <span class="text-base">⏰</span>
                            <div>
                                <p class="text-[10px] uppercase font-bold text-slate-400">Waktu / Pukul</p>
                                <p class="font-bold text-slate-800">{{ $pengumuman->waktu_kegiatan }}</p>
                            </div>
                        </div>
                    @endif

                    @if($pengumuman->tempat_kegiatan)
                        <div class="flex items-start gap-2.5">
                            <span class="text-base">📍</span>
                            <div>
                                <p class="text-[10px] uppercase font-bold text-slate-400">Tempat / Lokasi</p>
                                <p class="font-bold text-slate-800">{{ $pengumuman->tempat_kegiatan }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="flex items-start gap-2.5">
                        <span class="text-base">👥</span>
                        <div>
                            <p class="text-[10px] uppercase font-bold text-slate-400">Sasaran Penerima</p>
                            <p class="font-bold text-slate-800">
                                @if($pengumuman->target === 'Semua Kelas')
                                    Seluruh Rombongan Belajar (Semua Kelas) TKIT Al-Kautsar {{ $pengumuman->tahunAjaran ? '(' . $pengumuman->tahunAjaran->nama . ')' : '' }}
                                @elseif($pengumuman->target === 'Kelas')
                                    @if($pengumuman->kelasTargets->isNotEmpty())
                                        {{ $pengumuman->kelasTargets->pluck('nama_kelas')->join(', ') }}
                                    @elseif($pengumuman->kelas)
                                        {{ $pengumuman->kelas->nama_kelas }}
                                    @else
                                        Khusus Kelas Tertentu
                                    @endif
                                @elseif($pengumuman->target === 'Wali Murid')
                                    Seluruh Ayah/Bunda Wali Murid
                                @else
                                    Keluarga Besar TKIT Al-Kautsar
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- BODY CONTENT -->
        <div class="prose prose-slate max-w-none text-slate-700 text-sm leading-relaxed whitespace-pre-line bg-slate-50/70 p-6 sm:p-7 rounded-2xl border border-slate-100">
{{ $pengumuman->isi }}
        </div>

        <!-- ATTACHMENT SECTION -->
        @if($pengumuman->lampiran)
            @php
                $ext = strtolower(pathinfo($pengumuman->lampiran, PATHINFO_EXTENSION));
                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
            @endphp
            <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                    <span>📎</span>
                    <span>Berkas Lampiran Pengumuman</span>
                </h3>

                @if($isImage)
                    <div class="space-y-2">
                        <img src="{{ $pengumuman->lampiran_url }}"
                             alt="{{ $pengumuman->judul }}"
                             class="max-h-96 rounded-xl border border-slate-200 object-contain bg-white shadow-xs">
                        <div>
                            <a href="{{ $pengumuman->lampiran_url }}"
                               target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:underline">
                                <span>🔍</span>
                                <span>Buka Gambar Ukuran Penuh</span>
                            </a>
                        </div>
                    </div>
                @else
                    <div class="flex items-center justify-between gap-3 p-4 rounded-xl bg-white border border-slate-200 shadow-xs">
                        <div class="flex items-center gap-3">
                            <span class="text-2xl text-rose-500">📄</span>
                            <div>
                                <p class="font-bold text-slate-800 text-xs">Surat Edaran Resmi (Dokumen PDF)</p>
                                <p class="text-[10px] text-slate-400">Klik tautan di samping untuk mengunduh atau membaca dokumen.</p>
                            </div>
                        </div>
                        <a href="{{ $pengumuman->lampiran_url }}"
                           target="_blank" rel="noopener noreferrer"
                           download
                           class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                            📥 Unduh PDF
                        </a>
                    </div>
                @endif
            </div>
        @endif

        <!-- AUTHOR & FOOTER -->
        <div class="mt-8 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs text-slate-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-extrabold text-sm">
                    {{ strtoupper(substr($pengumuman->user->name ?? 'A', 0, 1)) }}
                </div>
                <div>
                    <p class="font-bold text-slate-800 text-xs">{{ $pengumuman->user->name ?? 'Administrator' }}</p>
                    <p class="text-[11px] text-slate-400">
                        {{ $pengumuman->user?->isGuru() ? 'Dewan Pendidik / Wali Kelas' : 'Tata Usaha TKIT Al-Kautsar' }}
                    </p>
                </div>
            </div>

            <a href="{{ route('pengumuman.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition">
                ← Kembali ke Daftar Pengumuman
            </a>
        </div>

    </div>
</div>
