<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Kalender & Agenda Sekolah
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">Tersinkron ke Portal Wali Murid</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Jadwal Kegiatan Sekolah & Kelas</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola jadwal kegiatan akademik, outing class, pertemuan orang tua, dan agenda harian santri.</p>
        </div>

        @if($isAdmin || !empty($allowedKelasIds))
            <button type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition cursor-pointer shrink-0">
                <span>＋</span>
                <span>Tambah Jadwal Kegiatan</span>
            </button>
        @endif
    </div>

    @if(session('success'))
        <div role="status" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('success') }}</span>
            <span class="text-lg">✓</span>
        </div>
    @endif

    <!-- Filter Bar -->
    <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
        <div>
            <label for="jadwalSearch" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Cari Agenda / Lokasi</label>
            <input id="jadwalSearch" type="search" wire:model.live.debounce.300ms="search" placeholder="Ketik nama kegiatan atau lokasi..." class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
        </div>

        <div>
            <label for="jadwalKategori" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Kategori Kegiatan</label>
            <select id="jadwalKategori" wire:model.live="filterKategori" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                <option value="">Semua Kategori</option>
                @foreach($kategoriOptions as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="jadwalKelasFilter" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Sasaran Kelas</label>
            <select id="jadwalKelasFilter" wire:model.live="filterKelasId" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                <option value="">Semua Sasaran</option>
                <option value="umum">Seluruh Sekolah (Umum)</option>
                @foreach($kelasOptions as $kls)
                    <option value="{{ $kls->id }}">Kelas {{ $kls->nama_kelas }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Table -->
    <div class="rounded-3xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel jadwal kegiatan sekolah">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 text-left">Tanggal & Waktu</th>
                        <th scope="col" class="px-4 py-3.5 text-left">Agenda Kegiatan</th>
                        <th scope="col" class="px-4 py-3.5 text-left">Sasaran & Lokasi</th>
                        <th scope="col" class="px-4 py-3.5 text-center">Status Portal Wali</th>
                        <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($jadwals as $item)
                        @php
                            $canMutate = $isAdmin || ($item->kelas_id !== null && in_array((int) $item->kelas_id, $allowedKelasIds ?? [], true));
                        @endphp
                        <tr wire:key="jadwal-row-{{ $item->id }}" class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3.5 whitespace-nowrap align-top">
                                <div class="font-bold text-slate-800">{{ $item->tanggal?->translatedFormat('d M Y') ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $item->waktu ?: 'Waktu menyesuaikan' }}</div>
                            </td>
                            <td class="px-4 py-3.5 align-top max-w-md">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                        {{ $kategoriOptions[$item->kategori] ?? ucfirst((string) $item->kategori) }}
                                    </span>
                                </div>
                                <div class="font-bold text-slate-800 text-sm">{{ $item->kegiatan }}</div>
                                @if($item->keterangan)
                                    <p class="text-[11px] text-slate-500 mt-1 line-clamp-2">{{ $item->keterangan }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-semibold text-slate-700">
                                    {{ $item->kelas ? 'Kelas ' . $item->kelas->nama_kelas : 'Seluruh Sekolah' }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">📍 {{ $item->lokasi ?: 'TKIT Al-Kautsar' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-center align-top whitespace-nowrap">
                                @if($item->is_published)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Tayang
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        Draf
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right align-top whitespace-nowrap">
                                @if($canMutate)
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                wire:click="togglePublish({{ $item->id }})"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold text-[11px] cursor-pointer">
                                            {{ $item->is_published ? 'Sembunyikan' : 'Tayangkan' }}
                                        </button>
                                        <button type="button"
                                                wire:click="openEditModal({{ $item->id }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100 font-semibold text-[11px] cursor-pointer">
                                            Ubah
                                        </button>
                                        <button type="button"
                                                wire:click="deleteJadwal({{ $item->id }})"
                                                wire:confirm="Hapus jadwal kegiatan ini dari kalender sekolah?"
                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 font-semibold text-[11px] cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Agenda Sekolah</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                <div class="text-2xl mb-2">📅</div>
                                <div class="font-bold text-slate-700">Belum ada agenda jadwal kegiatan</div>
                                <p class="text-xs text-slate-500 mt-1">Tambahkan jadwal kegiatan baru agar langsung tampil di dashboard dan portal wali murid.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jadwals->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                {{ $jadwals->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Create / Edit -->
    @if($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="modalJadwalTitle">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h2 id="modalJadwalTitle" class="text-base font-extrabold text-slate-800">
                        {{ $editingId ? 'Perbarui Jadwal Kegiatan' : 'Tambah Jadwal Kegiatan Baru' }}
                    </h2>
                    <button type="button" wire:click="closeModal" aria-label="Tutup dialog" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold cursor-pointer">✕</button>
                </div>

                <form wire:submit="save" class="space-y-4 text-xs">
                    <div>
                        <label for="formKegiatan" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Nama Kegiatan / Agenda <span class="text-rose-500">*</span></label>
                        <input id="formKegiatan" type="text" wire:model="kegiatan" required placeholder="Contoh: Manasik Haji Cilik Santri TK-A & TK-B" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                        @error('kegiatan') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="formKategori" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Kategori <span class="text-rose-500">*</span></label>
                            <select id="formKategori" wire:model="kategori" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                                @foreach($kategoriOptions as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('kategori') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="formKelasId" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Sasaran Kelas</label>
                            <select id="formKelasId" wire:model="kelasId" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                                @if($isAdmin)
                                    <option value="">Seluruh Sekolah (Semua Kelas)</option>
                                @endif
                                @foreach($kelasOptions as $kls)
                                    <option value="{{ $kls->id }}">Kelas {{ $kls->nama_kelas }}</option>
                                @endforeach
                            </select>
                            @error('kelasId') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="formTanggal" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Tanggal Pelaksanaan <span class="text-rose-500">*</span></label>
                            <input id="formTanggal" type="date" wire:model="tanggal" required class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                            @error('tanggal') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="formWaktu" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Rentang Waktu</label>
                            <input id="formWaktu" type="text" wire:model="waktu" placeholder="08:00 - 10:30 WIB" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                            @error('waktu') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="formLokasi" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Lokasi Kegiatan</label>
                        <input id="formLokasi" type="text" wire:model="lokasi" placeholder="Aula Utama TKIT Al-Kautsar" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                        @error('lokasi') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="formKeterangan" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Keterangan / Perlengkapan Santri</label>
                        <textarea id="formKeterangan" rows="3" wire:model="keterangan" placeholder="Catatan seragam atau perlengkapan yang perlu dibawa santri..." class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3"></textarea>
                        @error('keterangan') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-center gap-2.5 pt-1 cursor-pointer">
                        <input type="checkbox" wire:model="isPublished" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="font-semibold text-slate-700">Langsung tayangkan ke Portal Wali Murid & Dashboard</span>
                    </label>

                    <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs cursor-pointer disabled:opacity-50">
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Jadwal' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
