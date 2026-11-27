<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Hierarki Organisasi & Alur Approval') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Visualisasi struktur atasan-bawahan yang menentukan alur persetujuan izin dan cuti</p>
        </div>

        <form method="GET" action="{{ route('superadmin.hierarchy.index') }}" class="flex items-center gap-2">
            <select name="division_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 py-1.5 pl-3 pr-8 bg-white">
                <option value="">Semua Divisi</option>
                @foreach ($divisions as $div)
                    <option value="{{ $div->id }}" {{ $selectedDivisionId == $div->id ? 'selected' : '' }}>
                        {{ $div->name }} ({{ $div->code }})
                    </option>
                @endforeach
            </select>
        </form>
    </x-slot>

    <div x-data="{ search: '' }" class="space-y-6">
        {{-- Controls Bar --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative flex-1 max-w-md">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Cari nama, jabatan, role, atau divisi..."
                    class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border-slate-200 focus:border-indigo-400 focus:ring-indigo-400 bg-slate-50"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs text-slate-500 mr-2">
                    Total: <strong class="text-slate-800">{{ $totalEmployees }}</strong> karyawan
                </span>
                <button type="button" @click="$dispatch('expand-all')" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 text-xs font-semibold transition">
                    Bentangkan Semua
                </button>
                <button type="button" @click="$dispatch('collapse-all')" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Ciutkan Semua
                </button>
            </div>
        </div>

        {{-- Tree Container --}}
        <x-card title="Pohon Hierarki Organisasi" description="Klik tombol panah di sebelah nama untuk membuka/menutup bawahan, atau klik 'Atur' untuk mengubah atasan langsung">
            <div class="space-y-4">
                @forelse ($tree as $rootNode)
                    @include('superadmin.hierarchy._node', ['node' => $rootNode, 'level' => 0])
                @empty
                    <div class="py-12 text-center text-xs text-slate-400">
                        Belum ada data pengguna untuk ditampilkan dalam pohon hierarki.
                    </div>
                @endforelse
            </div>
        </x-card>
    </div>
</x-app-layout>
