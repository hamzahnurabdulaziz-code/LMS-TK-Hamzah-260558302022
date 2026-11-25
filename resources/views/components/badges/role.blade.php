@props([
    'role' => 'wali_murid',
])

@php
    $normalized = strtolower(trim($role));
    $classes = match ($normalized) {
        'admin' => 'bg-purple-100 text-purple-800 border-purple-200',
        'guru' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'kepala_sekolah' => 'bg-teal-100 text-teal-800 border-teal-200',
        'wali_murid' => 'bg-amber-100 text-amber-800 border-amber-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
    $label = match ($normalized) {
        'admin' => 'Administrator',
        'guru' => 'Tenaga Pendidik',
        'kepala_sekolah' => 'Kepala Sekolah',
        'wali_murid' => 'Wali Santri',
        default => ucfirst($role),
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border $classes"]) }}>
    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
    <span>{{ $slot->isEmpty() ? $label : $slot }}</span>
</span>
