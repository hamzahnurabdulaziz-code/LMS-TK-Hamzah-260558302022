<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Riwayat Presensi Kehadiran Ananda
                </h2>
                <p class="text-xs text-slate-500">Pemantauan kehadiran harian santri di sekolah (Hadir, Sakit, Izin, Alpha)</p>
            </div>

            <!-- Tombol Pengajuan Izin/Sakit -->
            @if($selectedAnak)
                <button type="button"
                        onclick="document.getElementById('modalIzin').classList.remove('hidden')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white text-xs font-bold shadow-md hover:from-emerald-700 hover:to-teal-800 transition">
                    <span>📝</span>
                    <span>Kirim Pemberitahuan Izin / Sakit</span>
                </button>
            @endif
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">

        @if($anakList->count() > 1)
            <!-- PILIHAN SANTRI JIKA LEBIH DARI 1 ANAK -->
            <div class="p-3 bg-white rounded-2xl border border-slate-200/90 shadow-xs flex items-center gap-2 overflow-x-auto">
                <span class="text-xs font-bold text-slate-500 px-2 flex-shrink-0">Pilih Ananda:</span>
                @foreach($anakList as $anak)
                    <a href="{{ route('wali.absensi', ['id' => $anak->id]) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 flex-shrink-0 {{ $selectedAnak && $selectedAnak->id === $anak->id ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        <span>👶</span>
                        <span>{{ $anak->nama_lengkap }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if($selectedAnak)
            <!-- IDENTITAS ANANDA -->
            <div class="p-4 sm:p-5 rounded-3xl bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 flex items-center justify-center font-extrabold text-lg flex-shrink-0">
                        {{ strtoupper(substr($selectedAnak->nama_lengkap, 0, 1)) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm sm:text-base font-extrabold text-white">{{ $selectedAnak->nama_lengkap }}</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                                {{ $selectedAnak->kelasModel->nama_kelas ?? ($selectedAnak->kelas ?? 'TKIT') }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 mt-0.5">
                            NIS: {{ $selectedAnak->nis }} • Tahun Ajaran: {{ $selectedAnak->tahun_ajaran ?? '2026/2027' }}
                        </p>
                    </div>
                </div>

                @if($todayAbsensi)
                    <div class="px-3.5 py-2 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/20 text-right sm:text-right">
                        <p class="text-[10px] uppercase font-bold text-slate-300">Presensi Hari Ini:</p>
                        <p class="text-xs font-extrabold capitalize text-white">
                            @if(in_array(strtolower($todayAbsensi->status_hadir), ['alpa', 'alpha']))
                                <span class="text-rose-400">⚠️ Alpha</span>
                            @elseif($todayAbsensi->status_hadir === 'sakit')
                                <span class="text-amber-300">🩺 Sakit</span>
                            @elseif($todayAbsensi->status_hadir === 'izin')
                                <span class="text-blue-300">ℹ️ Izin</span>
                            @else
                                <span class="text-emerald-300">✓ Hadir</span>
                            @endif
                        </p>
                    </div>
                @endif
            </div>

            <!-- STATS CARDS: HADIR, SAKIT, IZIN, ALPHA -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-extrabold text-emerald-600 uppercase tracking-wider">✓ Hadir</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ $stats['hadir'] }} <span class="text-xs font-semibold text-slate-400">Hari</span></p>
                </div>
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-extrabold text-amber-600 uppercase tracking-wider">🩺 Sakit</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ $stats['sakit'] }} <span class="text-xs font-semibold text-slate-400">Hari</span></p>
                </div>
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-extrabold text-blue-600 uppercase tracking-wider">ℹ️ Izin</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ $stats['izin'] }} <span class="text-xs font-semibold text-slate-400">Hari</span></p>
                </div>
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs text-center">
                    <p class="text-[10px] font-extrabold text-rose-600 uppercase tracking-wider">⚠️ Alpha</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ $stats['alpa'] }} <span class="text-xs font-semibold text-slate-400">Hari</span></p>
                </div>
            </div>

            <!-- ATTENDANCE TABLE -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Daftar Catatan Kehadiran
                        </h3>
                        <p class="text-[11px] text-slate-400">Menampilkan rekam kehadiran ananda secara terurut</p>
                    </div>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($absensis as $a)
                        @php
                            $statLower = strtolower($a->status_hadir);
                            $isAlpha = in_array($statLower, ['alpa', 'alpha']);
                            $isSakit = ($statLower === 'sakit');
                            $isIzin = ($statLower === 'izin');
                            $isHadir = ($statLower === 'hadir');
                        @endphp
                        <div class="p-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition {{ $isAlpha ? 'bg-rose-50/30' : '' }}">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs {{ $isHadir ? 'bg-emerald-100 text-emerald-800' : ($isSakit ? 'bg-amber-100 text-amber-800' : ($isIzin ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-800')) }}">
                                    @if($isHadir) ✓ @elseif($isSakit) 🩺 @elseif($isIzin) ℹ️ @else ⚠️ @endif
                                </span>
                                <div>
                                    <p class="font-bold text-slate-800">
                                        {{ \Carbon\Carbon::parse($a->tanggal)->translatedFormat('l, d F Y') }}
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ $a->keterangan ?: 'Kehadiran tercatat resmi oleh ustadzah presensi.' }}
                                    </p>
                                </div>
                            </div>

                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $isHadir ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($isSakit ? 'bg-amber-50 text-amber-700 border border-amber-200' : ($isIzin ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-rose-50 text-rose-700 border border-rose-200')) }}">
                                @if($isAlpha)
                                    Alpha
                                @elseif($isSakit)
                                    Sakit
                                @elseif($isIzin)
                                    Izin
                                @else
                                    Hadir
                                @endif
                            </span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">
                            Belum ada rekaman presensi untuk ananda.
                        </div>
                    @endforelse
                </div>

                @if($absensis->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $absensis->links() }}
                    </div>
                @endif
            </div>

            <!-- MODAL KIRIM IZIN / SAKIT -->
            <div id="modalIzin" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <span>📝</span> Form Pemberitahuan Izin / Sakit
                        </h4>
                        <button type="button"
                                onclick="document.getElementById('modalIzin').classList.add('hidden')"
                                class="text-slate-400 hover:text-slate-600 font-bold text-sm">
                            ✕
                        </button>
                    </div>

                    <form method="POST" action="{{ route('wali.kirim-izin') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="siswa_id" value="{{ $selectedAnak->id }}">

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                                Ananda Santri
                            </label>
                            <input type="text"
                                   disabled
                                   value="{{ $selectedAnak->nama_lengkap }} ({{ $selectedAnak->kelasModel->nama_kelas ?? 'TKIT' }})"
                                   class="w-full text-xs rounded-xl bg-slate-100 border border-slate-200 px-3 py-2 text-slate-600">
                        </div>

                        <div>
                            <label for="tanggalIzin" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                                Tanggal Berhalangan <span class="text-rose-500">*</span>
                            </label>
                            <input id="tanggalIzin"
                                   type="date"
                                   name="tanggal"
                                   required
                                   value="{{ date('Y-m-d') }}"
                                   class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                                Status Kehadiran <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                                    <input type="radio" name="status_hadir" value="sakit" required checked class="text-amber-600 focus:ring-amber-500">
                                    <span class="text-xs font-bold text-slate-700">🩺 Sakit</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                                    <input type="radio" name="status_hadir" value="izin" required class="text-blue-600 focus:ring-blue-500">
                                    <span class="text-xs font-bold text-slate-700">ℹ️ Izin</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="keteranganIzin" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">
                                Alasan / Keterangan Lengkap <span class="text-rose-500">*</span>
                            </label>
                            <textarea id="keteranganIzin"
                                      name="keterangan"
                                      rows="3"
                                      required
                                      placeholder="Misal: Ananda sedang demam dan istirahat dokter..."
                                      class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-emerald-500"></textarea>
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button type="button"
                                    onclick="document.getElementById('modalIzin').classList.add('hidden')"
                                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md transition">
                                Kirim ke Sekolah
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                <p class="text-3xl mb-2">👶</p>
                <p class="font-bold text-slate-600 text-sm">Belum Ada Santri yang Tertaut</p>
                <p class="mt-1">Akun wali Anda belum terhubung dengan data ananda. Silakan hubungi wali kelas atau pihak sekolah.</p>
            </div>
        @endif

    </div>
</x-app-layout>
