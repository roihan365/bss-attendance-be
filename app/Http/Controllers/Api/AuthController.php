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
            } else if (! Hash::check($request->password, $user->password)) {
                return ApiResponse::error('Password tidak cocok', null, 401);
            }
            $token = $user->createToken($user->name.'-RoyGanteng')->plainTextToken;

            return ApiResponse::success([
                'token' => $token,
                'user' => $user
            ], 'sukses login');
        } catch (\Throwable $th) {
            return ApiResponse::error('gagal login', $th->getMessage());
        }
    }

    public function logout()
    {
        if (!auth()->user()) {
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
