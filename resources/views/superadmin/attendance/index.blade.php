<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Data Seluruh Absensi Karyawan') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Laporan dan riwayat absensi seluruh divisi PT Barito Samudra Sejahtera</p>
        </div>
    </x-slot>

    <!-- Filter Card -->
    <x-card class="mb-6">
        <form method="GET" action="{{ route('superadmin.attendance.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <div>
                <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Karyawan</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Nama / Email..." class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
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
                <label for="type" class="block text-xs font-medium text-slate-600 mb-1">Tipe Absen</label>
                <select name="type" id="type" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua Tipe</option>
                    <option value="checkin" {{ request('type') == 'checkin' ? 'selected' : '' }}>Check In (Masuk)</option>
                    <option value="checkout" {{ request('type') == 'checkout' ? 'selected' : '' }}>Check Out (Pulang)</option>
                </select>
            </div>

            <div>
                <label for="date" class="block text-xs font-medium text-slate-600 mb-1">Tanggal</label>
                <input type="date" name="date" id="date" value="{{ request('date') }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="w-full py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                    Terapkan Filter
                </button>
                <a href="{{ route('superadmin.attendance.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-xl transition" title="Reset Filter">
                    Reset
                </a>
            </div>
        </form>
    </x-card>

    <!-- Table Card -->
    <x-card title="Daftar Log Absensi" :description="'Menampilkan total ' . $attendances->total() . ' catatan absensi'">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50/50 border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-3">Karyawan</th>
                        <th class="py-3 px-3">Divisi</th>
                        <th class="py-3 px-3">Tipe</th>
                        <th class="py-3 px-3">Tanggal & Jam</th>
                        <th class="py-3 px-3">Lokasi Absensi</th>
                        <th class="py-3 px-3">Koordinat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attendances as $attendance)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-3">
                                <div class="font-semibold text-slate-800">{{ $attendance->user?->name ?? 'User dihapus' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $attendance->user?->email }}</div>
                            </td>
                            <td class="py-3.5 px-3">
                                <x-badge variant="neutral">
                                    {{ $attendance->user?->employee?->division?->name ?? 'Belum ada divisi' }}
                                </x-badge>
                            </td>
                            <td class="py-3.5 px-3">
                                @if ($attendance->type === 'checkin')
                                    <x-badge variant="success">Check In</x-badge>
                                @else
                                    <x-badge variant="warning">Check Out</x-badge>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="font-medium text-slate-700">{{ $attendance->attended_at?->format('d M Y') }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ $attendance->attended_at?->format('H:i:s') }} WIB</div>
                            </td>
                            <td class="py-3.5 px-3 max-w-xs truncate" title="{{ $attendance->location_name }}">
                                {{ $attendance->location_name }}
                            </td>
                            <td class="py-3.5 px-3 font-mono text-[10px] text-slate-400">
                                {{ $attendance->latitude }}, {{ $attendance->longitude }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                Tidak ada data absensi yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attendances->hasPages())
            <div class="mt-4 pt-4 border-t border-slate-100">
                {{ $attendances->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
