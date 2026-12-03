@props([
    'status' => 'hadir',
])

@php
    $normalized = strtolower(trim($status));
    $classes = match ($normalized) {
        'hadir' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'sakit' => 'bg-amber-100 text-amber-800 border-amber-200',
        'izin' => 'bg-blue-100 text-blue-800 border-blue-200',
        'alpa', 'alpha' => 'bg-rose-100 text-rose-800 border-rose-200',
        'published', 'sudah_dibagikan', 'diterbitkan', 'aktif' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'draft', 'draf', 'pending' => 'bg-slate-100 text-slate-700 border-slate-200',
        'nonaktif', 'arsip' => 'bg-gray-100 text-gray-600 border-gray-200',
        'bsb' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        'bsh' => 'bg-teal-100 text-teal-800 border-teal-300',
        'mb' => 'bg-amber-100 text-amber-800 border-amber-300',
        'bb' => 'bg-rose-100 text-rose-800 border-rose-300',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border capitalize $classes"]) }}>
    {{ $slot->isEmpty() ? $status : $slot }}
</span>
