<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IntegrationApiMiddleware
{
    /**
     * Validasi kunci integrasi antar-web (Server-to-Server API Key).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = (string) config('services.kintra.integration_key');

        if ($configuredKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'Integration API Key belum dikonfigurasi pada server KINTRA (KINTRA_INTEGRATION_KEY di .env).',
            ], 503);
        }

        $providedKey = (string) (
            $request->header('X-INTEGRATION-KEY')
            ?: $request->bearerToken()
            ?: $request->query('api_key', '')
        );

        if ($providedKey === '' || !hash_equals($configuredKey, $providedKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Integration API Key tidak valid atau tidak ditemukan.',
            ], 401);
        }

        return $next($request);
    }
}
