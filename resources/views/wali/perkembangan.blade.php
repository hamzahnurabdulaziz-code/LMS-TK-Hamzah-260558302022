<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Catatan Observasi Perkembangan Ananda
                </h2>
                <p class="text-xs text-slate-500">Pemantauan tumbuh kembang pribadi dan rekomendasi dari ustadzah pendamping</p>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold">
                    <span>🔒</span> Khusus Perkembangan Ananda Pribadi
                </span>
            </div>
        </div>
    </x-slot>

    <livewire:wali.perkembangan :selectedAnakId="request('id')" />
</x-app-layout>
