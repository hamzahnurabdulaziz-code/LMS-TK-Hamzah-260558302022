<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Rapor Perkembangan Ananda
                </h2>
                <p class="text-xs text-slate-500">Laporan hasil belajar dan perkembangan berkala santri TKIT Al-Kautsar</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if($anakList->count() > 1)
            <!-- Multi-Child Tab Selector -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                @foreach($anakList as $anak)
                    <a href="{{ route('wali.rapor', ['id' => $anak->id]) }}"
                       class="px-4 py-2 rounded-2xl text-xs font-bold transition flex items-center gap-2 {{ $selectedAnak && $selectedAnak->id === $anak->id ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                        <img src="{{ $anak->foto_url }}" alt="{{ $anak->nama_lengkap }}" class="w-5 h-5 rounded-full object-cover">
                        <span>{{ $anak->nama_lengkap }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if($selectedAnak)
            <!-- INFO ANAK CARD -->
            <div class="rounded-3xl bg-white border border-slate-200 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <img src="{{ $selectedAnak->foto_url }}" alt="{{ $selectedAnak->nama_lengkap }}" class="w-14 h-14 rounded-2xl object-cover border border-emerald-300">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800">{{ $selectedAnak->nama_lengkap }}</h3>
                        <p class="text-xs text-slate-500">Kelas: <strong class="text-emerald-700">{{ $selectedAnak->kelasModel?->nama_kelas ?? 'TKIT' }}</strong> | NIS: {{ $selectedAnak->nis ?? '-' }}</p>
                    </div>
                </div>

                <div class="text-xs text-slate-500">
                    Wali Kelas: <strong class="text-slate-700">{{ $selectedAnak->kelasModel?->waliKelas?->nama_lengkap ?? 'Dewan Guru' }}</strong>
                </div>
            </div>

            <!-- DAFTAR RAPOR RESMI -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @forelse($rapors as $r)
                    <div class="rounded-3xl bg-white border border-slate-200 p-6 shadow-xs hover:border-emerald-300 transition flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2 mb-3">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-100 text-emerald-800">
                                        Rapor Semester {{ $r->semester }}
                                    </span>
                                    <h4 class="text-base font-bold text-slate-800 mt-1">
                                        Tahun Ajaran {{ $r->tahunAjaran?->nama }}
                                    </h4>
                                </div>
                                <span class="text-xs text-slate-400">
                                    v{{ $r->versi }}
                                </span>
                            </div>

                            <!-- Rekap Kehadiran Strip -->
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 mb-4 text-xs">
                                <span class="font-bold text-slate-700 block mb-1">Kehadiran Santri:</span>
                                <div class="grid grid-cols-4 gap-2 text-center font-bold">
                                    <span class="text-emerald-700 bg-emerald-100/60 py-1 rounded">{{ $r->total_hadir }} Hadir</span>
                                    <span class="text-blue-700 bg-blue-100/60 py-1 rounded">{{ $r->total_sakit }} Sakit</span>
                                    <span class="text-amber-700 bg-amber-100/60 py-1 rounded">{{ $r->total_izin }} Izin</span>
                                    <span class="text-rose-700 bg-rose-100/60 py-1 rounded">{{ $r->total_alpa }} Alpha</span>
                                </div>
                            </div>

                            @if($r->catatan_wali_kelas)
                                <div class="p-3 rounded-2xl bg-emerald-50/50 border border-emerald-100 text-xs text-emerald-900 mb-4 italic">
                                    "{{ $r->catatan_wali_kelas }}"
                                </div>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-[11px] text-slate-400">
                                Diterbitkan: {{ $r->tanggal_terbit ? $r->tanggal_terbit->translatedFormat('d F Y') : '-' }}
                            </span>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('wali.rapor.detail', $r) }}" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">
                                    Buka Rapor
                                </a>
                                <a href="{{ route('rapor.print', $r) }}" target="_blank" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="Cetak / Simpan PDF">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 text-center py-12 rounded-3xl bg-white border border-dashed border-slate-200">
                        <div class="text-3xl mb-2">📑</div>
                        <h4 class="text-sm font-bold text-slate-700">Belum Ada Rapor yang Dibagikan</h4>
                        <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1">
                            Laporan perkembangan resmi ananda akan tampil di halaman ini setelah diterbitkan oleh wali kelas.
                        </p>
                    </div>
                @endforelse
            </div>
        @else
            <div class="rounded-3xl bg-white border border-slate-200 p-12 text-center">
                <p class="text-sm text-slate-500">Akun Anda belum ditautkan ke data santri manapun. Silakan hubungi bagian administrasi sekolah.</p>
            </div>
        @endif
    </div>
</x-app-layout>
