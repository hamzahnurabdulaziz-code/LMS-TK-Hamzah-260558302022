@props([
    'title' => 'Statistik',
    'value' => '0',
    'subtext' => null,
    'icon' => null,
    'color' => 'emerald',
])

@php
    $bgClass = match ($color) {
        'emerald' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
        'amber' => 'bg-amber-50 text-amber-600 border-amber-100',
        'blue' => 'bg-blue-50 text-blue-600 border-blue-100',
        'rose' => 'bg-rose-50 text-rose-600 border-rose-100',
        'purple' => 'bg-purple-50 text-purple-600 border-purple-100',
        default => 'bg-slate-50 text-slate-600 border-slate-100',
    };
@endphp

<div {{ $attributes->merge(['class' => 'p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-xs flex items-center justify-between gap-4']) }}>
    <div class="min-w-0">
        <p class="text-xs font-semibold text-slate-500 truncate">{{ $title }}</p>
        <p class="text-xl sm:text-2xl font-extrabold text-slate-800 mt-1 tracking-tight">{{ $value }}</p>
        @if($subtext)
            <p class="text-[11px] text-slate-400 mt-1 truncate">{{ $subtext }}</p>
        @endif
    </div>

    @if($icon || isset($iconSlot))
        <div class="w-12 h-12 rounded-xl flex items-center justify-center border flex-shrink-0 {{ $bgClass }}">
            @if(isset($iconSlot))
                {{ $iconSlot }}
            @else
                <span class="text-xl">{!! $icon !!}</span>
            @endif
        </div>
    @endif
</div>
