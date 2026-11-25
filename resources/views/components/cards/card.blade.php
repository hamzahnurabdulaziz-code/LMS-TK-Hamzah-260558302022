@props([
    'title' => null,
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden']) }}>
    @if($title || isset($header))
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            @if(isset($header))
                {{ $header }}
            @else
                <div>
                    <h3 class="text-sm font-extrabold text-slate-800 tracking-tight">{{ $title }}</h3>
                    @if($subtitle)
                        <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="p-5">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 text-xs text-slate-500">
            {{ $footer }}
        </div>
    @endisset
</div>
