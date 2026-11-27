<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Daftar Master Permission') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Daftar seluruh izin teknis yang tersedia di sistem</p>
        </div>

        <a href="{{ route('superadmin.roles.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
            &larr; Kembali ke Manajemen Role
        </a>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Form Tambah Permission Baru -->
        <div>
            <x-card title="Tambah Permission Baru" description="Buat nama izin baru untuk di-assign ke role">
                <form method="POST" action="{{ route('superadmin.permissions.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Permission *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="contoh: export-payroll" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono lowercase" />
                        <p class="text-[10px] text-slate-400 mt-1">Gunakan huruf kecil dan tanda minus (-)</p>
                        @error('name')
                            <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                            Tambah Permission
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        <!-- Tabel Daftar Permissions -->
        <div class="lg:col-span-2">
            <x-card title="Seluruh Permission" :description="'Total ' . $permissions->total() . ' permission terdaftar'">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50/50 border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-3">Nama Permission</th>
                                <th class="py-3 px-3">Guard</th>
                                <th class="py-3 px-3 text-center">Digunakan di Role</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($permissions as $permission)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3 px-3 font-mono font-medium text-slate-800">
                                        {{ $permission->name }}
                                    </td>
                                    <td class="py-3 px-3">
                                        <x-badge variant="neutral">{{ $permission->guard_name }}</x-badge>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="font-bold text-slate-700">{{ $permission->roles_count }}</span> role
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <form id="delete-perm-{{ $permission->id }}" action="{{ route('superadmin.permissions.destroy', $permission) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" onclick="confirmDelete('delete-perm-{{ $permission->id }}', 'Hapus permission {{ $permission->name }}?')" class="text-xs text-rose-500 hover:text-rose-700 font-medium">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-400">
                                        Belum ada permission.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($permissions->hasPages())
                    <div class="mt-4 pt-4 border-t border-slate-100">
                        {{ $permissions->links() }}
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-app-layout>
