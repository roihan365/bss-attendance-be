<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\LeaveRequestController as AdminLeaveRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\AttendanceController as SuperAdminAttendanceController;
use App\Http\Controllers\SuperAdmin\DivisionController;
use App\Http\Controllers\SuperAdmin\HierarchyController;
use App\Http\Controllers\SuperAdmin\LeaveRequestController as SuperAdminLeaveRequestController;
use App\Http\Controllers\SuperAdmin\LeaveTypeController;
use App\Http\Controllers\SuperAdmin\PermissionController;
use App\Http\Controllers\SuperAdmin\PositionController;
use App\Http\Controllers\SuperAdmin\RoleController;
use App\Http\Controllers\SuperAdmin\UserController;
use App\Http\Controllers\SuperAdmin\WorkLocationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'dashboard.access'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ==========================================
// RUTE KHUSUS SUPERADMIN (FULL ACCESS)
// ==========================================
Route::middleware(['auth', 'dashboard.access', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        // Log & Monitoring Absensi Semua Divisi
        Route::get('/attendance', [SuperAdminAttendanceController::class, 'index'])->name('attendance.index');

        // Pengajuan & Persetujuan Izin/Sakit/Cuti
        Route::get('/leave-requests', [SuperAdminLeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::post('/leave-requests/{leaveRequest}/process', [SuperAdminLeaveRequestController::class, 'process'])->name('leave-requests.process');

        // Master Data Divisi & Jabatan
        Route::resource('divisions', DivisionController::class)->except(['show']);
        Route::get('/positions', [PositionController::class, 'index'])->name('positions.index');
        Route::post('/positions', [PositionController::class, 'store'])->name('positions.store');
        Route::put('/positions/{position}', [PositionController::class, 'update'])->name('positions.update');
        Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');

        // Master Lokasi Tempat Kerja (Geofencing)
        Route::resource('work-locations', WorkLocationController::class)->except(['show']);

        // Master Jenis Izin & Hierarki Persetujuan Dinamis
        Route::get('/leave-types', [LeaveTypeController::class, 'index'])->name('leave-types.index');
        Route::post('/leave-types', [LeaveTypeController::class, 'store'])->name('leave-types.store');
        Route::put('/leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->name('leave-types.update');
        Route::delete('/leave-types/{leaveType}', [LeaveTypeController::class, 'destroy'])->name('leave-types.destroy');

        // Manajemen User, Hierarki Atasan & Lokasi Kerja
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/hierarchy', [HierarchyController::class, 'index'])->name('hierarchy.index');

        // Manajemen Role & Hak Akses Dinamis
        Route::resource('roles', RoleController::class)->except(['show']);

        // Manajemen Permission
        Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
        Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
    });

// ==========================================
// RUTE LEADER / ADMIN DIVISI / HR
// ==========================================
Route::middleware(['auth', 'dashboard.access', 'role_or_permission:admin|leader|hr|approve-leave|view-division-attendance'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Monitoring Absensi Divisi Sang Admin
        Route::get('/attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');

        // Persetujuan Izin Bawahan & Pengajuan Izin Admin Sendiri
        Route::get('/leave-requests', [AdminLeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::post('/leave-requests', [AdminLeaveRequestController::class, 'store'])->name('leave-requests.store');
        Route::post('/leave-requests/{leaveRequest}/process', [AdminLeaveRequestController::class, 'process'])->name('leave-requests.process');
    });

require __DIR__.'/auth.php';
