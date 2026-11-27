<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Edit Pengguna: ') }} {{ $user->name }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Perbarui akun login, multi-role, profil karyawan, jabatan, hierarki, dan lokasi kerja</p>
        </div>

        <a href="{{ route('superadmin.users.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
            &larr; Kembali ke Daftar Pengguna
        </a>
    </x-slot>

    @php
        $emp = $user->employee;
        $assignedRoles = old('roles', $user->getRoleNames()->all());
        $assignedLocationIds = old('work_location_ids', $emp ? $emp->workLocations->pluck('id')->all() : []);
    @endphp

    <div class="max-w-3xl" x-data="{ flexible: {{ old('is_flexible_location', $emp?->is_flexible_location) ? 'true' : 'false' }} }">
        <x-card title="Edit Data Pengguna & Karyawan" description="Pisahkan pengelolaan akun login dan struktur kepegawaian secara rapi">
            <form method="POST" action="{{ route('superadmin.users.update', $user) }}" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Bagian 1: Akun Login --}}
                <div class="space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-600 border-b border-slate-100 pb-1.5">1. Akun Login & Multi-Role</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                            @error('name') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email *</label>
                            <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                            @error('email') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Ganti Password (Opsional)</label>
                            <input type="password" name="password" id="password" placeholder="Kosongkan jika tetap" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                            @error('password') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">Hak Akses / Multi-Role (Pilih minimal 1) *</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach ($roles as $r)
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/50 hover:border-indigo-300 cursor-pointer transition">
                                    <input type="checkbox" name="roles[]" value="{{ $r->name }}"
                                        {{ in_array($r->name, $assignedRoles) ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                    <span class="text-xs font-semibold text-slate-700 capitalize">{{ $r->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('roles') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Bagian 2: Data Karyawan --}}
                <div class="space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-600 border-b border-slate-100 pb-1.5">2. Data Karyawan & Hierarki</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="employee_code" class="block text-xs font-semibold text-slate-700 mb-1">NIK / Kode Karyawan</label>
                            <input type="text" name="employee_code" id="employee_code" value="{{ old('employee_code', $emp?->employee_code) }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 uppercase" />
                        </div>
                        <div>
                            <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon</label>
                            <input type="text" name="phone" id="phone" value="{{ old('phone', $emp?->phone) }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="division_id" class="block text-xs font-semibold text-slate-700 mb-1">Divisi Penugasan</label>
                            <select name="division_id" id="division_id" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Tidak ada divisi</option>
                                @foreach ($divisions as $div)
                                    <option value="{{ $div->id }}" {{ old('division_id', $emp?->division_id) == $div->id ? 'selected' : '' }}>
                                        {{ $div->name }} ({{ $div->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="position_id" class="block text-xs font-semibold text-slate-700 mb-1">Jabatan / Posisi</label>
                            <select name="position_id" id="position_id" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih Jabatan...</option>
                                @foreach ($positions as $pos)
                                    <option value="{{ $pos->id }}" {{ old('position_id', $emp?->position_id) == $pos->id ? 'selected' : '' }}>
                                        {{ $pos->name }} (Level {{ $pos->level }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="supervisor_id_1" class="block text-xs font-semibold text-slate-700 mb-1">Atasan Langsung (Supervisor 1)</label>
                            <select name="supervisor_id_1" id="supervisor_id_1" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Tidak ada / Puncak</option>
                                @foreach ($supervisors as $sup)
                                    <option value="{{ $sup->id }}" {{ old('supervisor_id_1', $emp?->supervisor_id_1) == $sup->id ? 'selected' : '' }}>
                                        {{ $sup->full_name }} {{ $sup->position ? "({$sup->position->name})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="supervisor_id_2" class="block text-xs font-semibold text-slate-700 mb-1">Atasan Tidak Langsung (Supervisor 2)</label>
                            <select name="supervisor_id_2" id="supervisor_id_2" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Tidak ada</option>
                                @foreach ($supervisors as $sup)
                                    <option value="{{ $sup->id }}" {{ old('supervisor_id_2', $emp?->supervisor_id_2) == $sup->id ? 'selected' : '' }}>
                                        {{ $sup->full_name }} {{ $sup->position ? "({$sup->position->name})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Bagian 3: Lokasi Absensi --}}
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800">Aturan Lokasi Absensi</h4>
                            <p class="text-[11px] text-slate-500">Tentukan apakah karyawan wajib absen di lokasi kantor tertentu atau bebas di mana saja (freelance/lapangan).</p>
                        </div>
                        <label class="inline-flex items-center gap-2 shrink-0 cursor-pointer">
                            <input type="checkbox" name="is_flexible_location" value="1" x-model="flexible" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            <span class="text-xs font-semibold text-indigo-700">Bebas Lokasi (Freelance)</span>
                        </label>
                    </div>

                    <div x-show="!flexible" x-transition>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">Pilih Lokasi Kerja yang Diizinkan (Bisa lebih dari 1):</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @forelse ($workLocations as $loc)
                                <label class="flex items-center gap-2.5 p-2.5 rounded-lg border border-slate-200 bg-white hover:border-indigo-300 cursor-pointer transition">
                                    <input type="checkbox" name="work_location_ids[]" value="{{ $loc->id }}"
                                        {{ in_array($loc->id, $assignedLocationIds) ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-800 truncate">{{ $loc->name }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $loc->code }} &bull; Radius {{ $loc->radius_meters }}m</div>
                                    </div>
                                </label>
                            @empty
                                <p class="text-xs text-slate-400 col-span-2">Belum ada lokasi kerja aktif.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('superadmin.users.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium rounded-xl transition">Batal</a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">Simpan Perubahan</button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
