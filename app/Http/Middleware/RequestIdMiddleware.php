<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestIdMiddleware
{
    private const HEADER_NAME = 'X-Request-Id';

    private const VALID_PATTERN = '/^[A-Za-z0-9._-]{8,64}$/';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = $request->header(self::HEADER_NAME);
        $requestId = is_string($incoming) && preg_match(self::VALID_PATTERN, $incoming) === 1
            ? $incoming
            : (string) Str::uuid();

        $request->attributes->set('request_id', $requestId);

        Context::add([
            'request_id' => $requestId,
            'http_method' => $request->method(),
            'http_path' => '/'.ltrim($request->path(), '/'),
        ]);

        $startedAt = hrtime(true);

        $response = $next($request);

        $response->headers->set(self::HEADER_NAME, $requestId);

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        if ($durationMs >= (int) config('app.slow_request_ms', 1000)) {
            Log::warning('http.slow_request', [
                'status' => $response->getStatusCode(),
                'duration_ms' => $durationMs,
                'user_id' => $request->user()?->id,
            ]);
        }

        return $response;
    }
}
