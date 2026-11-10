<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Lembar Rapor Santri
                </h2>
                <p class="text-xs text-slate-500">Santri: {{ $siswa->nama_lengkap }} (Kelas: {{ $rapor->kelas?->nama_kelas }})</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('update', $rapor)
                    <a href="{{ route('rapor.edit', $rapor) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit Rapor</span>
                    </a>
                @endcan

                <a href="{{ route('rapor.print', $rapor) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Rapor</span>
                </a>

                <a href="{{ route('rapor.index', ['kelas_id' => $rapor->kelas_id, 'tahun_ajaran_id' => $rapor->tahun_ajaran_id, 'semester' => $rapor->semester]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    <span>Kembali ke Daftar</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6" x-data="{ openPresensiModal: false, selectedDate: '', selectedStatus: 'hadir', alasanKoreksi: '' }">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <span class="text-lg">✓</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- HEADER IDENTITAS RAPOR -->
        <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                <div class="flex items-center gap-4">
                    <img src="{{ $siswa->foto_url }}" alt="{{ $siswa->nama_lengkap }}" class="w-16 h-16 rounded-2xl object-cover border-2 border-emerald-500 shadow-sm">
                    <div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-800">{{ $siswa->nama_lengkap }}</h3>
                        <p class="text-xs text-slate-500">NIS: <span class="font-bold text-slate-700">{{ $siswa->nis ?? '-' }}</span> | Jenis Kelamin: {{ $siswa->jenis_kelamin }}</p>
                        <p class="text-xs text-slate-500">Wali Kelas: <span class="font-bold text-emerald-700">{{ $rapor->kelas?->waliKelas?->nama_lengkap ?? 'Dewan Guru' }}</span></p>
                    </div>
                </div>

                <div class="text-left sm:text-right sm:border-l sm:pl-6 border-slate-100 text-xs text-slate-600 space-y-1">
                    <p>Kelas: <span class="font-bold text-slate-800">{{ $rapor->kelas?->nama_kelas }}</span></p>
                    <p>Tahun Ajaran: <span class="font-bold text-slate-800">{{ $rapor->tahunAjaran?->nama }}</span></p>
                    <p>Semester: <span class="font-bold text-slate-800">{{ $rapor->semester == '1' ? '1 (Ganjil)' : '2 (Genap)' }}</span></p>
                    <p>Status: 
                        <span class="font-bold {{ $rapor->isPublished() ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $rapor->isPublished() ? 'Sudah Dibagikan (v' . $rapor->versi . ')' : 'Draft Guru' }}
                        </span>
                    </p>
                </div>
            </div>

            <!-- REKAP PRESENSI RAPOR -->
            <div class="pt-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                    <div>
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Rekapitulasi Kehadiran Santri (Presensi Resmi)</h4>
                        <p class="text-[11px] text-slate-400">Sinkron otomatis dengan tabel absensi harian MySQL</p>
                    </div>
                    @can('update', $rapor)
                        <button type="button" @click="openPresensiModal = true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold border border-blue-200 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            <span>Ubah Presensi</span>
                        </button>
                    @endcan
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-center">
                        <span class="block text-2xl font-extrabold text-emerald-800">{{ $rapor->total_hadir }}</span>
                        <span class="text-xs font-bold text-emerald-600">Hari Hadir</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-center">
                        <span class="block text-2xl font-extrabold text-blue-800">{{ $rapor->total_sakit }}</span>
                        <span class="text-xs font-bold text-blue-600">Hari Sakit</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-center">
                        <span class="block text-2xl font-extrabold text-amber-800">{{ $rapor->total_izin }}</span>
                        <span class="text-xs font-bold text-amber-600">Hari Izin</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-center">
                        <span class="block text-2xl font-extrabold text-rose-800">{{ $rapor->total_alpa }}</span>
                        <span class="text-xs font-bold text-rose-600">Hari Alpha</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- NARASI CAPAIAN & REKOMENDASI -->
        <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs space-y-5">
            <div>
                <h4 class="text-sm font-extrabold text-slate-800">Catatan Perkembangan & Narasi Capaian Pembelajaran</h4>
                <p class="text-xs text-slate-500">Penilaian holistik aspek kepribadian, akhlak, motorik, dan kognitif santri</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                    <span class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Narasi Capaian Pembelajaran</span>
                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $rapor->narasi_capaian ?: 'Belum ada narasi capaian pembelajaran. Guru dapat mengisi melalui menu Edit Rapor.' }}
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                    <span class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Rekomendasi Pembelajaran Berikutnya</span>
                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $rapor->rekomendasi ?: 'Belum ada rekomendasi lanjutan. Guru dapat mengisi melalui menu Edit Rapor.' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- MATRIKS CAPAIAN PERKEMBANGAN -->
        <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h4 class="text-base font-extrabold text-slate-800">Capaian Perkembangan & Pembelajaran Santri</h4>
                    <p class="text-xs text-slate-500">Berdasarkan hasil observasi dan asesmen otentik selama masa pembelajaran</p>
                </div>
                @can('update', $rapor)
                    <a href="{{ route('rapor.edit', $rapor) }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">
                        Perbarui Nilai →
                    </a>
                @endcan
            </div>

            @forelse($kategoriHasil as $kategoriNama => $items)
                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-4 py-2.5 bg-emerald-50/70 border-b border-slate-200 flex items-center justify-between">
                        <span class="text-xs font-extrabold text-emerald-900">{{ $kategoriNama }}</span>
                        <span class="text-[10px] text-emerald-700 font-bold">{{ count($items) }} Kegiatan</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($items as $it)
                            <div class="p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-slate-50/50">
                                <div class="flex-1">
                                    <h5 class="text-xs font-bold text-slate-800">{{ $it['kegiatan']->nama_kegiatan }}</h5>
                                    @if($it['kegiatan']->indikator_penilaian)
                                        <p class="text-[11px] text-slate-500 mt-0.5">Indikator: {{ $it['kegiatan']->indikator_penilaian }}</p>
                                    @endif
                                    @if($it['catatan'] && $it['catatan'] !== '-')
                                        <p class="text-xs text-slate-600 italic mt-1.5 p-2 rounded-lg bg-slate-50 border border-slate-100">
                                            "{{ $it['catatan'] }}"
                                        </p>
                                    @endif
                                </div>
                                <div class="text-right sm:text-center whitespace-nowrap">
                                    @php
                                        $cap = $it['capaian'];
                                        $badge = match($cap) {
                                            'BB' => 'bg-amber-100 text-amber-800 border-amber-300',
                                            'MB' => 'bg-sky-100 text-sky-800 border-sky-300',
                                            'BSH' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                            'BSB' => 'bg-purple-100 text-purple-800 border-purple-300',
                                            default => 'bg-gray-100 text-gray-500 border-gray-200',
                                        };
                                    @endphp
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold border {{ $badge }}">
                                        {{ $cap }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-slate-400 text-xs">
                    Belum ada kegiatan/pelajaran terdaftar untuk rombel dan periode ini.
                </div>
            @endforelse

            <!-- CATATAN WALI KELAS -->
            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-100">
                <span class="block text-[11px] font-extrabold uppercase tracking-wider text-emerald-800 mb-1">Pesan & Catatan Wali Kelas untuk Orang Tua</span>
                <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                    {{ $rapor->catatan_wali_kelas ?: 'Belum ada catatan wali kelas.' }}
                </p>
            </div>

            <!-- RIWAYAT REVISI JIKA ADA -->
            @if(!empty($rapor->riwayat_revisi))
                <div class="pt-4 border-t border-slate-100">
                    <h5 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">Riwayat Revisi & Publikasi Rapor</h5>
                    <div class="space-y-2">
                        @foreach(array_reverse($rapor->riwayat_revisi) as $rev)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold text-slate-800">Versi {{ $rev['versi'] ?? '-' }}</span>
                                    <span class="text-slate-400 mx-1.5">•</span>
                                    <span class="text-slate-600">{{ $rev['catatan'] ?? 'Revisi data rapor' }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Oleh: <strong class="text-slate-600">{{ $rev['user_name'] ?? 'Guru' }}</strong> ({{ \Carbon\Carbon::parse($rev['waktu'] ?? now())->translatedFormat('d M Y H:i') }})
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- PUBLIKASI / DRAFT ACTION -->
            @can('publish', $rapor)
                <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <span class="text-xs text-slate-400">
                        Status Rapor: <strong class="text-slate-700">{{ $rapor->isPublished() ? 'Dipublikasikan (v' . $rapor->versi . ')' : 'Draft Guru' }}</strong>
                    </span>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('rapor.edit', $rapor) }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                            Edit Rapor
                        </a>

                        @if(!$rapor->isPublished())
                            <form method="POST" action="{{ route('rapor.publish', $rapor) }}" class="inline">
                                @csrf
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                                    Publikasikan Rapor ke Orang Tua
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endcan
        </div>

        <!-- MODAL KOREKSI PRESENSI -->
        @can('update', $rapor)
            <div x-show="openPresensiModal"
                 x-cloak
                 class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">

                <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4"
                     @click.away="openPresensiModal = false">
                    
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-800">Koreksi Presensi Santri Melalui Rapor</h3>
                            <p class="text-[11px] text-slate-500">Santri: {{ $siswa->nama_lengkap }} (Kelas: {{ $rapor->kelas?->nama_kelas }})</p>
                        </div>
                        <button type="button" @click="openPresensiModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                            ✕
                        </button>
                    </div>

                    <form method="POST" action="{{ route('rapor.koreksi-presensi', $rapor) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-[10px] font-extrabold uppercase text-slate-600 mb-1">Tanggal Absensi</label>
                            <input type="date" name="tanggal" x-model="selectedDate" required
                                   class="w-full text-xs rounded-xl border-slate-200 py-2.5 px-3 focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-[10px] font-extrabold uppercase text-slate-600 mb-1">Status Kehadiran Koreksi</label>
                            <select name="status_hadir" x-model="selectedStatus" required
                                    class="w-full text-xs rounded-xl border-slate-200 py-2.5 px-3 focus:border-emerald-500">
                                <option value="hadir">Hadir (H)</option>
                                <option value="sakit">Sakit (S)</option>
                                <option value="izin">Izin (I)</option>
                                <option value="alpa">Alpha / Tanpa Keterangan (A)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-extrabold uppercase text-slate-600 mb-1">Alasan Koreksi (Tercatat di Audit Log)</label>
                            <input type="text" name="alasan_koreksi" x-model="alasanKoreksi" placeholder="Contoh: Ralat surat dokter susulan / salah klik"
                                   class="w-full text-xs rounded-xl border-slate-200 py-2.5 px-3 focus:border-emerald-500">
                        </div>

                        <!-- DAFTAR TANGGAL PRESENSI TERAKHIR UNTUK MEMUDAHKAN PILIH -->
                        @if($absensis->isNotEmpty())
                            <div class="pt-2">
                                <span class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1.5">Riwayat Absensi Santri (Klik untuk memilih tanggal):</span>
                                <div class="max-h-36 overflow-y-auto space-y-1.5 custom-scroll pr-1">
                                    @foreach($absensis->take(15) as $ab)
                                        <button type="button"
                                                @click="selectedDate = '{{ $ab->tanggal->toDateString() }}'; selectedStatus = '{{ strtolower($ab->status_hadir) }}'"
                                                class="w-full text-left p-2 rounded-xl border border-slate-100 hover:border-emerald-300 hover:bg-emerald-50/50 transition flex items-center justify-between text-xs">
                                            <span class="font-bold text-slate-700">{{ $ab->tanggal->translatedFormat('d M Y') }}</span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $ab->status_badge_class }}">
                                                {{ $ab->label_status }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="openPresensiModal = false"
                                    class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200 transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs">
                                Simpan Koreksi Presensi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</x-app-layout>
