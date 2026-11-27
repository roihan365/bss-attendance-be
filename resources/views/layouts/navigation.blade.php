<nav x-data="{ open: false }" class="bg-white border-b border-slate-200 sticky top-0 z-40">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-8">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <div class="w-9 h-9 bg-indigo-600 rounded-xl flex items-center justify-center text-white shadow shadow-indigo-200">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold text-slate-900 leading-tight">BSS Attendance</span>
                            <span class="text-[10px] text-slate-400 font-medium tracking-wider uppercase">Portal Admin</span>
                        </div>
                    </a>
                </div>

                <!-- Navigation Links Desktop -->
                <div class="hidden space-x-6 sm:-my-px sm:flex items-center">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    @if (Auth::user()?->isSuperAdmin())
                        <x-nav-link :href="route('superadmin.attendance.index')" :active="request()->routeIs('superadmin.attendance.*')">
                            {{ __('Data Absensi') }}
                        </x-nav-link>

                        <x-nav-link :href="route('superadmin.divisions.index')" :active="request()->routeIs('superadmin.divisions.*')">
                            {{ __('Divisi') }}
                        </x-nav-link>

                        <x-nav-link :href="route('superadmin.users.index')" :active="request()->routeIs('superadmin.users.*')">
                            {{ __('Karyawan & User') }}
                        </x-nav-link>

                        <x-nav-link :href="route('superadmin.roles.index')" :active="request()->routeIs('superadmin.roles.*') || request()->routeIs('superadmin.permissions.*')">
                            {{ __('Role & Hak Akses') }}
                        </x-nav-link>
                    @elseif (Auth::user()?->isAdmin())
                        <x-nav-link :href="route('admin.attendance.index')" :active="request()->routeIs('admin.attendance.*')">
                            {{ __('Absensi Divisi Saya') }}
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2.5 px-3 py-1.5 border border-slate-200 text-sm font-medium rounded-xl text-slate-700 bg-white hover:bg-slate-50 focus:outline-none transition">
                            <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center text-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <div class="text-left">
                                <div class="text-xs font-semibold leading-none">{{ Auth::user()->name }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    {{ Auth::user()->getRoleNames()->first() ?? 'User' }}
                                    @if(Auth::user()->division)
                                        &bull; {{ Auth::user()->division->code }}
                                    @endif
                                </div>
                            </div>

                            <svg class="fill-current h-4 w-4 text-slate-400 ms-1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2 text-xs border-b border-slate-100 bg-slate-50">
                            <p class="font-semibold text-slate-800">{{ Auth::user()->name }}</p>
                            <p class="text-slate-500 truncate">{{ Auth::user()->email }}</p>
                            @if(Auth::user()->division)
                                <p class="text-indigo-600 font-medium mt-1">Divisi: {{ Auth::user()->division->name }}</p>
                            @endif
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profil Akun') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Keluar (Log Out)') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger Button Mobile -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 focus:outline-none">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu Mobile -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-b border-slate-200 bg-white">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            @if (Auth::user()?->isSuperAdmin())
                <x-responsive-nav-link :href="route('superadmin.attendance.index')" :active="request()->routeIs('superadmin.attendance.*')">
                    {{ __('Data Absensi') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('superadmin.divisions.index')" :active="request()->routeIs('superadmin.divisions.*')">
                    {{ __('Divisi') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('superadmin.users.index')" :active="request()->routeIs('superadmin.users.*')">
                    {{ __('Karyawan & User') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('superadmin.roles.index')" :active="request()->routeIs('superadmin.roles.*') || request()->routeIs('superadmin.permissions.*')">
                    {{ __('Role & Hak Akses') }}
                </x-responsive-nav-link>
            @elseif (Auth::user()?->isAdmin())
                <x-responsive-nav-link :href="route('admin.attendance.index')" :active="request()->routeIs('admin.attendance.*')">
                    {{ __('Absensi Divisi Saya') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Profile Options -->
        <div class="pt-4 pb-3 border-t border-slate-200 bg-slate-50 px-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-sm">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div>
                    <div class="font-semibold text-sm text-slate-800">{{ Auth::user()->name }}</div>
                    <div class="text-xs text-slate-500">{{ Auth::user()->email }} &bull; {{ Auth::user()->getRoleNames()->first() }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profil Akun') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Keluar (Log Out)') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
