<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AttendanceController extends Controller
{
    public function attendanceToday(Request $request)
    {
        try {
            $user = auth()->user();

            $attendances = Attendance::where('user_id', $user->id)
                ->whereDate('timestamps', today())
                ->orderByDesc('timestamps')
                ->get();

            $checkin = $attendances->firstWhere('type', 'checkin');
            $checkout = $attendances->firstWhere('type', 'checkout');

            // TODO: NEXT TAMBAHKAN KONFIGURASI LOKASI OFFICE DAN WORKING HOURS

            return ApiResponse::success([
                'checked_in' => ! is_null($checkin),
                'checked_out' => ! is_null($checkout),

                'can_checkin' => is_null($checkin),
                'can_checkout' => ! is_null($checkin) && is_null($checkout),

                'checkin' => $checkin,
                'checkout' => $checkout,
            ], 'Attendance status fetched');
        } catch (\Throwable $th) {
            return ApiResponse::error('gagal mengambil data', $th);
        }
    }

    public function attendanceHistory(Request $request)
    {
        $userId = auth()->user()->id;
        try {
            $attendances = Attendance::where('user_id', $userId)
                ->orderByDesc('timestamps')
                ->get();

            return ApiResponse::success($attendances, 'success');
        } catch (\Throwable $th) {
            return ApiResponse::error('gagal mengambil data', $th->getMessage());
        }
    }

    public function saveAttendance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:checkin,checkout',
            'timestamps' => 'required|date',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'location_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error(
                'Validation failed',
                $validator->errors(),
                422
            );
        }

        $user = auth()->user();

        // Cek apakah sudah melakukan absensi dengan tipe yang sama hari ini
        $attendance = Attendance::where('user_id', $user->id)
            ->where('type', $request->type)
            ->whereDate('timestamps', today())
            ->latest('timestamps')
            ->first();

        if ($attendance) {
            return ApiResponse::error(
                "Anda sudah melakukan {$request->type} hari ini.",
                null,
                409
            );
        }

        // Jika checkout, pastikan sudah checkin terlebih dahulu
        if ($request->type == 'checkout') {
            $checkin = Attendance::where('user_id', $user->id)
                ->where('type', 'checkin')
                ->whereDate('timestamps', today())
                ->exists();

            if (! $checkin) {
                return ApiResponse::error(
                    'Silakan lakukan checkin terlebih dahulu.',
                    null,
                    400
                );
            }
        }

        try {
            $attendance = Attendance::create([
                'uuid' => \Str::uuid(),
                'user_id' => $user->id,
                'type' => $request->type,
                'timestamps' => $request->timestamps ?  Carbon::parse($request->timestamps) : now(),
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'location_name' => $request->location_name,
                'sync_status' => true,
            ]);

            return ApiResponse::success(
                $attendance,
                'Absensi berhasil disimpan.',
                201
            );
        } catch (\Throwable $th) {
            return ApiResponse::error('gagal menyimpan data: ' . $th->getMessage());
        }
    }

    public function sync(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'attendances' => 'required|array|min:1',

            'attendances.*.uuid' => 'required|string',
            'attendances.*.type' => 'required|in:checkin,checkout',
            'attendances.*.timestamps' => 'required|date',
            'attendances.*.latitude' => 'required|numeric|between:-90,90',
            'attendances.*.longitude' => 'required|numeric|between:-180,180',
            'attendances.*.location_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error(
                'Validation failed',
                $validator->errors(),
                422
            );
        }

        $user = $request->user();

        DB::beginTransaction();

        try {

            $saved = [];

            foreach ($request->attendances as $item) {

                // Hindari data yang sama terkirim dua kali
                $exists = Attendance::where('uuid', $item['uuid'])->exists();

                if ($exists) {
                    continue;
                }

                $attendance = Attendance::create([
                    'uuid' => $item['uuid'],
                    'user_id' => $user->id,
                    'type' => $item['type'],
                    'timestamps' =>  Carbon::parse($item['timestamps']),
                    'latitude' => $item['latitude'],
                    'longitude' => $item['longitude'],
                    'location_name' => $item['location_name'],
                    'sync_status' => true,
                ]);

                $saved[] = $attendance;
            }

            DB::commit();

            return ApiResponse::success([
                'total_received' => count($request->attendances),
                'total_saved' => count($saved),
                'data' => $saved,
            ], 'Sinkronisasi berhasil.');

        } catch (\Throwable $th) {

            DB::rollBack();

            return ApiResponse::error(
                'Sinkronisasi gagal.',
                $th->getMessage(),
                500
            );
        }
    }
}
