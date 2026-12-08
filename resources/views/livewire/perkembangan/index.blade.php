<div class="space-y-6">

    <!-- ACTION & FILTER BAR -->
    <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-100 text-emerald-800">
                    ⚡ Livewire Real-Time
                </span>
                <p class="text-xs text-slate-500 mt-0.5">Pencarian langsung, filter instan, & bantuan Gemini AI terintegrasi</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('ai-asisten.index') }}"
                   class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-slate-950 text-xs font-bold shadow-sm transition">
                    <span>✨</span>
                    <span>AI Asisten</span>
                </a>
                <button type="button"
                        wire:click="openModal"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Catatan Observasi</span>
                </button>
            </div>
        </div>

        <!-- Filter Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Cari Kata Kunci</label>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari santri, catatan..."
                       class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Pilih Santri</label>
                <select wire:model.live="siswa_id"
                        class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Santri</option>
                    @foreach($siswas as $s)
                        <option wire:key="perkembangan-filter-siswa-{{ $s->id }}" value="{{ $s->id }}">{{ $s->nama_lengkap }} ({{ $s->nis }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Aspek Perkembangan</label>
                <select wire:model.live="aspek"
                        class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Aspek</option>
                    @foreach($aspekList as $asp)
                        <option wire:key="perkembangan-filter-aspek-{{ Str::slug($asp) }}" value="{{ $asp }}">{{ $asp }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Rombel / Kelas</label>
                    <select wire:model.live="kelas_id"
                            class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-emerald-500">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $k)
                            <option wire:key="perkembangan-filter-kelas-{{ $k->id }}" value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                @if($search || $siswa_id || $aspek || $kelas_id)
                    <button type="button"
                            wire:click="resetFilter"
                            class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold self-end">
                        Reset
                    </button>
                @endif
            </div>
        </div>

        @if($toastMessage)
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between">
                <span>✓ {{ $toastMessage }}</span>
                <button type="button" wire:click="$set('toastMessage', '')" class="text-emerald-500 hover:text-emerald-800 font-bold">&times;</button>
            </div>
        @endif
    </div>

    <!-- OBSERVATIONS LIST -->
    <div class="space-y-4">
        @forelse($perkembangans as $p)
            <div wire:key="perkembangan-item-{{ $p->id }}" class="rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-6 shadow-xs hover:border-emerald-300 transition space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                            {{ strtoupper(substr($p->siswa->nama_lengkap ?? 'S', 0, 1)) }}
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">
                                {{ $p->siswa->nama_lengkap ?? 'Santri' }}
                            </h3>
                            <p class="text-[11px] text-slate-400">
                                {{ $p->siswa->kelasModel->nama_kelas ?? ($p->siswa->kelas ?? 'Rombel') }} • NIS: {{ $p->siswa->nis ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 self-start sm:self-center">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-teal-50 text-teal-800 border border-teal-200">
                            {{ $p->aspek_perkembangan }}
                        </span>
                        <span class="text-xs text-slate-400 font-medium">
                            {{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d M Y') }}
                        </span>
                    </div>
                </div>

                <div class="text-xs leading-relaxed text-slate-700 space-y-2.5">
                    <div>
                        <p class="font-bold text-slate-500 uppercase text-[10px] tracking-wider mb-1">Catatan Observasi Guru:</p>
                        <p class="whitespace-pre-line bg-slate-50/80 p-3.5 rounded-2xl border border-slate-100 text-slate-800 leading-relaxed font-medium">
                            {{ $p->catatan }}
                        </p>
                    </div>

                    @if($p->rekomendasi)
                        <div class="bg-amber-50/80 p-3.5 rounded-2xl border border-amber-200/60 text-xs">
                            <p class="font-bold text-amber-900 text-[11px] flex items-center gap-1 mb-1">
                                <span>💡</span> Rekomendasi Tindak Lanjut untuk Ayah Bunda:
                            </p>
                            <p class="text-amber-950 leading-relaxed">{{ $p->rekomendasi }}</p>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <div class="text-[11px] text-slate-400 flex items-center gap-1">
                        <span>Pendidik Pengamat:</span>
                        <strong class="text-slate-600">{{ $p->guru->nama_lengkap ?? 'Ustadz / Ustadzah' }}</strong>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('perkembangan.show', $p) }}"
                           class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold transition">
                            Detail
                        </a>
                        <a href="{{ route('perkembangan.edit', $p) }}"
                           class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                            Edit
                        </a>
                        <button type="button"
                                wire:click="deleteObservasi({{ $p->id }})"
                                wire:confirm="Apakah Anda yakin ingin menghapus catatan observasi ini?"
                                wire:loading.attr="disabled"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold transition cursor-pointer disabled:opacity-50">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-12 text-center rounded-3xl bg-white border border-slate-200/90 text-slate-400 text-xs">
                <p class="text-3xl mb-2">📋</p>
                <p class="font-bold text-slate-600 text-sm">Tidak Ada Catatan Perkembangan yang Sesuai</p>
                <p class="mt-1">Coba sesuaikan kata kunci pencarian atau tambahkan catatan observasi baru.</p>
                <button type="button"
                        wire:click="openModal"
                        class="inline-block mt-3 px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs cursor-pointer">
                    + Tambah Catatan Sekarang
                </button>
            </div>
        @endforelse

        <div class="pt-2">
            {{ $perkembangans->links() }}
        </div>
    </div>

    <!-- MODAL LIVEWIRE: TAMBAH OBSERVASI DENGAN AI INTEGRASI -->
    @if($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm sm:text-base font-bold text-slate-800 flex items-center gap-2">
                        <span>📝</span>
                        <span>Tambah Catatan Observasi Santri</span>
                    </h3>
                    <button type="button" wire:click="closeModal" class="p-1 text-slate-400 hover:text-slate-700 text-lg">&times;</button>
                </div>

                <div class="space-y-3 text-xs">
                    <!-- Santri & Tanggal -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                                Santri <span class="text-rose-500">*</span>
                            </label>
                            <select wire:model="modal_siswa_id" class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                                <option value="">-- Pilih Santri --</option>
                                @foreach($siswas as $s)
                                    <option wire:key="perkembangan-modal-siswa-{{ $s->id }}" value="{{ $s->id }}">{{ $s->nama_lengkap }} ({{ $s->kelasModel->nama_kelas ?? $s->kelas }})</option>
                                @endforeach
                            </select>
                            @error('modal_siswa_id') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                                Tanggal <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" wire:model="modal_tanggal" class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                        </div>
                    </div>

                    <!-- Aspek & Tone -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                                Aspek Perkembangan <span class="text-rose-500">*</span>
                            </label>
                            <select wire:model="modal_aspek" class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                                @foreach($aspekList as $asp)
                                    <option wire:key="perkembangan-modal-aspek-{{ Str::slug($asp) }}" value="{{ $asp }}">{{ $asp }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                                Gaya AI Narasi
                            </label>
                            <select wire:model="modal_tone" class="w-full text-xs rounded-xl border border-slate-300 p-2.5">
                                <option value="islami">🕌 Santun Islami</option>
                                <option value="formal">📋 Formal PAUD</option>
                                <option value="ringkas">⚡ Ringkas Lugas</option>
                            </select>
                        </div>
                    </div>

                    <!-- Catatan Observasi with AI Helper button -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-bold uppercase text-[10px] text-slate-600">
                                Catatan Pengamatan <span class="text-rose-500">*</span>
                            </label>
                            <button type="button"
                                    wire:click="rapikanDenganAi"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-600 hover:text-amber-800 hover:underline cursor-pointer">
                                <span>✨</span>
                                <span wire:loading.remove wire:target="rapikanDenganAi">Rapikan dengan Gemini AI</span>
                                <span wire:loading wire:target="rapikanDenganAi">Sedang merapikan...</span>
                            </button>
                        </div>
                        <textarea wire:model="modal_catatan"
                                  rows="3"
                                  placeholder="Ketik poin pengamatan di sini, lalu klik 'Rapikan dengan Gemini AI' untuk narasi rapi otomatis..."
                                  class="w-full text-xs rounded-xl border border-slate-300 p-3"></textarea>
                        @error('modal_catatan') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <!-- Rekomendasi Orang Tua -->
                    <div>
                        <label class="block font-bold uppercase text-[10px] text-slate-600 mb-1">
                            Rekomendasi Tindak Lanjut Orang Tua (Opsional)
                        </label>
                        <textarea wire:model="modal_rekomendasi"
                                  rows="2"
                                  placeholder="Saran konkret pembiasaan untuk ayah bunda di rumah..."
                                  class="w-full text-xs rounded-xl border border-slate-300 p-3"></textarea>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="simpanObservasi"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-700/20 cursor-pointer">
                        Simpan Catatan Observasi
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
