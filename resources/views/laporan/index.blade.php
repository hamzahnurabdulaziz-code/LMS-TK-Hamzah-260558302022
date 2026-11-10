<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Laporan Administrasi Sekolah
            </h2>
            <p class="text-xs text-slate-500">Rekapitulasi data resmi dan cetak dokumen administrasi TKIT Al-Kautsar</p>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- INTRO BANNER -->
        <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl font-bold flex-shrink-0">
                    🖨️
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800">Pusat Cetak & Rekapitulasi Dokumen</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Semua laporan dirancang dengan format resmi (Kop Surat TKIT Al-Kautsar) dan siap dicetak langsung via browser atau disimpan sebagai PDF (Ctrl + P).
                    </p>
                </div>
            </div>
        </div>

        <!-- 4 LAPORAN CARDS -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            
            <!-- 1. Laporan Data Guru -->
            <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-blue-400 hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xl mb-3">
                        👨‍🏫
                    </div>
                    <h3 class="text-base font-bold text-slate-800">Laporan Tenaga Pendidik (Guru)</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Rekapitulasi lengkap profil dewan guru, NIP, tanggal lahir, kontak, alamat, serta penugasan jabatan/wali kelas.
                    </p>
                    <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <span>Total: <strong>{{ $totalGuru }} Guru Terdaftar</strong></span>
                    </div>
                </div>

                <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400">Format Resmi</span>
                    <a href="{{ route('laporan.guru') }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Buka & Cetak Laporan</span>
                    </a>
                </div>
            </div>

            <!-- 2. Laporan Data Siswa -->
            <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-emerald-400 hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xl mb-3">
                        🧒
                    </div>
                    <h3 class="text-base font-bold text-slate-800">Laporan Data Peserta Didik</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Rekapitulasi santri cilik aktif TK-A dan TK-B, NIS, NIK, tanggal lahir, nama orang tua, serta kontak wali santri.
                    </p>
                    <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Total: <strong>{{ $totalSiswa }} Santri Aktif</strong></span>
                    </div>
                </div>

                <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400">Filter per Kelas</span>
                    <a href="{{ route('laporan.siswa') }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Buka & Cetak Laporan</span>
                    </a>
                </div>
            </div>

            <!-- 3. Laporan Perkembangan Siswa -->
            <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-teal-400 hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center font-bold text-xl mb-3">
                        📝
                    </div>
                    <h3 class="text-base font-bold text-slate-800">Laporan Perkembangan Santri</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Lembar rekapitulasi capaian observasi aspek agama, motorik, kognitif, bahasa, dan sosial emosional untuk rapor berkala.
                    </p>
                    <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                        <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                        <span>Total: <strong>{{ $totalPerkembangan }} Catatan Observasi</strong></span>
                    </div>
                </div>

                <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400">Siap Bagikan ke Wali</span>
                    <a href="{{ route('laporan.perkembangan') }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Buka & Cetak Laporan</span>
                    </a>
                </div>
            </div>

            <!-- 4. Laporan Presensi / Absensi -->
            <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs hover:border-amber-400 hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-xl mb-3">
                        📅
                    </div>
                    <h3 class="text-base font-bold text-slate-800">Laporan Presensi Kehadiran</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Rekapitulasi kehadiran santri bulanan lengkap dengan total hadir, sakit, izin, alpa, serta persentase kehadiran santri.
                    </p>
                    <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span>Bulanan & Semester</span>
                    </div>
                </div>

                <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400">Rekapitulasi Kehadiran</span>
                    <a href="{{ route('laporan.absensi') }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Buka & Cetak Laporan</span>
                    </a>
                </div>
            </div>

        </div>

        <!-- RIWAYAT AKTIVITAS LAPORAN (Sesuai ERD tabel laporan_aktivitas) -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="text-base">📋</span>
                    <h3 class="text-sm font-bold text-slate-800">Riwayat Cetak & Pembuatan Dokumen (Laporan Aktivitas)</h3>
                </div>
                <span class="text-[11px] text-slate-400">Tercatat Otomatis di Sistem</span>
            </div>

            @if($riwayatLaporan->isEmpty())
                <div class="text-center py-6 text-xs text-slate-400">
                    <p>Belum ada riwayat aktivitas cetak laporan yang tercatat.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 tracking-wider">
                                <th class="p-3 rounded-l-xl">Jenis Laporan</th>
                                <th class="p-3">Dicetak / Dibuat Oleh</th>
                                <th class="p-3">Nama Berkas</th>
                                <th class="p-3">Waktu Cetak</th>
                                <th class="p-3 rounded-r-xl text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($riwayatLaporan as $rw)
                                <tr>
                                    <td class="p-3 font-bold text-slate-800">{{ $rw->jenis_laporan }}</td>
                                    <td class="p-3 text-slate-600">{{ $rw->user->name ?? 'Pengguna' }}</td>
                                    <td class="p-3 font-mono text-[11px] text-slate-500">{{ $rw->file_laporan ?? '-' }}</td>
                                    <td class="p-3 text-slate-500">{{ $rw->dicetak_pada ? $rw->dicetak_pada->translatedFormat('d M Y, H:i') : $rw->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td class="p-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Tercetak
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- 2 KOLOM: AUDIT LOGS & BACKUP LOGS (Sesuai ERD 3 & Manajemen Jangka Panjang) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- AUDIT LOGS -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-base">🛡️</span>
                        <h3 class="text-sm font-bold text-slate-800">Audit Aktivitas Sistem (audit_logs)</h3>
                    </div>
                    <span class="text-[11px] text-slate-400">Jejak Keamanan</span>
                </div>

                @if($recentAuditLogs->isEmpty())
                    <p class="text-center py-6 text-xs text-slate-400">Belum ada aktivitas tercatat.</p>
                @else
                    <div class="space-y-3">
                        @foreach($recentAuditLogs as $al)
                            <div class="flex items-start justify-between text-xs p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $al->aksi === 'delete' ? 'bg-rose-100 text-rose-700' : ($al->aksi === 'create' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700') }}">
                                            {{ $al->aksi }}
                                        </span>
                                        <span class="font-bold text-slate-700">{{ $al->user->name ?? 'Sistem' }}</span>
                                    </div>
                                    <p class="text-slate-600">{{ $al->keterangan ?? '-' }}</p>
                                    <p class="text-[10px] text-slate-400 font-mono mt-0.5">IP: {{ $al->ip_address ?? '127.0.0.1' }}</p>
                                </div>
                                <span class="text-[10px] text-slate-400 flex-shrink-0">{{ $al->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- BACKUP LOGS -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="text-base">💾</span>
                        <h3 class="text-sm font-bold text-slate-800">Status Cadangan Database (backup_logs)</h3>
                    </div>
                    <span class="text-[11px] text-slate-400">Ketahanan Jangka Panjang</span>
                </div>

                @if($recentBackupLogs->isEmpty())
                    <p class="text-center py-6 text-xs text-slate-400">Belum ada riwayat backup.</p>
                @else
                    <div class="space-y-3">
                        @foreach($recentBackupLogs as $bl)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                                <div class="flex items-center justify-between mb-1">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $bl->status === 'success' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                            {{ $bl->status }}
                                        </span>
                                        <span class="font-bold text-slate-700">Tipe: {{ ucfirst($bl->jenis) }}</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400">{{ $bl->created_at->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-mono truncate" title="{{ $bl->file_path }}">{{ basename($bl->file_path) }}</p>
                                <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/60 text-[10px] text-slate-400">
                                    <span>Ukuran: <strong>{{ $bl->formatted_size }}</strong></span>
                                    <span class="font-mono">SHA: {{ substr($bl->checksum, 0, 12) }}...</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

    </div>
</x-app-layout>
