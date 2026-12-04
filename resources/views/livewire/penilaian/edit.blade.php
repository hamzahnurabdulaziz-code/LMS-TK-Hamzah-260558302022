<div class="max-w-2xl mx-auto">
    @if (session('error'))
        <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif
    @if (session('success'))
        <div class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form wire:submit.prevent="save" method="POST" action="{{ route('penilaian.update', $penilaian) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="tanggal_penilaian" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tanggal Penilaian <span class="text-rose-500">*</span></label>
                <input id="tanggal_penilaian" type="date" wire:model="tanggalPenilaian" name="tanggal_penilaian" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none">
                @error('tanggalPenilaian') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                @error('tanggal_penilaian') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Skala Capaian Perkembangan <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $skalaCapaian === 'BB' ? 'border-amber-400 bg-amber-50' : 'border-slate-200 hover:bg-slate-50' }}">
                        <input type="radio" wire:model="skalaCapaian" name="skala_capaian" value="BB" class="mb-1">
                        <span class="block text-xs font-extrabold text-amber-800">BB</span>
                        <span class="text-[10px] text-slate-500">Belum Berkembang</span>
                    </label>
                    <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $skalaCapaian === 'MB' ? 'border-sky-400 bg-sky-50' : 'border-slate-200 hover:bg-slate-50' }}">
                        <input type="radio" wire:model="skalaCapaian" name="skala_capaian" value="MB" class="mb-1">
                        <span class="block text-xs font-extrabold text-sky-800">MB</span>
                        <span class="text-[10px] text-slate-500">Mulai Berkembang</span>
                    </label>
                    <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $skalaCapaian === 'BSH' ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 hover:bg-slate-50' }}">
                        <input type="radio" wire:model="skalaCapaian" name="skala_capaian" value="BSH" class="mb-1">
                        <span class="block text-xs font-extrabold text-emerald-800">BSH</span>
                        <span class="text-[10px] text-slate-500">Sesuai Harapan</span>
                    </label>
                    <label class="p-3 rounded-2xl border cursor-pointer text-center {{ $skalaCapaian === 'BSB' ? 'border-purple-400 bg-purple-50' : 'border-slate-200 hover:bg-slate-50' }}">
                        <input type="radio" wire:model="skalaCapaian" name="skala_capaian" value="BSB" class="mb-1">
                        <span class="block text-xs font-extrabold text-purple-800">BSB</span>
                        <span class="text-[10px] text-slate-500">Sangat Baik</span>
                    </label>
                </div>
                @error('skalaCapaian') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                @error('skala_capaian') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="catatan_guru" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Catatan Observasi Guru</label>
                <textarea id="catatan_guru" wire:model="catatanGuru" name="catatan_guru" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none"></textarea>
                @error('catatanGuru') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                @error('catatan_guru') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="status_penilaian" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Status <span class="text-rose-500">*</span></label>
                <select id="status_penilaian" wire:model="status" name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 outline-none bg-white">
                    <option value="final">Final</option>
                    <option value="draft">Draft</option>
                </select>
                @error('status') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="pt-4 flex items-center justify-between border-t border-slate-100">
                <a href="{{ route('penilaian.riwayat') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Kembali
                </a>
                <button type="submit"
                        wire:loading.attr="disabled"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">Simpan Koreksi</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
</div>
