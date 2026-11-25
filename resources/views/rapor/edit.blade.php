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

    <livewire:rapor.edit :rapor="$rapor" :siswa="$siswa" :kategoriHasil="$kategoriHasil" :absensis="$absensis" />
</x-app-layout>
