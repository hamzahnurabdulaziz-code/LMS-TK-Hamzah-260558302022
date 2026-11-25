<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Agenda & Jadwal Kegiatan Sekolah
            </h2>
            <p class="text-xs text-slate-500">Jadwal kegiatan belajar, outing class, dan parenting TKIT Al-Kautsar</p>
        </div>
    </x-slot>

    <livewire:wali.jadwal :jadwals="$jadwals" />
</x-app-layout>
