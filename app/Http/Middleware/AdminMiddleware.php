<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $scope = null): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $user = Auth::user();

        if (!$user->isAdmin()) {
            return redirect()->route('mitra.dashboard')->with('error', 'Akses ditolak. Halaman khusus Admin / Organik BPS.');
        }

        if ($user->isViewer() && !in_array($request->method(), ['GET', 'HEAD'])) {
            return back()->with('error', 'Akses ditolak. Akun Viewer hanya memiliki izin lihat (read-only).');
        }

        if ($scope === 'strict_admin' && !$user->isStrictAdmin()) {
            return redirect()->route('admin.dashboard')->with('error', 'Akses ditolak. Fitur ini khusus Administrator BPS.');
        }

        if ($scope === 'operational' && !$user->canManageOperationalData()) {
            return redirect()->route('admin.dashboard')->with('error', 'Akses ditolak. Akun Viewer tidak dapat mengakses halaman operasional/input.');
        }

        return $next($request);
    }
}
