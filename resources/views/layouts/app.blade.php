<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'BSS Attendance') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts & Vite -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Custom Page Styles -->
        @stack('styles')
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-800">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-slate-50 flex">
            <!-- Mobile Off-Canvas Sidebar Backdrop -->
            <div x-show="sidebarOpen"
                 x-transition:enter="transition-opacity ease-linear duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="sidebarOpen = false"
                 class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-40 lg:hidden"
                 style="display: none;"></div>

            <!-- Mobile Off-Canvas Sidebar Panel -->
            <div x-show="sidebarOpen"
                 x-transition:enter="transition ease-in-out duration-300 transform"
                 x-transition:enter-start="-translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in-out duration-300 transform"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="-translate-x-full"
                 class="fixed inset-y-0 left-0 flex flex-col w-72 bg-slate-900 text-slate-300 z-50 lg:hidden shadow-2xl"
                 style="display: none;">
                @include('layouts.sidebar-content')
            </div>

            <!-- Desktop Fixed Sidebar -->
            <aside class="hidden lg:flex lg:flex-col lg:w-64 xl:w-72 lg:fixed lg:inset-y-0 bg-slate-900 border-r border-slate-800 z-30 shadow-xl">
                @include('layouts.sidebar-content')
            </aside>

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col min-h-screen lg:pl-64 xl:pl-72 w-full">
                <!-- Top Navigation Bar (Sticky) -->
                <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-xs">
                    <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                        <!-- Mobile Toggle & Brand Preview -->
                        <div class="flex items-center gap-3">
                            <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition">
                                <span class="sr-only">Buka Menu Sidebar</span>
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                            <div class="lg:hidden flex items-center gap-2">
                                <div class="w-7 h-7 bg-indigo-600 rounded-lg flex items-center justify-center text-white text-xs font-bold shadow-xs">
                                    BSS
                                </div>
                                <span class="font-bold text-slate-900 text-sm">Attendance</span>
                            </div>

                            <!-- Desktop Status / Context Indicator -->
                            @if(Auth::user()?->employee?->division)
                                <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-600">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                        Divisi {{ Auth::user()->employee->division->name }} ({{ Auth::user()->employee->division->code }})
                                    </span>
                                </div>
                            @else
                                <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-500">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Portal Terhubung
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Topbar Right (Quick User Dropdown) -->
                        <div class="flex items-center gap-3">
                            <x-dropdown align="right" width="56">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-2.5 p-1.5 sm:px-3 sm:py-1.5 border border-slate-200 text-sm font-medium rounded-xl text-slate-700 bg-white hover:bg-slate-50 focus:outline-none transition">
                                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center text-xs">
                                            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                                        </div>
                                        <div class="hidden md:block text-left">
                                            <div class="text-xs font-semibold leading-none">{{ Auth::user()->name }}</div>
                                            <div class="text-[10px] text-slate-400 mt-1">
                                                {{ Auth::user()->getRoleNames()->first() ?? 'User' }}
                                            </div>
                                        </div>
                                        <svg class="hidden sm:block fill-current h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>

                                <x-slot name="content">
                                    <div class="px-4 py-2.5 text-xs border-b border-slate-100 bg-slate-50">
                                        <p class="font-semibold text-slate-800">{{ Auth::user()->name }}</p>
                                        <p class="text-slate-500 truncate mt-0.5">{{ Auth::user()->email }}</p>
                                        @if(Auth::user()->employee?->division)
                                            <p class="text-indigo-600 font-medium mt-1">Divisi: {{ Auth::user()->employee->division->name }}</p>
                                        @endif
                                    </div>

                                    <x-dropdown-link :href="route('profile.edit')">
                                        {{ __('Profil Akun') }}
                                    </x-dropdown-link>

                                    <!-- Authentication -->
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <x-dropdown-link :href="route('logout')"
                                                onclick="event.preventDefault(); this.closest('form').submit();" class="text-rose-600 hover:text-rose-700">
                                            {{ __('Keluar (Log Out)') }}
                                        </x-dropdown-link>
                                    </form>
                                </x-slot>
                            </x-dropdown>
                        </div>
                    </div>
                </header>

                <!-- Page Sub-Header (Breadcrumb / Title / Filters) -->
                @isset($header)
                    <div class="bg-white border-b border-slate-200 py-4 px-4 sm:px-6 lg:px-8">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            {{ $header }}
                        </div>
                    </div>
                @endisset

                <!-- Main Page Content -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </main>

                <!-- Footer -->
                <footer class="bg-white border-t border-slate-200 py-4 px-6 text-center text-xs text-slate-500">
                    &copy; {{ date('Y') }} PT Barito Samudra Sejahtera (BSS) &bull; Sistem Absensi Karyawan
                </footer>
            </div>
        </div>

        <!-- SweetAlert2 CDN -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @if (session('success'))
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: @json(session('success')),
                        timer: 2500,
                        showConfirmButton: false
                    });
                @endif

                @if (session('error'))
                    Swal.fire({
                        icon: 'error',
                        title: 'Akses Ditolak!',
                        text: @json(session('error')),
                        confirmButtonColor: '#ef4444'
                    });
                @endif

                @if (session('warning'))
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian!',
                        text: @json(session('warning')),
                        confirmButtonColor: '#f59e0b'
                    });
                @endif

                @if ($errors->any())
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal!',
                        html: `<div class="text-left text-sm space-y-1">{!! implode('<br>', $errors->all()) !!}</div>`,
                        confirmButtonColor: '#ef4444'
                    });
                @endif
            });

            // Global Confirmation Helper for Delete
            function confirmDelete(formId, message = 'Data yang dihapus tidak dapat dikembalikan!') {
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById(formId).submit();
                    }
                });
            }
        </script>

        <!-- Custom Page Scripts -->
        @stack('scripts')
    </body>
</html>
