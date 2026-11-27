@props(['active' => false, 'href' => '#'])

@php
$classes = ($active ?? false)
            ? 'group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold bg-indigo-600 text-white shadow-sm shadow-indigo-950/40 transition-all'
            : 'group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/80 transition-all';
@endphp

<a {{ $attributes->merge(['href' => $href, 'class' => $classes]) }}>
    @isset($icon)
        <span class="w-5 h-5 shrink-0 {{ ($active ?? false) ? 'text-white' : 'text-slate-400 group-hover:text-slate-200' }} transition-colors">
            {{ $icon }}
        </span>
    @endisset
    <span class="truncate">{{ $slot }}</span>
</a>
