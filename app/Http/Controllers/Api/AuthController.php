<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|min:8',
        ], [
            'email.required' => 'Kolom email wajib diisi',
            'email.string' => 'email yang dimasukkan harus berupa huruf',
            'email.email' => 'email yang dimasukkan tidak valid',
            'password.required' => 'Kolom password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error(
                'Validasi Gagal',
                $validator->errors(),
                422
            );
        }

        try {
            $user = User::where('email', $request->email)->first();
            if (! $user) {
                return ApiResponse::error('Email tidak ditemukan', null, 404);
            } elseif (! Hash::check($request->password, $user->password)) {
                return ApiResponse::error('Password tidak cocok', null, 401);
            }
            $token = $user->createToken($user->name.'-RoyGanteng')->plainTextToken;

            $user->load(['employee.division', 'employee.position', 'employee.supervisor1.position', 'employee.supervisor2.position']);
            $employee = $user->employee;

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
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_approver' => $user->isApprover(),
                    'roles' => $user->getRoleNames(),
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                    'employee' => $employee ? [
                        'id' => $employee->id,
                        'employee_code' => $employee->employee_code,
                        'full_name' => $employee->full_name,
                        'phone' => $employee->phone,
                        'is_flexible_location' => $employee->is_flexible_location,
                        'division' => $employee->division ? [
                            'id' => $employee->division->id,
                            'name' => $employee->division->name,
                            'code' => $employee->division->code,
                        ] : null,
                        'position' => $employee->position ? [
                            'id' => $employee->position->id,
                            'code' => $employee->position->code,
                            'name' => $employee->position->name,
                            'level' => $employee->position->level,
                            'is_hr' => $employee->position->is_hr,
                        ] : null,
                        'supervisor_1' => $employee->supervisor1 ? [
                            'id' => $employee->supervisor1->id,
                            'name' => $employee->supervisor1->full_name,
                            'position' => $employee->supervisor1->position?->name,
                        ] : null,
                        'supervisor_2' => $employee->supervisor2 ? [
                            'id' => $employee->supervisor2->id,
                            'name' => $employee->supervisor2->full_name,
                            'position' => $employee->supervisor2->position?->name,
                        ] : null,
                        'work_locations' => $workLocations,
                    ] : null,
                ],
            ], 'sukses login');
        } catch (\Throwable $th) {
            return ApiResponse::error('gagal login', $th->getMessage());
        }
    }

    public function logout()
    {
        if (! auth()->user()) {
            return ApiResponse::error('anda sedang tidak login');
        }

        try {
            auth()->user()->tokens()->delete();

            return ApiResponse::success([], 'Berhasil logout');
        } catch (\Throwable $th) {
            return ApiResponse::error('gagal logout', $th->getMessage());
        }
    }
}
