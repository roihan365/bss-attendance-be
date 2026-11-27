<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebDashboardAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Karyawan / user tanpa izin view-dashboard tidak diizinkan mengakses web dashboard
        if (! $user->canAccessWebDashboard()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Akun karyawan hanya dapat menggunakan aplikasi mobile.',
                ], 403);
            }

            return redirect()->route('login')->with(
                'error',
                'Akses ditolak. Akun karyawan hanya dapat menggunakan aplikasi mobile untuk absensi.'
            );
        }

        return $next($request);
    }
}
