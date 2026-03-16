<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogRequestTime
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $endTime = microtime(true);
        $duration = number_format(($endTime - $startTime) * 1000, 2);

        \Illuminate\Support\Facades\Log::info('[API Performance]', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'duration_ms' => $duration,
        ]);

        return $response;
    }
}
