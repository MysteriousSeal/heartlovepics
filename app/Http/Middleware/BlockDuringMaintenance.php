<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MAINTENANCE_MODE=true in .env: every request (pages, admin, API, health
 * check) gets a 503, whoever is signed in. Runs before sessions and the
 * database, so it also works while those are being worked on.
 */
class BlockDuringMaintenance
{
    public const RETRY_AFTER_SECONDS = 3600;

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.maintenance_mode')) {
            return $next($request);
        }

        $message = config('app.maintenance_message');
        $headers = [
            'Retry-After' => (string) self::RETRY_AFTER_SECONDS,
            'Cache-Control' => 'no-store',
        ];

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'HeartLovePics is down for maintenance.',
                'details' => $message,
            ], 503, $headers);
        }

        return response()->view('maintenance', ['message' => $message], 503, $headers);
    }
}
