<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Master Lokasi Tempat Kerja') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Atur titik koordinat kantor/site dan radius geofencing absensi karyawan</p>
        </div>

        <a href="{{ route('superadmin.work-locations.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Tambah Lokasi Kerja
        </a>
    </x-slot>

    <x-card title="Daftar Lokasi Kantor & Site" description="Karyawan non-fleksibel wajib absen di dalam radius lokasi yang ditugaskan">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Kode & Nama</th>
                        <th class="py-3 px-4">Koordinat</th>
                        <th class="py-3 px-4">Radius</th>
                        <th class="py-3 px-4">Karyawan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($locations as $loc)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <x-badge variant="primary">{{ $loc->code }}</x-badge>
                                    <div>
                                        <div class="font-semibold text-slate-800">{{ $loc->name }}</div>
                                        <div class="text-[10px] text-slate-400 truncate max-w-xs">{{ $loc->address ?? '-' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px]">
                                {{ $loc->latitude }}, {{ $loc->longitude }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-slate-700">{{ $loc->radius_meters }} m</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <x-badge variant="info">{{ $loc->employees_count }} orang</x-badge>
                            </td>
                            <td class="py-3.5 px-4">
                                @if ($loc->is_active)
                                    <x-badge variant="success">Aktif</x-badge>
                                @else
                                    <x-badge variant="neutral">Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('superadmin.work-locations.edit', $loc) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 rounded-lg font-medium transition">
                                        Edit
                                    </a>
                                    <form id="delete-loc-{{ $loc->id }}" action="{{ route('superadmin.work-locations.destroy', $loc) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="confirmDelete('delete-loc-{{ $loc->id }}', 'Lokasi {{ $loc->name }} akan dihapus dan dilepas dari penugasan karyawan.')" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg font-medium transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                Belum ada lokasi tempat kerja terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($locations->hasPages())
            <div class="mt-4">
                {{ $locations->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
