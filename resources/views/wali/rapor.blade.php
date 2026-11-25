<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                    Rapor Perkembangan Ananda
                </h2>
                <p class="text-xs text-slate-500">Laporan hasil belajar dan perkembangan berkala santri TKIT Al-Kautsar</p>
            </div>
        </div>
    </x-slot>

    <livewire:wali.rapor
        :wali="$wali"
        :anakList="$anakList"
        :selectedAnak="$selectedAnak"
        :rapors="$rapors"
    />
</x-app-layout>
