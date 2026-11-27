<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Manajemen Karyawan & Pengguna') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Kelola data seluruh akun, penugasan divisi, dan peran sistem</p>
        </div>

        <a href="{{ route('superadmin.users.create') }}" class="inline-flex items-center gap-1.5 py-2 px-3.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Pengguna Baru
        </a>
    </x-slot>

    <!-- Filter Card -->
    <x-card class="mb-6">
        <form method="GET" action="{{ route('superadmin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            <div>
                <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Nama / Email</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cari..." class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
            </div>

            <div>
                <label for="division_id" class="block text-xs font-medium text-slate-600 mb-1">Divisi</label>
                <select name="division_id" id="division_id" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua Divisi</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" {{ request('division_id') == $div->id ? 'selected' : '' }}>
                            {{ $div->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="role" class="block text-xs font-medium text-slate-600 mb-1">Role</label>
                <select name="role" id="role" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->name }}" {{ request('role') == $r->name ? 'selected' : '' }}>
                            {{ ucfirst($r->name) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="w-full py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                    Filter
                </button>
                <a href="{{ route('superadmin.users.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-xl transition">
                    Reset
                </a>
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Pengguna" :description="'Menampilkan total ' . $users->total() . ' akun pengguna'">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50/50 border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-3">Nama Pengguna</th>
                        <th class="py-3 px-3">Role</th>
                        <th class="py-3 px-3">Divisi</th>
                        <th class="py-3 px-3">Akses Portal</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-3">
                                <div class="font-semibold text-slate-800">{{ $u->employee?->full_name ?? $u->name }}</div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $u->email }}
                                    @if ($u->employee?->employee_code)
                                        &bull; <span class="font-mono">{{ $u->employee->employee_code }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($u->getRoleNames() as $userRole)
                                        @php
                                            $badgeVariant = match($userRole) {
                                                'superadmin' => 'purple',
                                                'hr' => 'info',
                                                'leader', 'admin' => 'primary',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <x-badge :variant="$badgeVariant">
                                            {{ ucfirst($userRole) }}
                                        </x-badge>
                                    @empty
                                        <x-badge variant="neutral">Belum ada role</x-badge>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="font-medium text-slate-700">{{ $u->employee?->division?->name ?? '-' }}</span>
                                <span class="text-[10px] text-slate-400 block">
                                    {{ $u->employee?->position?->name ?? '-' }}
                                    @if($u->employee?->division)
                                        ({{ $u->employee->division->code }})
                                    @endif
                                </span>
                            </td>
                            <td class="py-3.5 px-3">
                                @if ($u->canAccessWebDashboard())
                                    <span class="inline-flex items-center gap-1 text-[11px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md font-medium">
                                        Web & Mobile
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md font-medium">
                                        Khusus Mobile
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-right space-x-2">
                                <a href="{{ route('superadmin.users.edit', $u) }}" class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                                    Edit
                                </a>

                                @if ($u->id !== auth()->id())
                                    <form id="delete-user-{{ $u->id }}" action="{{ route('superadmin.users.destroy', $u) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="confirmDelete('delete-user-{{ $u->id }}', 'Apakah Anda yakin ingin menghapus akun {{ $u->name }}?')" class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">
                                Tidak ada akun yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="mt-4 pt-4 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
