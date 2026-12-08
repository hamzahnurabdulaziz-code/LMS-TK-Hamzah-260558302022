<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('kelas.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">← Kembali ke Data Kelas</a>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">Transisi Akademik Aman</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Kenaikan Kelas & Kelulusan Massal Santri</h1>
            <p class="text-xs text-slate-500 mt-0.5">Pindahkan rombongan belajar dari TK-A ke TK-B atau luluskan santri TK-B secara atomik tanpa menghapus riwayat kelas maupun rapor lama.</p>
        </div>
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

    <!-- Panel Kontrol Transisi -->
    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs space-y-5 text-xs">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="sourceKelasId" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">1. Pilih Kelas Asal (Santri Aktif)</label>
                <select id="sourceKelasId" wire:model.live="sourceKelasId" class="w-full rounded-xl border-slate-200 text-slate-800 py-2.5 px-3">
                    <option value="">Semua Kelas Aktif</option>
                    @foreach($allClasses as $kls)
                        <option value="{{ $kls->id }}">
                            Kelas {{ $kls->nama_kelas }} ({{ $kls->tingkat }}) — {{ $kls->tahunAjaran?->nama ?? '-' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="promosiMode" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">2. Jenis Aksi Akademik</label>
                <select id="promosiMode" wire:model.live="mode" class="w-full rounded-xl border-slate-200 text-slate-800 py-2.5 px-3">
                    <option value="naik_kelas">Naik / Pindah ke Rombel Tujuan</option>
                    <option value="lulus">Luluskan Santri (Tamat TK-B)</option>
                </select>
            </div>

            @if($mode === 'naik_kelas')
                <div>
                    <label for="targetKelasId" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">3. Kelas Tujuan Aktif <span class="text-rose-500">*</span></label>
                    <select id="targetKelasId" wire:model="targetKelasId" class="w-full rounded-xl border-slate-200 text-slate-800 py-2.5 px-3">
                        <option value="">-- Pilih Kelas Tujuan --</option>
                        @foreach($activeTargetClasses as $target)
                            @if((string) $target->id !== (string) $sourceKelasId)
                                <option value="{{ $target->id }}">
                                    Kelas {{ $target->nama_kelas }} ({{ $target->tingkat }}) — {{ $target->tahunAjaran?->nama ?? 'Aktif' }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                    @error('targetKelasId') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>
            @else
                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-3.5 text-amber-900 flex items-center">
                    <span>🎓 Status santri terpilih akan diperbarui menjadi <strong>Lulus</strong> dan riwayat kelas sebelumnya dikunci sebagai tamat belajar.</span>
                </div>
            @endif
        </div>

        @error('selectedSiswaIds')
            <p class="text-rose-600 text-xs font-bold">{{ $message }}</p>
        @enderror

        <!-- Tabel Checklist Santri -->
        <div class="border border-slate-200 rounded-2xl overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <label class="inline-flex items-center gap-2.5 font-bold text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model.live="selectAll" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Pilih Semua Santri Ditampilkan ({{ $students->count() }} santri)</span>
                </label>
                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                    Terpilih: {{ count($selectedSiswaIds) }} santri
                </span>
            </div>

            <div class="overflow-x-auto max-h-[420px]" tabindex="0" role="region" aria-label="Daftar santri untuk promosi kelas">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-white text-slate-500 uppercase text-[10px] font-bold sticky top-0">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 text-left w-10">Pilih</th>
                            <th scope="col" class="px-4 py-2.5 text-left">NIS / NISN</th>
                            <th scope="col" class="px-4 py-2.5 text-left">Nama Lengkap Santri</th>
                            <th scope="col" class="px-4 py-2.5 text-left">Kelas Saat Ini</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($students as $s)
                            <tr wire:key="promo-siswa-{{ $s->id }}" class="hover:bg-slate-50/80">
                                <td class="px-4 py-2.5">
                                    <input type="checkbox"
                                           value="{{ $s->id }}"
                                           wire:model.live="selectedSiswaIds"
                                           aria-label="Pilih {{ $s->nama_lengkap }}"
                                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>
                                <td class="px-4 py-2.5 font-mono text-slate-600">{{ $s->nis }} {{ $s->nisn ? '/ ' . $s->nisn : '' }}</td>
                                <td class="px-4 py-2.5 font-bold text-slate-800">{{ $s->nama_lengkap }}</td>
                                <td class="px-4 py-2.5 text-slate-600">
                                    {{ $s->kelasModel ? 'Kelas ' . $s->kelasModel->nama_kelas . ' (' . ($s->kelasModel->tahunAjaran?->nama ?? '-') . ')' : 'Belum ditempatkan' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-slate-500">
                                    Tidak ada santri aktif pada filter kelas asal yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
            <p class="text-[11px] text-slate-500">Seluruh perubahan dicatat ke Audit Log dan dibungkus transaksi database atomik.</p>
            <button type="button"
                    wire:click="executePromotion"
                    wire:confirm="Jalankan proses transisi kelas/kelulusan untuk santri yang dipilih?"
                    wire:loading.attr="disabled"
                    wire:target="executePromotion"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition cursor-pointer disabled:opacity-50">
                <span wire:loading.remove wire:target="executePromotion">
                    {{ $mode === 'lulus' ? 'Proses Kelulusan Santri Terpilih' : 'Proses Kenaikan Kelas Sekarang' }}
                </span>
                <span wire:loading wire:target="executePromotion">Memproses Transisi...</span>
            </button>
        </div>
    </div>
</div>
