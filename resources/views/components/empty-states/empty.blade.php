@props([
    'title' => 'Belum Ada Data',
    'description' => 'Data untuk bagian ini belum tersedia saat ini.',
    'icon' => '📂',
])

<div {{ $attributes->merge(['class' => 'p-8 sm:p-12 text-center rounded-2xl bg-white border border-dashed border-slate-200']) }}>
    <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center text-2xl">
        {{ $icon }}
    </div>
    <h3 class="text-sm font-extrabold text-slate-800 tracking-tight">{{ $title }}</h3>
    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto leading-relaxed">{{ $description }}</p>
    @if($slot->isNotEmpty())
        <div class="mt-4 flex items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
