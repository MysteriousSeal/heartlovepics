<?php

namespace App\Http\Middleware;

use App\Support\PublicStorageLink;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MAINTENANCE_MODE=true in .env: every request (pages, admin, API, health
 * check) gets a 503, whoever is signed in. Runs before sessions and the
 * database, so it also works while those are being worked on. Uploaded images
 * are blocked too: the public/storage link is taken away while it is on (see
 * PublicStorageLink), so the web server hands those requests to Laravel.
 */
class BlockDuringMaintenance
{
    public const RETRY_AFTER_SECONDS = 3600;

    public function __construct(private PublicStorageLink $storageLink) {}

    public function handle(Request $request, Closure $next): Response
    {
        $down = (bool) config('app.maintenance_mode');
        $this->storageLink->sync($down);

        if (! $down) {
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
