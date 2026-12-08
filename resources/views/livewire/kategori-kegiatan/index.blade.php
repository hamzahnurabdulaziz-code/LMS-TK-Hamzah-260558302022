<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Master Kurikulum PAUD
                </span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Kategori & Aspek Kegiatan Pembelajaran</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola pengelompokan aspek capaian perkembangan anak usia dini pada modul kegiatan dan rapor.</p>
        </div>

        <button type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition cursor-pointer shrink-0">
            <span>＋</span>
            <span>Tambah Kategori</span>
        </button>
    </div>

    @if(session('success'))
        <div role="status" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold shadow-xs">
            {{ session('error') }}
        </div>
    @endif

    <div class="rounded-3xl bg-white border border-slate-200/90 p-5 shadow-xs space-y-4">
        <div class="max-w-sm">
            <label for="katSearch" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Cari Kategori</label>
            <input id="katSearch" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau deskripsi aspek..." class="w-full rounded-xl border-slate-200 text-slate-800 text-xs py-2 px-3">
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-2xl" tabindex="0" role="region" aria-label="Tabel kategori kegiatan">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-center w-16">Urutan</th>
                        <th scope="col" class="px-4 py-3 text-left">Nama Kategori / Aspek</th>
                        <th scope="col" class="px-4 py-3 text-left">Deskripsi</th>
                        <th scope="col" class="px-4 py-3 text-center">Kegiatan Terkait</th>
                        <th scope="col" class="px-4 py-3 text-center">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($kategoris as $kat)
                        <tr wire:key="kat-row-{{ $kat->id }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-center font-mono font-bold text-slate-600">{{ $kat->urutan }}</td>
                            <td class="px-4 py-3 font-bold text-slate-800">{{ $kat->nama_kategori }}</td>
                            <td class="px-4 py-3 text-slate-600 max-w-md">{{ $kat->deskripsi ?: '-' }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $kat->kegiatans_count }} kegiatan</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase {{ $kat->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ $kat->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="toggleStatus({{ $kat->id }})" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold text-[11px] cursor-pointer">
                                        {{ $kat->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                    <button type="button" wire:click="openEditModal({{ $kat->id }})" class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100 font-semibold text-[11px] cursor-pointer">
                                        Ubah
                                    </button>
                                    <button type="button"
                                            wire:click="deleteKategori({{ $kat->id }})"
                                            wire:confirm="Hapus kategori kegiatan ini?"
                                            class="px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 font-semibold text-[11px] cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-slate-500">
                                Belum ada master kategori kegiatan yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="modalKatTitle">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-md p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h2 id="modalKatTitle" class="text-base font-extrabold text-slate-800">
                        {{ $editingId ? 'Ubah Kategori Kegiatan' : 'Tambah Kategori Kegiatan' }}
                    </h2>
                    <button type="button" wire:click="closeModal" aria-label="Tutup dialog" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold cursor-pointer">✕</button>
                </div>

                <form wire:submit="save" class="space-y-4 text-xs">
                    <div>
                        <label for="namaKategori" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Nama Kategori / Aspek <span class="text-rose-500">*</span></label>
                        <input id="namaKategori" type="text" wire:model="namaKategori" required placeholder="Contoh: Nilai Agama dan Budi Pekerti" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                        @error('namaKategori') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="urutanKat" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Urutan Rapor <span class="text-rose-500">*</span></label>
                            <input id="urutanKat" type="number" min="1" max="999" wire:model="urutan" required class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                            @error('urutan') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="statusKat" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Status</label>
                            <select id="statusKat" wire:model="status" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                            @error('status') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="deskripsiKat" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Deskripsi Singkat</label>
                        <textarea id="deskripsiKat" rows="3" wire:model="deskripsi" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3"></textarea>
                        @error('deskripsi') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs cursor-pointer disabled:opacity-50">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
