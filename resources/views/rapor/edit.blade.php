<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Edit Rapor Perkembangan Santri
                </h2>
                <p class="text-xs text-slate-500">Santri: <strong class="text-slate-700">{{ $siswa->nama_lengkap }}</strong> | Kelas: <strong class="text-emerald-700">{{ $rapor->kelas?->nama_kelas }}</strong></p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('rapor.show', $rapor) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Preview Rapor</span>
                </a>
                <a href="{{ route('rapor.show', $rapor) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 transition">
                    <span>Batalkan Perubahan</span>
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

        <!-- HEADER DATA MASTER (READ ONLY) -->
        <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                <div class="flex items-center gap-4">
                    <img src="{{ $siswa->foto_url }}" alt="{{ $siswa->nama_lengkap }}" class="w-16 h-16 rounded-2xl object-cover border-2 border-emerald-500 shadow-sm">
                    <div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-800">{{ $siswa->nama_lengkap }}</h3>
                        <p class="text-xs text-slate-500">NIS: <span class="font-bold text-slate-700">{{ $siswa->nis ?? '-' }}</span> | Status: <span class="font-bold text-emerald-700">{{ $siswa->status }}</span></p>
                        <p class="text-[11px] text-amber-600 font-semibold mt-0.5">Identitas santri dikunci mengikuti data master sekolah</p>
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

            <!-- REKAP PRESENSI DENGAN TOMBOL UBAH PRESENSI -->
            <div class="pt-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                    <div>
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Rekapitulasi Kehadiran Santri</h4>
                        <p class="text-[11px] text-slate-400">Dihitung otomatis dari sumber data absensi harian MySQL</p>
                    </div>
                    <button type="button" @click="openPresensiModal = true"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                        <span>Ubah Presensi</span>
                    </button>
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

        <!-- FORMULIR EDIT RAPOR UTAMA -->
        <form method="POST" action="{{ route('rapor.update', $rapor) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- SECTION: CATATAN PERKEMBANGAN & REKOMENDASI -->
            <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs space-y-5">
                <div>
                    <h4 class="text-base font-extrabold text-slate-800">Catatan Perkembangan & Narasi Capaian</h4>
                    <p class="text-xs text-slate-500">Perbarui narasi holistik capaian perkembangan dan rekomendasi santri</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Narasi Capaian Pembelajaran
                        </label>
                        <textarea name="narasi_capaian" rows="4" placeholder="Tuliskan narasi capaian aspek nilai agama & moral, motorik, kognitif, bahasa, dan sosial emosional..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-emerald-500 outline-none leading-relaxed">{{ old('narasi_capaian', $rapor->narasi_capaian) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Rekomendasi Pembelajaran Berikutnya
                        </label>
                        <textarea name="rekomendasi" rows="3" placeholder="Saran stimulasi dan tindak lanjut bagi orang tua di rumah..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-emerald-500 outline-none leading-relaxed">{{ old('rekomendasi', $rapor->rekomendasi) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- SECTION: MATRIKS PENILAIAN KEGIATAN & INDIKATOR -->
            <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
                <div>
                    <h4 class="text-base font-extrabold text-slate-800">Pembaruan Penilaian Observasi & Kegiatan</h4>
                    <p class="text-xs text-slate-500">Sesuaikan skala capaian (BB, MB, BSH, BSB) dan catatan guru untuk setiap kegiatan</p>
                </div>

                @forelse($kategoriHasil as $kategoriNama => $items)
                    <div class="rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-4 py-2.5 bg-emerald-50/70 border-b border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-extrabold text-emerald-900">{{ $kategoriNama }}</span>
                            <span class="text-[10px] text-emerald-700 font-bold">{{ count($items) }} Kegiatan</span>
                        </div>
                        <div class="divide-y divide-slate-100 p-2">
                            @foreach($items as $it)
                                @php
                                    $kegId = $it['kegiatan']->id;
                                @endphp
                                <div class="p-3.5 space-y-3 rounded-xl hover:bg-slate-50/70 transition">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div>
                                            <h5 class="text-xs font-bold text-slate-800">{{ $it['kegiatan']->nama_kegiatan }}</h5>
                                            @if($it['kegiatan']->indikator_penilaian)
                                                <p class="text-[11px] text-slate-500">Indikator: {{ $it['kegiatan']->indikator_penilaian }}</p>
                                            @endif
                                        </div>

                                        <div class="w-full sm:w-48">
                                            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Skala Capaian</label>
                                            <select name="penilaians[{{ $kegId }}][skala_capaian]"
                                                    class="w-full text-xs rounded-xl border-slate-200 py-1.5 px-3 focus:border-emerald-500 font-bold">
                                                <option value="" {{ empty($it['capaian']) ? 'selected' : '' }}>-- Belum Dinilai --</option>
                                                <option value="BB" {{ $it['capaian'] === 'BB' ? 'selected' : '' }}>BB (Belum Berkembang)</option>
                                                <option value="MB" {{ $it['capaian'] === 'MB' ? 'selected' : '' }}>MB (Mulai Berkembang)</option>
                                                <option value="BSH" {{ $it['capaian'] === 'BSH' ? 'selected' : '' }}>BSH (Berkembang Sesuai Harapan)</option>
                                                <option value="BSB" {{ $it['capaian'] === 'BSB' ? 'selected' : '' }}>BSB (Berkembang Sangat Baik)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <input type="text" name="penilaians[{{ $kegId }}][catatan_guru]"
                                               value="{{ old("penilaians.{$kegId}.catatan_guru", $it['catatan'] !== '-' ? $it['catatan'] : '') }}"
                                               placeholder="Catatan observasi khusus guru untuk kegiatan ini..."
                                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:border-emerald-500 outline-none">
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
            </div>

            <!-- SECTION: PESAN WALI KELAS & REVISI -->
            <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs space-y-4">
                <div>
                    <h4 class="text-base font-extrabold text-slate-800">Catatan Wali Kelas & Informasi Revisi</h4>
                    <p class="text-xs text-slate-500">Pesan resmi yang akan dibaca orang tua pada lembar rapor</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Catatan & Pesan Wali Kelas untuk Orang Tua
                    </label>
                    <textarea name="catatan_wali_kelas" rows="3" placeholder="Tuliskan motivasi, apresiasi ibadah dan tahfiz, serta penguatan karakter..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-emerald-500 outline-none leading-relaxed">{{ old('catatan_wali_kelas', $rapor->catatan_wali_kelas) }}</textarea>
                </div>

                @if($rapor->isPublished())
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200">
                        <label class="block text-xs font-bold text-amber-900 uppercase tracking-wider mb-1.5">
                            Alasan Revisi Rapor (Rapor Ini Sudah Pernah Diterbitkan)
                        </label>
                        <input type="text" name="catatan_revisi" value="{{ old('catatan_revisi') }}"
                               placeholder="Contoh: Perbaikan nilai tahfiz atas hafalan juz 30 susulan / koreksi presensi sakit"
                               class="w-full px-3 py-2 rounded-xl border border-amber-300 text-xs focus:border-amber-500 outline-none">
                        <p class="text-[11px] text-amber-700 mt-1">Alasan revisi akan tercatat permanen pada Riwayat Revisi versi {{ $rapor->versi + 1 }}</p>
                    </div>
                @endif
            </div>

            <!-- BUTTONS ACTION BAR -->
            <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <a href="{{ route('rapor.show', $rapor) }}"
                       class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batalkan Perubahan
                    </a>
                    <a href="{{ route('rapor.show', $rapor) }}"
                       class="px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold border border-blue-200 transition">
                        Preview Rapor
                    </a>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" name="action_type" value="draft"
                            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                        Simpan Draft
                    </button>

                    @can('publish', $rapor)
                        <button type="submit" name="action_type" value="publish"
                                onclick="return confirm('Apakah Anda yakin ingin mempublikasikan versi rapor ini kepada orang tua?')"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                            Publikasikan Rapor
                        </button>
                    @endcan
                </div>
            </div>
        </form>

        <!-- MODAL KOREKSI PRESENSI -->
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
                        <h3 class="text-sm font-extrabold text-slate-800">Ubah & Koreksi Presensi Santri</h3>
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
                        <input type="text" name="alasan_koreksi" x-model="alasanKoreksi" placeholder="Contoh: Ralat surat izin dokter / salah input"
                               class="w-full text-xs rounded-xl border-slate-200 py-2.5 px-3 focus:border-emerald-500">
                    </div>

                    @if($absensis->isNotEmpty())
                        <div class="pt-2">
                            <span class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1.5">Pilih dari Riwayat Presensi:</span>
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
    </div>
</x-app-layout>
