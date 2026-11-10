<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Catatan Observasi Perkembangan Ananda
                </h2>
                <p class="text-xs text-slate-500">Pemantauan tumbuh kembang pribadi dan rekomendasi dari ustadzah pendamping</p>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold">
                    <span>🔒</span> Khusus Perkembangan Ananda Pribadi
                </span>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">

        @if($anakList->count() > 1)
            <!-- PILIHAN SANTRI JIKA LEBIH DARI 1 ANAK -->
            <div class="p-3 bg-white rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-2 overflow-x-auto">
                <span class="text-xs font-bold text-slate-500 px-2 flex-shrink-0">Pilih Ananda:</span>
                @foreach($anakList as $anak)
                    <a href="{{ route('wali.perkembangan', ['id' => $anak->id]) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 flex-shrink-0 {{ $selectedAnak && $selectedAnak->id === $anak->id ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        <span>👶</span>
                        <span>{{ $anak->nama_lengkap }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if($selectedAnak)
            <!-- IDENTITAS ANANDA -->
            <div class="p-4 sm:p-5 rounded-3xl bg-gradient-to-r from-teal-900 via-emerald-950 to-slate-900 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-teal-500/20 border border-teal-400/40 text-teal-300 flex items-center justify-center font-extrabold text-lg flex-shrink-0">
                        {{ strtoupper(substr($selectedAnak->nama_lengkap, 0, 1)) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm sm:text-base font-extrabold text-white">{{ $selectedAnak->nama_lengkap }}</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-teal-400/20 text-teal-300 border border-teal-400/30">
                                {{ $selectedAnak->kelasModel->nama_kelas ?? ($selectedAnak->kelas ?? 'TKIT') }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 mt-0.5">
                            NIS: {{ $selectedAnak->nis }} • Status: {{ ucfirst($selectedAnak->status ?? 'Aktif') }}
                        </p>
                    </div>
                </div>

                <div class="px-3 py-1.5 rounded-xl bg-white/10 text-xs font-bold text-teal-200 text-right sm:text-right border border-white/10">
                    Total Catatan: {{ $perkembangans->total() ?? $perkembangans->count() }} Observasi
                </div>
            </div>

            <!-- DAFTAR CATATAN OBSERVASI PERKEMBANGAN -->
            <div class="space-y-4">
                @forelse($perkembangans as $p)
                    <div class="p-6 rounded-3xl bg-white border border-slate-200/90 shadow-xs hover:border-emerald-300 transition">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100 mb-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-teal-50 text-teal-800 border border-teal-200">
                                <span>🌿</span> {{ $p->aspek_perkembangan }}
                            </span>
                            <span class="text-xs text-slate-400 font-medium">
                                {{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('l, d F Y') }}
                            </span>
                        </div>

                        <div class="text-xs leading-relaxed text-slate-700 space-y-3">
                            <div>
                                <p class="font-bold text-slate-600 uppercase text-[10px] tracking-wider mb-1">Catatan Pengamatan Guru:</p>
                                <p class="bg-slate-50 p-4 rounded-2xl border border-slate-100 text-slate-800 leading-relaxed font-normal whitespace-pre-line">
                                    {{ $p->catatan }}
                                </p>
                            </div>

                            @if($p->rekomendasi)
                                <div class="bg-gradient-to-r from-amber-50 to-orange-50 p-4 rounded-2xl border border-amber-200/80">
                                    <p class="font-bold text-amber-900 text-xs flex items-center gap-1.5 mb-1">
                                        <span>💡</span> Saran & Rekomendasi untuk Ayah Bunda di Rumah:
                                    </p>
                                    <p class="text-amber-950 text-xs leading-relaxed font-medium">
                                        {{ $p->rekomendasi }}
                                    </p>
                                </div>
                            @endif
                        </div>

                        <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                            <span>Guru / Ustadzah Pengamat: <strong class="text-slate-600">{{ $p->guru->nama_lengkap ?? 'Ustadzah Pembimbing' }}</strong></span>
                            <span class="text-emerald-700 font-semibold">TKIT Al-Kautsar</span>
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                        <p class="text-3xl mb-2">📋</p>
                        <p class="font-bold text-slate-600 text-sm">Belum Ada Catatan Observasi</p>
                        <p class="mt-1">Catatan perkembangan ananda dari ustadzah pendamping akan tampil di sini saat guru mengisi observasi harian.</p>
                    </div>
                @endforelse
            </div>

            @if($perkembangans->hasPages())
                <div>
                    {{ $perkembangans->links() }}
                </div>
            @endif
        @else
            <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                <p class="text-3xl mb-2">👶</p>
                <p class="font-bold text-slate-600 text-sm">Belum Ada Santri yang Tertaut</p>
                <p class="mt-1">Akun wali Anda belum terhubung dengan data ananda. Silakan hubungi pihak sekolah/wali kelas.</p>
            </div>
        @endif

    </div>
</x-app-layout>
