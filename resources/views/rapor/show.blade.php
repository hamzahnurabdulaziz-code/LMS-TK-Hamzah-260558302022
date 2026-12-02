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

                @php
                    $isWaliViewer = auth()->user()?->isWaliMurid() ?? false;
                    $printUrl = $isWaliViewer ? route('wali.rapor.print', $rapor) : route('rapor.print', $rapor);
                    $backUrl = $isWaliViewer
                        ? route('wali.rapor', ['id' => $rapor->siswa_id])
                        : route('rapor.index', ['kelas_id' => $rapor->kelas_id, 'tahun_ajaran_id' => $rapor->tahun_ajaran_id, 'semester' => $rapor->semester]);
                @endphp

                <a href="{{ $printUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Rapor</span>
                </a>

                <a href="{{ $backUrl }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    <span>Kembali ke Daftar</span>
                </a>
            </div>
        </div>
    </x-slot>

    <livewire:rapor.show :rapor="$rapor" :siswa="$siswa" :kategoriHasil="$kategoriHasil" :absensis="$absensis ?? null" />
</x-app-layout>
