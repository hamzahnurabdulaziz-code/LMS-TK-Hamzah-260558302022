<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('success') }}</span>
            <span class="text-lg">✓</span>
        </div>
    @endif

    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs">
        <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-5">
            <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                ✉️
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-800">Konfigurasi Pengiriman Email</h3>
                <p class="text-xs text-slate-500">Pengaturan SMTP dan notifikasi sistem TKIT Al-Kautsar</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
                <label class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Mailer Default</label>
                <input type="text" readonly value="{{ $mailMailer }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 font-mono">
            </div>

            <div>
                <label class="block font-bold text-slate-500 uppercase text-[10px] mb-1">SMTP Host</label>
                <input type="text" readonly value="{{ $mailHost }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 font-mono">
            </div>

            <div>
                <label class="block font-bold text-slate-500 uppercase text-[10px] mb-1">SMTP Port</label>
                <input type="text" readonly value="{{ $mailPort }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 font-mono">
            </div>

            <div>
                <label class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Pengirim (From Address)</label>
                <input type="text" readonly value="{{ $mailFromAddress }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 font-mono">
            </div>
        </div>

        <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
            <span class="text-[11px] text-slate-400">Pengaturan ini diatur melalui environment (.env) server.</span>
            <button type="button"
                    wire:click="testConnection"
                    wire:loading.attr="disabled"
                    wire:target="testConnection"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition cursor-pointer disabled:opacity-50">
                <span wire:loading.remove wire:target="testConnection">Uji Status Konfigurasi</span>
                <span wire:loading wire:target="testConnection">Menguji...</span>
            </button>
        </div>
    </div>
</div>
