@props([
    'variant' => 'neutral',
])

@php
$classes = match ($variant) {
    'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 border-emerald-200',
    'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20 border-rose-200',
    'warning' => 'bg-amber-50 text-amber-700 ring-amber-600/20 border-amber-200',
    'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20 border-sky-200',
    'primary' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 border-indigo-200',
    'purple' => 'bg-purple-50 text-purple-700 ring-purple-600/20 border-purple-200',
    default => 'bg-slate-100 text-slate-700 ring-slate-500/10 border-slate-200',
};
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border {$classes}"]) }}>
    {{ $slot }}
</span>
