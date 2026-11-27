@props([
    'value' => 0,
    'max' => 100,
    'color' => 'indigo',
    'size' => 'md', // sm, md
    'label' => null,
    'showPercent' => false,
    'animated' => true,
])

@php
$pct = $max > 0 ? min(round(($value / $max) * 100), 100) : 0;
$barColor = match ($color) {
    'emerald' => 'bg-emerald-500',
    'amber' => 'bg-amber-500',
    'rose' => 'bg-rose-500',
    'sky' => 'bg-sky-500',
    default => 'bg-indigo-500',
};
$trackSize = $size === 'sm' ? 'h-1.5' : 'h-2.5';
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if ($label || $showPercent)
        <div class="flex items-center justify-between mb-1.5">
            @if ($label)
                <span class="text-xs font-medium text-slate-600">{{ $label }}</span>
            @endif
            @if ($showPercent)
                <span class="text-xs font-semibold text-slate-700">{{ $pct }}%</span>
            @endif
        </div>
    @endif
    <div class="w-full {{ $trackSize }} bg-slate-100 rounded-full overflow-hidden">
        <div
            @if ($animated)
                x-data="{ width: 0 }"
                x-init="setTimeout(() => width = {{ $pct }}, 150)"
                :style="'width: ' + width + '%'"
            @else
                style="width: {{ $pct }}%"
            @endif
            class="{{ $barColor }} {{ $trackSize }} rounded-full transition-all duration-700 ease-out"
        ></div>
    </div>
</div>
