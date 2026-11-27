<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LeaveRequestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('attendance')->group(function () {
        Route::get('/today', [AttendanceController::class, 'attendanceToday']);
        Route::get('/history', [AttendanceController::class, 'attendanceHistory']);
        Route::post('/save', [AttendanceController::class, 'saveAttendance']);
        Route::post('sync-offline', [AttendanceController::class, 'sync']);
    });

    Route::prefix('leave')->group(function () {
        Route::get('/types', [LeaveRequestController::class, 'types']);
        Route::get('/requests', [LeaveRequestController::class, 'index']);
        Route::post('/requests', [LeaveRequestController::class, 'store']);
        Route::post('/requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel']);

        // Approval endpoint untuk atasan / admin di mobile
        Route::get('/approvals/pending', [LeaveRequestController::class, 'pendingApprovals']);
        Route::post('/approvals/{leaveRequest}/process', [LeaveRequestController::class, 'processApproval']);
    });
});
