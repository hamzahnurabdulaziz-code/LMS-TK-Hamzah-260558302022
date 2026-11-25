<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Notifikasi & Pesan Sekolah
                </h2>
                <p class="text-xs text-slate-500">Pemberitahuan resmi mengenai ananda dan informasi akademik dari TKIT Al-Kautsar</p>
            </div>

            @if(isset($notifikasis) && $notifikasis->where('dibaca_pada', null)->count() > 0)
                <form method="POST" action="{{ route('notifikasi.readAll') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <livewire:wali.notifikasi />
</x-app-layout>
