<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiAuthMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $requiredRole = null): Response
    {
        $token = $request->bearerToken() ?: $request->header('X-API-TOKEN') ?: $request->input('api_token');

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Token autentikasi tidak ditemukan.',
            ], 401);
        }

        $user = User::where('api_token', $token)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid atau sesi telah berakhir. Silakan login kembali.',
            ], 401);
        }

        // Set authenticated user for the request
        Auth::setUser($user);

        if ($requiredRole === 'admin' && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Fitur ini khusus Admin / Organik BPS.',
            ], 403);
        }

        if ($requiredRole === 'mitra' && !$user->isMitra()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Fitur ini khusus Mitra BPS.',
            ], 403);
        }

        return $next($request);
    }
}
