<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    /**
     * Log every authenticated API request.
     *
     * This creates an audit trail showing which user accessed
     * which endpoint and when. Useful for debugging and security.
     *
     * Log output example:
     * [2024-01-15 10:30:00] API Activity: user_id=5, method=GET, endpoint=/api/projects, ip=192.168.1.1
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Log after the request is processed so we can include the status code
        Log::channel('daily')->info('API Activity', [
            'user_id'   => $request->user()?->id,
            'method'    => $request->method(),
            'endpoint'  => $request->path(),
            'ip'        => $request->ip(),
            'status'    => $response->getStatusCode(),
            'timestamp' => now()->toDateTimeString(),
        ]);

        return $response;
    }
}
