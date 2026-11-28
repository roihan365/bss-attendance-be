<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'BSS Attendance') }} &mdash; Portal Login</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="font-sans text-slate-800 antialiased bg-slate-50">
        <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Branding Panel (Desktop) -->
            <div class="hidden lg:flex lg:col-span-5 bg-slate-900 text-white relative overflow-hidden flex-col justify-between p-10 xl:p-12">
                <!-- Subtle Accent Glow -->
                <div class="absolute -top-24 -left-24 w-96 h-96 bg-indigo-600/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-violet-600/15 rounded-full blur-3xl pointer-events-none"></div>

                <!-- Brand Logo -->
                <div class="relative z-10">
                    <a href="/" class="inline-flex items-center gap-3">
                        <div class="w-11 h-11 bg-indigo-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-indigo-500/30">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="font-bold text-lg tracking-tight leading-none">BSS Attendance</div>
                            <div class="text-[11px] text-indigo-400 font-semibold tracking-wider uppercase mt-1">PT Bina Sarana Sukses</div>
                        </div>
                    </a>
                </div>

                <!-- Center Feature Summary -->
                <div class="relative z-10 space-y-6 my-auto">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-400/25 text-indigo-300 text-xs font-medium mb-4">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            Portal Manajemen Terpadu
                        </span>
                        <h1 class="text-3xl font-bold tracking-tight leading-snug text-white">
                            Pantau Kehadiran &amp; Persetujuan Izin dalam Satu Portal.
                        </h1>
                        <p class="mt-3 text-sm text-slate-400 leading-relaxed">
                            Dirancang untuk Leader Divisi, HRD, dan Administrator dalam mengelola absensi berbasis lokasi dan hierarki persetujuan berjenjang.
                        </p>
                    </div>

                    <div class="space-y-3 pt-2">
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <div class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-indigo-400 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            </div>
                            <span>Validasi titik koordinat kantor &amp; mode lokasi fleksibel</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <div class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-emerald-400 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <span>Alur persetujuan izin, sakit, dan cuti berjenjang dinamis</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-300">
                            <div class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-amber-400 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            </div>
                            <span>Kontrol akses berbasis peran &amp; hak akses terpisah</span>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="relative z-10 text-xs text-slate-500">
                    &copy; {{ date('Y') }} PT Bina Sarana Sukses &bull; Sistem Absensi Karyawan
                </div>
            </div>

            <!-- Right Form Panel -->
            <div class="lg:col-span-7 flex flex-col justify-center items-center p-6 sm:p-10">
                <!-- Mobile Logo -->
                <div class="lg:hidden mb-6 text-center">
                    <a href="/" class="inline-flex flex-col items-center gap-2">
                        <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-indigo-200">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <span class="text-lg font-bold tracking-tight text-slate-900">BSS Attendance Portal</span>
                    </a>
                </div>

                <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-8">
                    {{ $slot }}
                </div>

                <p class="lg:hidden mt-6 text-center text-[11px] text-slate-400">
                    &copy; {{ date('Y') }} PT Bina Sarana Sukses
                </p>
            </div>
        </div>

        <!-- SweetAlert2 CDN -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @if (session('error'))
                    Swal.fire({
                        icon: 'error',
                        title: 'Akses Ditolak!',
                        text: @json(session('error')),
                        confirmButtonColor: '#ef4444'
                    });
                @endif

                @if (session('status'))
                    Swal.fire({
                        icon: 'info',
                        title: 'Informasi',
                        text: @json(session('status')),
                        confirmButtonColor: '#4f46e5'
                    });
                @endif
            });
        </script>
        @stack('scripts')
    </body>
</html>
