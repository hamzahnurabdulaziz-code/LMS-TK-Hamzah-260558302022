<div>
    @if(auth()->user()?->isWaliMurid())
        <!-- WALI DASHBOARD HEADER -->
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Dashboard Orang Tua
                </h2>
            </div>
        </div>
        <livewire:dashboard.wali-dashboard />
    @else
        <livewire:dashboard.admin-dashboard />
    @endif
</div>
