<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Master Data Divisi') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Daftar unit kerja dan divisi perusahaan</p>
        </div>

        <a href="{{ route('superadmin.divisions.create') }}" class="inline-flex items-center gap-1.5 py-2 px-3.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Divisi Baru
        </a>
    </x-slot>

    <x-card title="Daftar Divisi" description="Seluruh divisi yang terdaftar pada sistem absensi">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50/50 border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-3">Kode</th>
                        <th class="py-3 px-3">Nama Divisi</th>
                        <th class="py-3 px-3">Deskripsi</th>
                        <th class="py-3 px-3 text-center">Jumlah Karyawan</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($divisions as $division)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-3">
                                <x-badge variant="primary">{{ $division->code }}</x-badge>
                            </td>
                            <td class="py-3.5 px-3 font-semibold text-slate-800">
                                {{ $division->name }}
                            </td>
                            <td class="py-3.5 px-3 text-slate-500 max-w-sm truncate">
                                {{ $division->description ?? '-' }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="font-bold text-slate-700">{{ $division->employees_count }}</span> orang
                            </td>
                            <td class="py-3.5 px-3 text-right space-x-2">
                                <a href="{{ route('superadmin.divisions.edit', $division) }}" class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                                    Edit
                                </a>

                                <form id="delete-div-{{ $division->id }}" action="{{ route('superadmin.divisions.destroy', $division) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="confirmDelete('delete-div-{{ $division->id }}', 'Apakah Anda yakin ingin menghapus divisi {{ $division->name }}?')" class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">
                                Belum ada data divisi. Silakan tambah divisi baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($divisions->hasPages())
            <div class="mt-4 pt-4 border-t border-slate-100">
                {{ $divisions->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
