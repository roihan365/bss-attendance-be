<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Dashboard') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                Selamat datang, <strong class="text-slate-700">{{ Auth::user()->name }}</strong> &mdash;
                Pemantauan data absensi lintas divisi PT Barito Samudra Sejahtera
            </p>
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
            <select name="division_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 py-1.5 pl-3 pr-8 bg-white shadow-sm">
                <option value="">Semua Divisi</option>
                @foreach ($divisions as $div)
                    <option value="{{ $div->id }}" {{ $selectedDivisionId == $div->id ? 'selected' : '' }}>
                        {{ $div->name }} ({{ $div->code }})
                    </option>
                @endforeach
            </select>
        </form>
    </x-slot>

    {{-- Live Clock & Date Banner --}}
    <div
        x-data="liveClock()"
        x-init="start()"
        class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-gradient-to-r from-indigo-600 to-violet-600 rounded-2xl px-5 py-4 text-white shadow-lg shadow-indigo-500/20"
    >
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/15 backdrop-blur flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <div class="text-xs text-indigo-100 font-medium">Waktu Server</div>
                <div class="text-xl font-bold tracking-tight font-mono" x-text="time">--:--:--</div>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <div class="text-right">
                <div class="text-xs text-indigo-100 font-medium" x-text="dayName">---</div>
                <div class="text-sm font-semibold" x-text="date">---</div>
            </div>
            <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white/15 backdrop-blur text-xs font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Sistem Aktif
            </div>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <x-stat-card title="Total Karyawan" :value="$totalKaryawan" subtitle="Terdaftar di sistem" color="indigo">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card title="Hadir Hari Ini" :value="$totalCheckin" :subtitle="'Tingkat kehadiran: ' . $persenHadir . '%'" color="emerald">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card title="Sudah Pulang" :value="$totalCheckout" subtitle="Telah checkout hari ini" color="amber">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card title="Belum Hadir" :value="$belumHadir" subtitle="Belum absen hari ini" color="rose">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot>
        </x-stat-card>
    </div>

    {{-- Attendance Progress Ring --}}
    <div class="mb-8">
        <x-card title="Tingkat Kehadiran Hari Ini" description="Perbandingan rasio kehadiran karyawan secara real-time">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- SVG Donut Chart --}}
                <div class="flex items-center justify-center">
                    <div x-data="donutChart({{ $persenHadir }})" x-init="animate()" class="relative w-40 h-40">
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                            <circle cx="60" cy="60" r="50" fill="none" stroke-width="10" class="stroke-slate-100" />
                            <circle cx="60" cy="60" r="50" fill="none" stroke-width="10"
                                class="stroke-indigo-500 transition-all duration-1000 ease-out"
                                stroke-linecap="round"
                                :stroke-dasharray="circumference"
                                :stroke-dashoffset="offset"
                            />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-3xl font-bold text-slate-900" x-text="displayPct + '%'">0%</span>
                            <span class="text-xs text-slate-500">Kehadiran</span>
                        </div>
                    </div>
                </div>

                {{-- Detail Bars --}}
                <div class="md:col-span-2 flex flex-col justify-center gap-4">
                    <x-progress-bar :value="$totalCheckin" :max="$totalKaryawan" color="emerald" :label="'Check In (' . $totalCheckin . '/' . $totalKaryawan . ')'" :showPercent="true" :animated="true" />
                    <x-progress-bar :value="$totalCheckout" :max="$totalKaryawan" color="amber" :label="'Check Out (' . $totalCheckout . '/' . $totalKaryawan . ')'" :showPercent="true" :animated="true" />
                    <x-progress-bar :value="$belumHadir" :max="$totalKaryawan" color="rose" :label="'Belum Hadir (' . $belumHadir . '/' . $totalKaryawan . ')'" :showPercent="true" :animated="true" />

                    <div class="mt-2 flex flex-wrap gap-4 text-xs text-slate-500">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            Sudah Check In
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            Sudah Check Out
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                            Belum Hadir
                        </div>
                    </div>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Main Grid: Table + Side Panels --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Recent Attendance Table --}}
        <div class="xl:col-span-2">
            <x-card title="Aktivitas Absensi Terbaru" description="10 aktivitas check in & check out terakhir hari ini">
                <x-slot name="action">
                    <a href="{{ route('superadmin.attendance.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition">
                        Lihat Semua
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                </x-slot>

                <div x-data="{ search: '' }" class="space-y-4">
                    {{-- Instant Search --}}
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            x-model="search"
                            placeholder="Cari karyawan, divisi, atau lokasi..."
                            class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border-slate-200 focus:border-indigo-400 focus:ring-indigo-400 bg-slate-50 placeholder-slate-400"
                        />
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-100">
                        <table class="w-full text-left text-xs">
                            <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Karyawan</th>
                                    <th class="py-3 px-4 font-semibold">Divisi</th>
                                    <th class="py-3 px-4 font-semibold">Tipe</th>
                                    <th class="py-3 px-4 font-semibold">Waktu</th>
                                    <th class="py-3 px-4 font-semibold">Lokasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50 text-slate-600">
                                @forelse ($recentAttendances as $item)
                                    <tr
                                        x-show="search === '' || '{{ strtolower(($item->user?->name ?? '') . ' ' . ($item->user?->employee?->division?->code ?? '') . ' ' . ($item->location_name ?? '')) }}'.includes(search.toLowerCase())"
                                        x-transition:enter="transition ease-out duration-200"
                                        x-transition:enter-start="opacity-0"
                                        x-transition:enter-end="opacity-100"
                                        class="hover:bg-indigo-50/40 transition-colors"
                                    >
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-500 text-white font-bold flex items-center justify-center text-[10px] shrink-0">
                                                    {{ strtoupper(substr($item->user?->name ?? 'U', 0, 2)) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="font-semibold text-slate-800 truncate">{{ $item->user?->name ?? 'User dihapus' }}</div>
                                                    <div class="text-[10px] text-slate-400 truncate">{{ $item->user?->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <x-badge variant="neutral">
                                                {{ $item->user?->employee?->division?->code ?? '-' }}
                                            </x-badge>
                                        </td>
                                        <td class="py-3 px-4">
                                            @if ($item->type === 'checkin')
                                                <x-badge variant="success">
                                                    <svg class="w-3 h-3 -ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                                    Masuk
                                                </x-badge>
                                            @else
                                                <x-badge variant="warning">
                                                    <svg class="w-3 h-3 -ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7" /></svg>
                                                    Pulang
                                                </x-badge>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="font-mono text-[11px] font-medium text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md">
                                                {{ $item->attended_at?->format('H:i:s') }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 max-w-[180px]">
                                            <span class="truncate block text-slate-500" title="{{ $item->location_name }}">{{ $item->location_name }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-12 text-center">
                                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                                <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                                </svg>
                                                <span class="text-sm font-medium">Belum ada data absensi hari ini</span>
                                                <span class="text-xs">Data akan muncul secara otomatis saat karyawan mulai absen</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Right Side Panel --}}
        <div class="space-y-6">
            {{-- Division Summary Widget --}}
            <x-card title="Ringkasan Per Divisi" description="Statistik kehadiran tiap divisi" :collapsible="true">
                <div class="space-y-3">
                    @foreach ($divisionStats as $stat)
                        <div x-data="{ expanded: false }" class="rounded-xl border border-slate-100 overflow-hidden transition-all hover:border-indigo-200">
                            <button @click="expanded = !expanded" type="button" class="w-full flex items-center justify-between p-3 hover:bg-slate-50/80 transition text-left">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 font-bold flex items-center justify-center text-[10px]">
                                        {{ $stat['code'] }}
                                    </div>
                                    <div>
                                        <div class="text-xs font-semibold text-slate-800">{{ $stat['name'] }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $stat['total'] }} karyawan</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold {{ $stat['percent'] >= 80 ? 'text-emerald-600' : ($stat['percent'] >= 50 ? 'text-amber-600' : 'text-rose-600') }}">
                                        {{ $stat['percent'] }}%
                                    </span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </button>
                            <div x-show="expanded" x-transition.duration.200ms class="px-3 pb-3 space-y-2">
                                <x-progress-bar :value="$stat['hadir']" :max="$stat['total']" color="emerald" size="sm" :label="'Hadir: ' . $stat['hadir']" />
                                <x-progress-bar :value="$stat['belum']" :max="$stat['total']" color="rose" size="sm" :label="'Belum: ' . $stat['belum']" />
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            {{-- Quick Actions Panel --}}
            <x-card title="Pintasan Cepat" description="Akses modul manajemen">
                <div class="space-y-2">
                    <a href="{{ route('superadmin.roles.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-indigo-50 hover:border-indigo-200 transition group">
                        <div class="w-9 h-9 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-semibold text-slate-800 group-hover:text-indigo-700 transition">Role & Permission</div>
                            <div class="text-[10px] text-slate-400">Atur hak akses dinamis</div>
                        </div>
                        <svg class="w-4 h-4 text-slate-300 group-hover:text-indigo-500 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>

                    <a href="{{ route('superadmin.users.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-emerald-50 hover:border-emerald-200 transition group">
                        <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-semibold text-slate-800 group-hover:text-emerald-700 transition">Kelola Karyawan</div>
                            <div class="text-[10px] text-slate-400">Tambah akun & penugasan divisi</div>
                        </div>
                        <svg class="w-4 h-4 text-slate-300 group-hover:text-emerald-500 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>

                    <a href="{{ route('superadmin.divisions.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-sky-50 hover:border-sky-200 transition group">
                        <div class="w-9 h-9 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-semibold text-slate-800 group-hover:text-sky-700 transition">Master Divisi</div>
                            <div class="text-[10px] text-slate-400">{{ $totalDivisi }} divisi terdaftar</div>
                        </div>
                        <svg class="w-4 h-4 text-slate-300 group-hover:text-sky-500 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>

                    <a href="{{ route('superadmin.attendance.index') }}" class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/60 hover:bg-violet-50 hover:border-violet-200 transition group">
                        <div class="w-9 h-9 rounded-lg bg-violet-100 text-violet-600 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-semibold text-slate-800 group-hover:text-violet-700 transition">Log Absensi Global</div>
                            <div class="text-[10px] text-slate-400">Lihat seluruh riwayat absensi</div>
                        </div>
                        <svg class="w-4 h-4 text-slate-300 group-hover:text-violet-500 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                </div>
            </x-card>

            {{-- System Info Note --}}
            <div class="rounded-2xl bg-gradient-to-br from-slate-800 to-slate-900 p-5 text-white border border-slate-700/50 shadow-lg">
                <div class="flex items-center gap-2.5 mb-3">
                    <div class="w-8 h-8 rounded-lg bg-indigo-500/20 text-indigo-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <h4 class="text-xs font-bold">Info Sistem</h4>
                </div>
                <div class="text-xs text-slate-300 space-y-1.5 leading-relaxed">
                    <p>Karyawan hanya dapat melakukan absensi melalui <strong class="text-white">Aplikasi Mobile BSS</strong>. Akses web dashboard otomatis diblokir untuk role karyawan.</p>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function liveClock() {
                return {
                    time: '--:--:--',
                    date: '---',
                    dayName: '---',
                    start() {
                        this.update();
                        setInterval(() => this.update(), 1000);
                    },
                    update() {
                        const now = new Date();
                        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                        this.time = now.toLocaleTimeString('id-ID', { hour12: false });
                        this.dayName = days[now.getDay()];
                        this.date = now.getDate() + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();
                    }
                }
            }

            function donutChart(percent) {
                return {
                    circumference: 2 * Math.PI * 50,
                    offset: 2 * Math.PI * 50,
                    displayPct: 0,
                    animate() {
                        const target = this.circumference - (this.circumference * percent / 100);
                        let current = this.circumference;
                        let pctCurrent = 0;
                        const steps = 40;
                        const decrement = (current - target) / steps;
                        const pctIncrement = percent / steps;
                        const interval = setInterval(() => {
                            current -= decrement;
                            pctCurrent += pctIncrement;
                            if (current <= target) {
                                this.offset = target;
                                this.displayPct = percent;
                                clearInterval(interval);
                            } else {
                                this.offset = current;
                                this.displayPct = Math.round(pctCurrent);
                            }
                        }, 20);
                    }
                }
            }
        </script>
    @endpush
</x-app-layout>
