@props([
    'title',
    'value',
    'subtitle' => null,
    'color' => 'indigo', // indigo, emerald, amber, rose, sky, violet
    'trend' => null,     // 'up', 'down', or null
    'trendValue' => null, // e.g. '+12%'
])

@php
$colorMap = match ($color) {
    'emerald' => [
        'icon_bg' => 'bg-emerald-100 text-emerald-600',
        'ring' => 'ring-emerald-500/20',
        'accent' => 'text-emerald-600',
        'bar' => 'bg-emerald-500',
    ],
    'amber' => [
        'icon_bg' => 'bg-amber-100 text-amber-600',
        'ring' => 'ring-amber-500/20',
        'accent' => 'text-amber-600',
        'bar' => 'bg-amber-500',
    ],
    'rose' => [
        'icon_bg' => 'bg-rose-100 text-rose-600',
        'ring' => 'ring-rose-500/20',
        'accent' => 'text-rose-600',
        'bar' => 'bg-rose-500',
    ],
    'sky' => [
        'icon_bg' => 'bg-sky-100 text-sky-600',
        'ring' => 'ring-sky-500/20',
        'accent' => 'text-sky-600',
        'bar' => 'bg-sky-500',
    ],
    'violet' => [
        'icon_bg' => 'bg-violet-100 text-violet-600',
        'ring' => 'ring-violet-500/20',
        'accent' => 'text-violet-600',
        'bar' => 'bg-violet-500',
    ],
    default => [
        'icon_bg' => 'bg-indigo-100 text-indigo-600',
        'ring' => 'ring-indigo-500/20',
        'accent' => 'text-indigo-600',
        'bar' => 'bg-indigo-500',
    ],
};
@endphp

<div
    x-data="{ shown: false, displayValue: 0, targetValue: {{ (int) $value }} }"
    x-init="
        setTimeout(() => { shown = true }, 80);
        if (targetValue > 0) {
            let duration = 600;
            let steps = 30;
            let increment = targetValue / steps;
            let current = 0;
            let interval = setInterval(() => {
                current += increment;
                if (current >= targetValue) {
                    displayValue = targetValue;
                    clearInterval(interval);
                } else {
                    displayValue = Math.round(current);
                }
            }, duration / steps);
        }
    "
    x-show="shown"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm hover:shadow-md transition-all duration-200 group relative overflow-hidden']) }}
>
    {{-- Decorative accent bar --}}
    <div class="absolute top-0 left-0 w-full h-0.5 {{ $colorMap['bar'] }} opacity-60"></div>

    <div class="flex items-start justify-between gap-3">
        <div class="flex-1 min-w-0">
            <span class="text-xs font-medium text-slate-500 leading-none">{{ $title }}</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-bold tracking-tight text-slate-900" x-text="displayValue"></span>
                @if ($trend && $trendValue)
                    <span class="inline-flex items-center gap-0.5 text-xs font-semibold {{ $trend === 'up' ? 'text-emerald-600' : 'text-rose-600' }}">
                        @if ($trend === 'up')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18" /></svg>
                        @else
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3" /></svg>
                        @endif
                        {{ $trendValue }}
                    </span>
                @endif
            </div>
            @if ($subtitle)
                <p class="mt-1.5 text-xs text-slate-400">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($icon)
            <div class="w-11 h-11 rounded-xl flex items-center justify-center {{ $colorMap['icon_bg'] }} ring-1 {{ $colorMap['ring'] }} group-hover:scale-105 transition-transform duration-200 shrink-0">
                {{ $icon }}
            </div>
        @endisset
    </div>
</div>
