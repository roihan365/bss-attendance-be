@props([
    'title' => null,
    'description' => null,
    'collapsible' => false,
    'collapsed' => false,
])

@php
$alpineData = $collapsible ? "x-data=\"{ open: " . ($collapsed ? 'false' : 'true') . " }\"" : '';
@endphp

<div {!! $alpineData !!} {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden']) }}>
    @if ($title || isset($action))
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3 bg-white">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                @if ($collapsible)
                    <button type="button" @click="open = !open" class="p-1 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition shrink-0">
                        <svg class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-0' : '-rotate-90'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h3 class="text-sm font-semibold text-slate-900 truncate">{{ $title }}</h3>
                    @endif
                    @if ($description)
                        <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $description }}</p>
                    @endif
                </div>
            </div>
            @isset($action)
                <div class="flex items-center gap-2 shrink-0">
                    {{ $action }}
                </div>
            @endisset
        </div>
    @endif

    <div
        @if ($collapsible)
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
        @endif
        class="p-5"
    >
        {{ $slot }}
    </div>

    @isset($footer)
        <div
            @if ($collapsible) x-show="open" @endif
            class="px-5 py-3 bg-slate-50/80 border-t border-slate-100 text-xs text-slate-500"
        >
            {{ $footer }}
        </div>
    @endisset
</div>
