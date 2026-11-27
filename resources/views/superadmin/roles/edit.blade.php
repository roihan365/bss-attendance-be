<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Atur Hak Akses Role: ') }} <span class="capitalize text-indigo-600">{{ $role->name }}</span>
            </h2>
            <p class="text-xs text-slate-500 mt-1">Ubah nama role dan checklist izin yang diberikan secara dinamis</p>
        </div>

        <a href="{{ route('superadmin.roles.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
            &larr; Kembali ke Daftar Role
        </a>
    </x-slot>

    <div class="max-w-4xl">
        <x-card title="Edit Role & Permissions" description="Konfigurasi hak akses yang dimiliki oleh pengguna dengan role ini">
            <form method="POST" action="{{ route('superadmin.roles.update', $role) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="max-w-md">
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Role *</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $role->name) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 lowercase" {{ $role->name === 'superadmin' ? 'readonly' : '' }} />
                    @if ($role->name === 'superadmin')
                        <p class="text-[11px] text-amber-600 mt-1">Role superadmin adalah role inti sistem dan tidak dapat diubah namanya.</p>
                    @endif
                    @error('name')
                        <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <label class="block text-xs font-bold text-slate-800 uppercase tracking-wider">
                            Pilih Hak Akses (Permissions)
                        </label>
                        <div class="space-x-2">
                            <button type="button" onclick="selectAll(true)" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">
                                Pilih Semua
                            </button>
                            <span class="text-slate-300">&bull;</span>
                            <button type="button" onclick="selectAll(false)" class="text-[11px] font-semibold text-slate-500 hover:text-slate-700">
                                Batalkan Semua
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($permissions as $permission)
                            @php
                                $isChecked = in_array($permission->name, old('permissions', $rolePermissions));
                            @endphp
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200/80 hover:bg-slate-50 cursor-pointer transition">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="perm-checkbox rounded text-indigo-600 focus:ring-indigo-500 mt-0.5" {{ $isChecked ? 'checked' : '' }} />
                                <div>
                                    <span class="font-mono text-xs font-semibold text-slate-800">{{ $permission->name }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('permissions')
                        <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('superadmin.roles.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium rounded-xl transition">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-card>
    </div>

    @push('scripts')
        <script>
            function selectAll(state) {
                document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = state);
            }
        </script>
    @endpush
</x-app-layout>
