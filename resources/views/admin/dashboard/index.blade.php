<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Dashboard Divisi') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                Monitoring absensi karyawan &mdash;
                <strong class="text-indigo-600">{{ $division?->name ?? 'Divisi Belum Diatur' }}</strong>
            </p>
        </div>

        <x-badge variant="primary">
            {{ $division?->code ?? '-' }} &bull; {{ $totalKaryawan }} karyawan
        </x-badge>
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
                Online
            </div>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <x-stat-card title="Karyawan Divisi" :value="$totalKaryawan" subtitle="Karyawan di divisi Anda" color="indigo">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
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

    {{-- Attendance Progress --}}
    <div class="mb-8">
        <x-card title="Tingkat Kehadiran Hari Ini" :description="'Divisi ' . ($division?->name ?? '-')">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- SVG Donut --}}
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

                {{-- Detail Progress --}}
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

    {{-- Main Grid: Table + Employee Checklist --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Recent Attendance Table --}}
        <div class="xl:col-span-2">
            <x-card title="Aktivitas Absensi Hari Ini" description="Data kehadiran real-time karyawan divisi Anda">
                <x-slot name="action">
                    <a href="{{ route('admin.attendance.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition">
                        Lihat Riwayat
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                </x-slot>

                <div x-data="{ search: '' }" class="space-y-4">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            x-model="search"
                            placeholder="Cari karyawan atau lokasi..."
                            class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border-slate-200 focus:border-indigo-400 focus:ring-indigo-400 bg-slate-50 placeholder-slate-400"
                        />
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-100">
                        <table class="w-full text-left text-xs">
                            <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Karyawan</th>
                                    <th class="py-3 px-4 font-semibold">Tipe</th>
                                    <th class="py-3 px-4 font-semibold">Waktu</th>
                                    <th class="py-3 px-4 font-semibold">Lokasi</th>
                                    <th class="py-3 px-4 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50 text-slate-600">
                                @forelse ($recentAttendances as $item)
                                    <tr
                                        x-show="search === '' || '{{ strtolower(($item->user?->name ?? '') . ' ' . ($item->location_name ?? '')) }}'.includes(search.toLowerCase())"
                                        class="hover:bg-indigo-50/40 transition-colors"
                                    >
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-500 text-white font-bold flex items-center justify-center text-[10px] shrink-0">
                                                    {{ strtoupper(substr($item->user?->name ?? 'U', 0, 2)) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="font-semibold text-slate-800 truncate">{{ $item->user?->name ?? 'User' }}</div>
                                                    <div class="text-[10px] text-slate-400 truncate">{{ $item->user?->email }}</div>
                                                </div>
                                            </div>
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
                                        <td class="py-3 px-4">
                                            <x-badge variant="info">Synced</x-badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-12 text-center">
                                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                                <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                                </svg>
                                                <span class="text-sm font-medium">Belum ada absensi hari ini</span>
                                                <span class="text-xs">Divisi {{ $division?->name }}</span>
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

        {{-- Employee Checklist Side Panel --}}
        <div class="space-y-6">
            <div
                x-data="{
                    filter: 'all',
                    employees: {{ Js::from($employeeStatuses) }},
                    get filtered() {
                        if (this.filter === 'hadir') return this.employees.filter(e => e.has_checkin);
                        if (this.filter === 'belum') return this.employees.filter(e => !e.has_checkin);
                        return this.employees;
                    }
                }"
            >
                <x-card title="Status Karyawan" :description="'Divisi ' . ($division?->name ?? '-')">
                    <x-slot name="action">
                        <span class="text-xs font-semibold text-slate-500" x-text="filtered.length + ' orang'"></span>
                    </x-slot>

                    {{-- Filter Tabs --}}
                    <div class="flex gap-1 p-1 bg-slate-100 rounded-xl mb-4">
                        <button @click="filter = 'all'" :class="filter === 'all' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500 hover:text-slate-700'" class="flex-1 text-xs font-semibold py-1.5 rounded-lg transition-all">
                            Semua
                        </button>
                        <button @click="filter = 'hadir'" :class="filter === 'hadir' ? 'bg-white shadow-sm text-emerald-700' : 'text-slate-500 hover:text-slate-700'" class="flex-1 text-xs font-semibold py-1.5 rounded-lg transition-all">
                            Hadir
                        </button>
                        <button @click="filter = 'belum'" :class="filter === 'belum' ? 'bg-white shadow-sm text-rose-700' : 'text-slate-500 hover:text-slate-700'" class="flex-1 text-xs font-semibold py-1.5 rounded-lg transition-all">
                            Belum
                        </button>
                    </div>

                    {{-- Employee List --}}
                    <div class="space-y-2 max-h-[400px] overflow-y-auto pr-1">
                        <template x-for="emp in filtered" :key="emp.email">
                            <div class="flex items-center justify-between p-2.5 rounded-xl border border-slate-100 hover:border-slate-200 transition">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-[10px] font-bold shrink-0"
                                        :class="emp.has_checkin ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'"
                                    >
                                        <template x-if="emp.has_checkin">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                        </template>
                                        <template x-if="!emp.has_checkin">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01" /></svg>
                                        </template>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-800 truncate" x-text="emp.name"></div>
                                        <div class="text-[10px] text-slate-400 truncate" x-text="emp.email"></div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 ml-2">
                                    <template x-if="emp.has_checkin">
                                        <div>
                                            <div class="text-[10px] font-mono text-emerald-600 font-medium" x-text="'In: ' + emp.checkin_time"></div>
                                            <template x-if="emp.has_checkout">
                                                <div class="text-[10px] font-mono text-amber-600 font-medium" x-text="'Out: ' + emp.checkout_time"></div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!emp.has_checkin">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-rose-50 text-rose-600 border border-rose-100">
                                            Belum Hadir
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="filtered.length === 0">
                            <div class="py-6 text-center text-xs text-slate-400">
                                Tidak ada karyawan dalam filter ini
                            </div>
                        </template>
                    </div>
                </x-card>
            </div>

            {{-- Quick Action --}}
            <a href="{{ route('admin.attendance.index') }}" class="block p-5 rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-500/20 hover:shadow-xl hover:shadow-indigo-500/30 transition-all group">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs text-indigo-100 font-medium">Riwayat Lengkap</div>
                        <div class="text-sm font-bold mt-0.5">Lihat Log Absensi Divisi</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center group-hover:bg-white/25 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </div>
                </div>
            </a>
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
