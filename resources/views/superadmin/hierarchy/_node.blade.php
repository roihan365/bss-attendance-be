@props(['node', 'level' => 0])

@php
    /** @var \App\Models\Employee $emp */
    $emp = $node['employee'];
    $u = $emp->user;
    $children = $node['children'];
    $hasChildren = count($children) > 0;
    $roleNames = $u ? $u->getRoleNames() : collect();
    $primaryRole = $roleNames->first() ?? 'employee';

    $avatarBg = match (true) {
        $roleNames->contains('superadmin') => 'from-amber-500 to-orange-500',
        $roleNames->contains('hr') => 'from-purple-600 to-pink-600',
        $roleNames->contains('leader') || $roleNames->contains('admin') => 'from-indigo-600 to-violet-600',
        default => 'from-slate-600 to-slate-700',
    };

    $searchText = strtolower(trim($emp->full_name . ' ' . ($emp->employee_code ?? '') . ' ' . ($emp->position?->name ?? '') . ' ' . ($emp->division?->name ?? '') . ' ' . $roleNames->implode(' ')));
@endphp

<div
    x-data="{ expanded: true }"
    @expand-all.window="expanded = true"
    @collapse-all.window="expanded = false"
    class="relative"
>
    {{-- Node Card --}}
    <div
        x-show="search === '' || @js($searchText).includes(search.toLowerCase()) || {{ $hasChildren ? 'true' : 'false' }}"
        class="group flex items-center justify-between gap-3 p-3.5 rounded-2xl border bg-white transition-all duration-150
            {{ $level === 0 ? 'border-indigo-200 shadow-sm hover:border-indigo-300' : 'border-slate-200/80 hover:border-indigo-200 hover:shadow-xs' }}"
        :class="search !== '' && @js($searchText).includes(search.toLowerCase()) ? 'ring-2 ring-indigo-400 bg-indigo-50/30' : ''"
    >
        <div class="flex items-center gap-3 min-w-0">
            {{-- Expand/Collapse Toggle --}}
            @if ($hasChildren)
                <button
                    type="button"
                    @click="expanded = !expanded"
                    class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-indigo-100 text-slate-600 hover:text-indigo-700 flex items-center justify-center transition shrink-0"
                    :title="expanded ? 'Ciutkan bawahan' : 'Bentangkan bawahan'"
                >
                    <svg class="w-4 h-4 transition-transform duration-200" :class="expanded ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            @else
                <span class="w-7 h-7 flex items-center justify-center text-slate-300 shrink-0">
                    <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                </span>
            @endif

            {{-- Avatar --}}
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br {{ $avatarBg }} text-white font-bold flex items-center justify-center text-xs shadow-xs shrink-0">
                {{ strtoupper(substr($emp->full_name, 0, 2)) }}
            </div>

            {{-- Info --}}
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-sm font-bold text-slate-800 truncate">{{ $emp->full_name }}</span>
                    @if ($emp->employee_code)
                        <span class="text-[10px] font-mono text-slate-400">[{{ $emp->employee_code }}]</span>
                    @endif
                    @foreach ($roleNames as $rName)
                        <x-badge :variant="$rName === 'superadmin' ? 'warning' : ($rName === 'hr' ? 'purple' : (in_array($rName, ['leader', 'admin']) ? 'primary' : 'neutral'))">
                            {{ ucfirst($rName) }}
                        </x-badge>
                    @endforeach
                    @if ($emp->division)
                        <x-badge variant="info">{{ $emp->division->code }}</x-badge>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px] text-slate-500">
                    <span class="font-medium text-slate-700">{{ $emp->position?->name ?? 'Belum ada jabatan' }}</span>
                    @if ($emp->position?->is_hr)
                        <span class="text-purple-600 font-semibold">(HR)</span>
                    @endif
                    <span>&bull;</span>
                    <span class="truncate">{{ $u?->email }}</span>
                    @if ($emp->is_flexible_location)
                        <span>&bull;</span>
                        <span class="text-emerald-600 font-medium">Bebas Lokasi</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Meta & Actions --}}
        <div class="flex items-center gap-2 shrink-0">
            @if ($hasChildren)
                <span class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-semibold">
                    {{ count($children) }} bawahan
                </span>
            @endif
            @if ($u)
                <a
                    href="{{ route('superadmin.users.edit', $u) }}"
                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-700 text-[11px] font-medium transition"
                    title="Ubah atasan / jabatan"
                >
                    Atur
                </a>
            @endif
        </div>
    </div>

    {{-- Children Branch --}}
    @if ($hasChildren)
        <div
            x-show="expanded"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="ml-5 sm:ml-8 pl-4 sm:pl-6 mt-2.5 space-y-2.5 border-l-2 border-indigo-100"
        >
            @foreach ($children as $childNode)
                <div class="relative">
                    <span class="absolute -left-4 sm:-left-6 top-6 w-4 sm:w-6 h-0.5 bg-indigo-100"></span>
                    @include('superadmin.hierarchy._node', ['node' => $childNode, 'level' => $level + 1])
                </div>
            @endforeach
        </div>
    @endif
</div>
