<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Master Jabatan & Level Organisasi') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Atur daftar jabatan, level hierarki, dan penandaan fungsi HR</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div>
            <x-card title="Tambah Jabatan Baru" description="Definisikan posisi organisasi karyawan">
                <form method="POST" action="{{ route('superadmin.positions.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="code" class="block text-xs font-semibold text-slate-700 mb-1">Kode Jabatan *</label>
                        <input type="text" name="code" id="code" value="{{ old('code') }}" placeholder="Contoh: SPV" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 uppercase" />
                    </div>

                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Jabatan *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Contoh: Supervisor" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>

                    <div>
                        <label for="level" class="block text-xs font-semibold text-slate-700 mb-1">Level Hierarki (1 = Staff, semakin tinggi = atasan) *</label>
                        <input type="number" min="1" max="10" name="level" id="level" value="{{ old('level', 1) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-700 pt-1">
                        <input type="checkbox" name="is_hr" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                        Jabatan ini termasuk fungsi HR (berhak verifikasi akhir cuti/izin)
                    </label>

                    <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                        Simpan Jabatan
                    </button>
                </form>
            </x-card>
        </div>

        <div class="lg:col-span-2">
            <x-card title="Daftar Jabatan" description="Urutan berdasarkan level tertinggi di organisasi">
                <div class="space-y-3">
                    @forelse ($positions as $pos)
                        <div x-data="{ editing: false }" class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/40">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge variant="primary">{{ $pos->code }}</x-badge>
                                        <h4 class="font-semibold text-sm text-slate-800">{{ $pos->name }}</h4>
                                        <x-badge variant="info">Level {{ $pos->level }}</x-badge>
                                        @if ($pos->is_hr)
                                            <x-badge variant="purple">Fungsi HR</x-badge>
                                        @endif
                                        @if (! $pos->is_active)
                                            <x-badge variant="neutral">Nonaktif</x-badge>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1">
                                        Karyawan pada posisi ini: <strong class="text-slate-700">{{ $pos->employees_count }}</strong> orang
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="editing = !editing" class="px-3 py-1.5 bg-white border border-slate-200 hover:border-indigo-300 text-slate-700 text-xs font-medium rounded-lg transition">
                                        <span x-text="editing ? 'Tutup' : 'Edit'"></span>
                                    </button>
                                    @if ($pos->employees_count === 0)
                                        <form id="del-pos-{{ $pos->id }}" action="{{ route('superadmin.positions.destroy', $pos) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" onclick="confirmDelete('del-pos-{{ $pos->id }}', 'Hapus jabatan {{ $pos->name }}?')" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-medium rounded-lg transition">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <form x-show="editing" x-transition method="POST" action="{{ route('superadmin.positions.update', $pos) }}" class="mt-4 pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Jabatan</label>
                                    <input type="text" name="name" value="{{ $pos->name }}" required class="w-full text-xs rounded-xl border-slate-300" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Level</label>
                                    <input type="number" min="1" max="10" name="level" value="{{ $pos->level }}" required class="w-full text-xs rounded-xl border-slate-300" />
                                </div>
                                <div class="sm:col-span-2 flex flex-wrap items-center gap-4 pt-1">
                                    <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                        <input type="checkbox" name="is_hr" value="1" {{ $pos->is_hr ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600" />
                                        Fungsi HR
                                    </label>
                                    <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                        <input type="checkbox" name="is_active" value="1" {{ $pos->is_active ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600" />
                                        Aktif
                                    </label>
                                    <button type="submit" class="ml-auto px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">Belum ada data jabatan.</div>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
