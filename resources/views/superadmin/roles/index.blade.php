<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Manajemen Role & Hak Akses Dinamis') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Konfigurasi peran dan permission sistem absensi secara dinamis</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('superadmin.permissions.index') }}" class="py-2 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                Daftar Permission Master
            </a>

            <a href="{{ route('superadmin.roles.create') }}" class="inline-flex items-center gap-1.5 py-2 px-3.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Buat Role Baru
            </a>
        </div>
    </x-slot>

    <x-card title="Daftar Role Sistem" description="Role yang mengatur batasan akses pengguna pada sistem web dan mobile">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50/50 border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-3">Nama Role</th>
                        <th class="py-3 px-3">Jumlah Pengguna</th>
                        <th class="py-3 px-3">Hak Akses (Permissions)</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-3 font-semibold text-slate-900">
                                <div class="flex items-center gap-2">
                                    <span class="capitalize text-sm font-bold">{{ $role->name }}</span>
                                    @if ($role->name === 'superadmin')
                                        <x-badge variant="purple">Akses Penuh</x-badge>
                                    @elseif ($role->name === 'admin')
                                        <x-badge variant="primary">Akses Divisi</x-badge>
                                    @elseif ($role->name === 'karyawan')
                                        <x-badge variant="amber">Khusus Mobile</x-badge>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-3">
                                <span class="font-bold text-slate-700">{{ $role->users_count }}</span> pengguna
                            </td>
                            <td class="py-4 px-3 max-w-md">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($role->permissions->take(6) as $perm)
                                        <span class="inline-block px-2 py-0.5 text-[10px] bg-slate-100 text-slate-600 rounded-md font-mono">
                                            {{ $perm->name }}
                                        </span>
                                    @empty
                                        <span class="text-slate-400 italic text-[11px]">Tidak ada permission</span>
                                    @endforelse

                                    @if ($role->permissions->count() > 6)
                                        <span class="inline-block px-1.5 py-0.5 text-[10px] bg-indigo-50 text-indigo-700 rounded-md font-bold">
                                            +{{ $role->permissions->count() - 6 }} lainnya
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-3 text-right space-x-2">
                                <a href="{{ route('superadmin.roles.edit', $role) }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-xl transition">
                                    Atur Permission
                                </a>

                                @if (!in_array($role->name, ['superadmin', 'admin', 'karyawan']))
                                    <form id="delete-role-{{ $role->id }}" action="{{ route('superadmin.roles.destroy', $role) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="confirmDelete('delete-role-{{ $role->id }}', 'Apakah Anda yakin ingin menghapus role {{ $role->name }}?')" class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-400">
                                Belum ada role di sistem.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles->hasPages())
            <div class="mt-4 pt-4 border-t border-slate-100">
                {{ $roles->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
