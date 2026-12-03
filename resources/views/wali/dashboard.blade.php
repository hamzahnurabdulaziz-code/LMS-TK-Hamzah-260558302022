<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Dashboard Orang Tua
                </h2>
            </div>

            @php
                $unreadCount = isset($unreadNotifCount)
                    ? (int) $unreadNotifCount
                    : (auth()->user()?->wali?->notifikasis()->whereNull('dibaca_pada')->count() ?? 0);
            @endphp
            @if($unreadCount > 0)
                <a href="{{ route('wali.notifikasi') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold hover:bg-rose-100 transition">
                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                    <span>{{ $unreadCount }} Pesan Baru</span>
                </a>
            @endif
        </div>
    </x-slot>

    <livewire:dashboard.wali-dashboard />
</x-app-layout>
