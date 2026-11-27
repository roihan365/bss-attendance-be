<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\GeofenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class AttendanceController extends Controller
{
    public function __construct(protected GeofenceService $geofenceService) {}

    /**
     * Mendapatkan status absensi user untuk hari ini.
     */
    public function attendanceToday(Request $request)
    {
        try {
            $user = $request->user();

            if (! $user) {
                return ApiResponse::error('Unauthorized', null, 401);
            }

            $today = Carbon::today();
            $attendances = Attendance::with('workLocation')
                ->where('user_id', $user->id)
                ->whereDate('timestamps', $today)
                ->orderByDesc('timestamps')
                ->get();

            $checkin = $attendances->firstWhere('type', 'checkin');
            $checkout = $attendances->firstWhere('type', 'checkout');

            $approvedLeave = $user->approvedLeaveOn($today);
            $workLocations = $user->activeWorkLocations()->map(fn ($loc) => [
                'id' => $loc->id,
                'name' => $loc->name,
                'code' => $loc->code,
                'address' => $loc->address,
                'latitude' => $loc->latitude,
                'longitude' => $loc->longitude,
                'radius_meters' => $loc->radius_meters,
            ])->values();

            return ApiResponse::success([
                'checked_in' => ! is_null($checkin),
                'checked_out' => ! is_null($checkout),

                'on_leave' => ! is_null($approvedLeave),
                'leave' => $approvedLeave ? [
                    'id' => $approvedLeave->id,
                    'type' => $approvedLeave->leaveType?->name,
                    'code' => $approvedLeave->leaveType?->code,
                    'start_date' => $approvedLeave->start_date->toDateString(),
                    'end_date' => $approvedLeave->end_date->toDateString(),
                    'reason' => $approvedLeave->reason,
                ] : null,

                'can_checkin' => is_null($checkin) && is_null($approvedLeave),
                'can_checkout' => ! is_null($checkin) && is_null($checkout) && is_null($approvedLeave),

                'is_flexible_location' => (bool) ($user->employee?->is_flexible_location ?? false),
                'work_locations' => $workLocations,

                'checkin' => $checkin,
                'checkout' => $checkout,
            ], 'Attendance status fetched');
        } catch (Throwable $th) {
            Log::error('Gagal mengambil status absensi hari ini: '.$th->getMessage(), [
                'user_id' => $request->user()?->id,
                'trace' => $th->getTraceAsString(),
            ]);

            return ApiResponse::error('Gagal mengambil data absensi hari ini', $th->getMessage(), 500);
        }
    }

    /**
     * Mendapatkan riwayat absensi user dengan opsi filter tanggal & paginasi.
     */
    public function attendanceHistory(Request $request)
    {
        try {
            $user = $request->user();

            if (! $user) {
                return ApiResponse::error('Unauthorized', null, 401);
            }

            $query = Attendance::with('workLocation')->where('user_id', $user->id);

            // Filter rentang tanggal jika disediakan
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('timestamps', [
                    Carbon::parse($request->start_date)->startOfDay(),
                    Carbon::parse($request->end_date)->endOfDay(),
                ]);
            } elseif ($request->filled('month') && $request->filled('year')) {
                $query->whereMonth('timestamps', $request->month)
                    ->whereYear('timestamps', $request->year);
            }

            if ($request->filled('type')) {
                $query->where('type', $request->type);
            }

            $query->orderByDesc('timestamps');

            // Jika client mengirim parameter limit atau per_page, gunakan paginasi
            if ($request->filled('per_page') || $request->filled('limit')) {
                $perPage = (int) ($request->per_page ?? $request->limit);
                $attendances = $query->paginate($perPage);
            } else {
                $attendances = $query->get();
            }

            return ApiResponse::success($attendances, 'Riwayat absensi berhasil diambil.');
        } catch (Throwable $th) {
            Log::error('Gagal mengambil riwayat absensi: '.$th->getMessage(), [
                'user_id' => $request->user()?->id,
                'trace' => $th->getTraceAsString(),
            ]);

            return ApiResponse::error('Gagal mengambil data riwayat absensi', $th->getMessage(), 500);
        }
    }

    /**
     * Menyimpan absensi real-time (checkin / checkout) dengan DB Transaction & validasi geofence.
     */
    public function saveAttendance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uuid' => 'nullable|uuid',
            'type' => 'required|in:checkin,checkout',
            'timestamps' => 'required|date',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'location_name' => 'required|string|max:255',
        ], [
            'type.required' => 'Tipe absensi wajib diisi.',
            'type.in' => 'Tipe absensi harus checkin atau checkout.',
            'timestamps.required' => 'Waktu absensi wajib diisi.',
            'timestamps.date' => 'Format waktu absensi tidak valid.',
            'latitude.required' => 'Latitude wajib diisi.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'longitude.required' => 'Longitude wajib diisi.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'location_name.required' => 'Nama lokasi wajib diisi.',
            'location_name.max' => 'Nama lokasi maksimal 255 karakter.',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error(
                'Validation failed',
                $validator->errors(),
                422
            );
        }

        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Unauthorized', null, 401);
        }

        $timestamp = Carbon::parse($request->timestamps);
        $attendanceDate = $timestamp->toDateString();

        // Cek apakah user sedang dalam masa izin/cuti yang disetujui pada tanggal ini
        $approvedLeave = $user->approvedLeaveOn($attendanceDate);
        if ($approvedLeave) {
            return ApiResponse::error(
                "Anda tidak perlu absen karena memiliki {$approvedLeave->leaveType?->name} yang disetujui pada tanggal {$attendanceDate}.",
                null,
                422
            );
        }

        // Evaluasi Geofence (Lokasi Kerja)
        $geofence = $this->geofenceService->evaluate(
            $user,
            (float) $request->latitude,
            (float) $request->longitude
        );

        if (! $geofence['allowed']) {
            $nearest = $geofence['work_location'];

            return ApiResponse::error(
                "Lokasi Anda berada di luar radius kantor yang diizinkan ({$geofence['distance_meters']}m dari {$nearest?->name}, maksimal {$nearest?->radius_meters}m).",
                [
                    'distance_meters' => $geofence['distance_meters'],
                    'allowed_radius_meters' => $nearest?->radius_meters,
                    'nearest_location' => $nearest?->name,
                ],
                422
            );
        }

        DB::beginTransaction();

        try {
            // 1. Idempotensi: Cek jika UUID sudah ada (mencegah double submission)
            if ($request->filled('uuid')) {
                $existingByUuid = Attendance::where('uuid', $request->uuid)->lockForUpdate()->first();
                if ($existingByUuid) {
                    DB::commit();

                    return ApiResponse::success(
                        $existingByUuid,
                        'Absensi sudah tercatat sebelumnya.',
                        200
                    );
                }
            }

            // 2. Cek apakah user sudah melakukan absensi dengan tipe yang sama pada tanggal tersebut
            $existingAttendance = Attendance::where('user_id', $user->id)
                ->where('type', $request->type)
                ->whereDate('timestamps', $attendanceDate)
                ->lockForUpdate()
                ->first();

            if ($existingAttendance) {
                DB::rollBack();

                return ApiResponse::error(
                    "Anda sudah melakukan {$request->type} hari ini.",
                    null,
                    409
                );
            }

            // 3. Jika checkout, pastikan sudah checkin terlebih dahulu pada tanggal tersebut
            if ($request->type === 'checkout') {
                $hasCheckin = Attendance::where('user_id', $user->id)
                    ->where('type', 'checkin')
                    ->whereDate('timestamps', $attendanceDate)
                    ->lockForUpdate()
                    ->exists();

                if (! $hasCheckin) {
                    DB::rollBack();

                    return ApiResponse::error(
                        'Silakan lakukan checkin terlebih dahulu.',
                        null,
                        400
                    );
                }
            }

            // 4. Simpan record absensi baru
            $attendance = Attendance::create([
                'uuid' => $request->uuid ?? (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => $request->type,
                'timestamps' => $timestamp,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'location_name' => $request->location_name,
                'work_location_id' => $geofence['work_location']?->id,
                'distance_meters' => $geofence['distance_meters'],
                'is_out_of_range' => false,
                'sync_status' => true,
            ]);

            DB::commit();

            return ApiResponse::success(
                $attendance->load('workLocation'),
                'Absensi berhasil disimpan.',
                201
            );
        } catch (Throwable $th) {
            DB::rollBack();

            Log::error('Gagal menyimpan absensi: '.$th->getMessage(), [
                'user_id' => $user->id,
                'payload' => $request->except(['password']),
                'trace' => $th->getTraceAsString(),
            ]);

            return ApiResponse::error(
                'Gagal menyimpan data absensi: '.$th->getMessage(),
                null,
                500
            );
        }
    }

    /**
     * Melakukan sinkronisasi data absensi offline secara batch dalam DB Transaction.
     * Absensi di luar radius tetap diterima dan ditandai dengan flag is_out_of_range = true.
     */
    public function sync(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'attendances' => 'required|array|min:1',
            'attendances.*.uuid' => 'required|uuid',
            'attendances.*.type' => 'required|in:checkin,checkout',
            'attendances.*.timestamps' => 'required|date',
            'attendances.*.latitude' => 'required|numeric|between:-90,90',
            'attendances.*.longitude' => 'required|numeric|between:-180,180',
            'attendances.*.location_name' => 'required|string|max:255',
        ], [
            'attendances.required' => 'Data absensi wajib dikirimkan.',
            'attendances.array' => 'Data absensi harus berupa array.',
            'attendances.min' => 'Minimal kirimkan 1 data absensi.',
            'attendances.*.uuid.required' => 'UUID absensi wajib diisi.',
            'attendances.*.uuid.uuid' => 'Format UUID tidak valid.',
            'attendances.*.type.required' => 'Tipe absensi wajib diisi.',
            'attendances.*.type.in' => 'Tipe absensi harus checkin atau checkout.',
            'attendances.*.timestamps.required' => 'Waktu absensi wajib diisi.',
            'attendances.*.timestamps.date' => 'Format waktu tidak valid.',
            'attendances.*.latitude.required' => 'Latitude wajib diisi.',
            'attendances.*.latitude.numeric' => 'Latitude harus berupa angka.',
            'attendances.*.longitude.required' => 'Longitude wajib diisi.',
            'attendances.*.longitude.numeric' => 'Longitude harus berupa angka.',
            'attendances.*.location_name.required' => 'Nama lokasi wajib diisi.',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error(
                'Validation failed',
                $validator->errors(),
                422
            );
        }

        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Unauthorized', null, 401);
        }

        // Urutkan data berdasarkan timestamps secara ascending agar kronologis (checkin diproses sebelum checkout)
        $attendances = collect($request->attendances)->sortBy('timestamps')->values()->all();

        DB::beginTransaction();

        try {
            $saved = [];
            $skipped = [];

            foreach ($attendances as $item) {
                // 1. Cek apakah UUID sudah pernah tersimpan
                $existsByUuid = Attendance::where('uuid', $item['uuid'])->lockForUpdate()->exists();
                if ($existsByUuid) {
                    $skipped[] = [
                        'uuid' => $item['uuid'],
                        'type' => $item['type'],
                        'reason' => 'UUID sudah terdaftar.',
                    ];

                    continue;
                }

                $itemTimestamp = Carbon::parse($item['timestamps']);
                $attendanceDate = $itemTimestamp->toDateString();

                // 2. Cek apakah user sudah punya absensi tipe ini di tanggal yang sama
                $alreadyAttended = Attendance::where('user_id', $user->id)
                    ->where('type', $item['type'])
                    ->whereDate('timestamps', $attendanceDate)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyAttended) {
                    $skipped[] = [
                        'uuid' => $item['uuid'],
                        'type' => $item['type'],
                        'reason' => "Sudah melakukan {$item['type']} pada tanggal {$attendanceDate}.",
                    ];

                    continue;
                }

                // 3. Evaluasi Geofence (tetap diterima untuk offline sync, ditandai jika di luar radius)
                $geofence = $this->geofenceService->evaluate(
                    $user,
                    (float) $item['latitude'],
                    (float) $item['longitude']
                );

                // 4. Simpan data absensi
                $attendance = Attendance::create([
                    'uuid' => $item['uuid'],
                    'user_id' => $user->id,
                    'type' => $item['type'],
                    'timestamps' => $itemTimestamp,
                    'latitude' => $item['latitude'],
                    'longitude' => $item['longitude'],
                    'location_name' => $item['location_name'],
                    'work_location_id' => $geofence['work_location']?->id,
                    'distance_meters' => $geofence['distance_meters'],
                    'is_out_of_range' => $geofence['is_out_of_range'],
                    'sync_status' => true,
                ]);

                $saved[] = $attendance;
            }

            DB::commit();

            return ApiResponse::success([
                'total_received' => count($request->attendances),
                'total_saved' => count($saved),
                'total_skipped' => count($skipped),
                'data' => $saved,
                'skipped' => $skipped,
            ], 'Sinkronisasi berhasil.');

        } catch (Throwable $th) {
            DB::rollBack();

            Log::error('Sinkronisasi absensi offline gagal: '.$th->getMessage(), [
                'user_id' => $user->id,
                'trace' => $th->getTraceAsString(),
            ]);

            return ApiResponse::error(
                'Sinkronisasi gagal: '.$th->getMessage(),
                null,
                500
            );
        }
    }
}
