<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Profil & Identitas Ananda
            </h2>
            <p class="text-xs text-slate-500">Data pribadi santri cilik yang terdaftar di TKIT Al-Kautsar</p>
        </div>
    </x-slot>

    <livewire:wali.anak :wali="$wali" :anakList="$anakList" :selectedAnak="$selectedAnak" />
</x-app-layout>
