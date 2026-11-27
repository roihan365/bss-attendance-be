<div class="flex flex-col h-full">
    <!-- Brand / Logo -->
    <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <div class="w-9 h-9 bg-indigo-600 rounded-xl flex items-center justify-center text-white shadow-md shadow-indigo-500/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="flex flex-col">
                <span class="font-bold text-white text-base leading-tight tracking-tight">BSS Attendance</span>
                <span class="text-[10px] text-indigo-400 font-semibold tracking-wider uppercase">Portal Management</span>
            </div>
        </a>

        <!-- Mobile Close Button (shown only on mobile drawer) -->
        <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- User Profile Badge -->
    <div class="p-4 mx-3 my-3 bg-slate-800/60 border border-slate-800 rounded-2xl flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 text-white font-bold flex items-center justify-center text-sm shadow-sm shrink-0">
            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
        </div>
        <div class="min-w-0 flex-1">
            <h4 class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</h4>
            <div class="flex flex-wrap items-center gap-1 mt-0.5">
                @foreach(Auth::user()->getRoleNames() as $rName)
                    <span class="inline-block px-1.5 py-0.5 text-[9px] font-medium rounded-md {{ $rName === 'superadmin' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/30' }}">
                        {{ $rName }}
                    </span>
                @endforeach
                @if(Auth::user()->employee?->division)
                    <span class="text-[10px] text-slate-400 truncate">&bull; {{ Auth::user()->employee->division->code }}</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Navigation Menu Items -->
    <div class="flex-1 overflow-y-auto px-3 py-2 space-y-6">
        <!-- Group 1: Core -->
        <div>
            <div class="px-3 mb-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                Menu Utama
            </div>
            <div class="space-y-1">
                <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <x-slot name="icon">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </x-slot>
                    Dashboard
                </x-sidebar-link>
            </div>
        </div>

        <!-- Group 2: Attendance & Leave -->
        <div>
            <div class="px-3 mb-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                Absensi & Perizinan
            </div>
            <div class="space-y-1">
                @if (Auth::user()?->isSuperAdmin())
                    <x-sidebar-link :href="route('superadmin.attendance.index')" :active="request()->routeIs('superadmin.attendance.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </x-slot>
                        Data Absensi Global
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.leave-requests.index')" :active="request()->routeIs('superadmin.leave-requests.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </x-slot>
                        Persetujuan Izin & Cuti
                    </x-sidebar-link>
                @elseif (Auth::user()?->isLeaderOrAdmin())
                    <x-sidebar-link :href="route('admin.attendance.index')" :active="request()->routeIs('admin.attendance.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </x-slot>
                        Absensi Divisi Saya
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('admin.leave-requests.index')" :active="request()->routeIs('admin.leave-requests.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </x-slot>
                        Izin & Persetujuan
                    </x-sidebar-link>
                @endif
            </div>
        </div>

        <!-- Group 3: Master Data (Khusus Superadmin) -->
        @if (Auth::user()?->isSuperAdmin())
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                    Master & Konfigurasi
                </div>
                <div class="space-y-1">
                    <x-sidebar-link :href="route('superadmin.work-locations.index')" :active="request()->routeIs('superadmin.work-locations.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </x-slot>
                        Lokasi Tempat Kerja
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.leave-types.index')" :active="request()->routeIs('superadmin.leave-types.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </x-slot>
                        Jenis Izin & Hierarki
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.divisions.index')" :active="request()->routeIs('superadmin.divisions.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </x-slot>
                        Divisi Kantor
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.positions.index')" :active="request()->routeIs('superadmin.positions.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </x-slot>
                        Master Jabatan
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.users.index')" :active="request()->routeIs('superadmin.users.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </x-slot>
                        Karyawan & User
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.hierarchy.index')" :active="request()->routeIs('superadmin.hierarchy.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                            </svg>
                        </x-slot>
                        Hierarki Organisasi
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.roles.index')" :active="request()->routeIs('superadmin.roles.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </x-slot>
                        Role & Hak Akses
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('superadmin.permissions.index')" :active="request()->routeIs('superadmin.permissions.*')">
                        <x-slot name="icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                        </x-slot>
                        Master Permission
                    </x-sidebar-link>
                </div>
            </div>
        @endif

        <!-- Group 4: Settings -->
        <div>
            <div class="px-3 mb-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                Pengaturan
            </div>
            <div class="space-y-1">
                <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit')">
                    <x-slot name="icon">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                    Profil Akun
                </x-sidebar-link>
            </div>
        </div>
    </div>

    <!-- Bottom Actions / Logout -->
    <div class="p-4 border-t border-slate-800 shrink-0">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-2.5 px-4 py-2.5 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition">
                <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Keluar (Log Out)
            </button>
        </form>
        <div class="mt-3 text-center text-[10px] text-slate-400">
            &copy; {{ date('Y') }} PT Barito Samudra Sejahtera
        </div>
    </div>
</div>
