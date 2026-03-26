<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * AttendanceRateLimit
 *
 * Limits punch-in / punch-out to max 10 requests per minute per employee.
 * Prevents brute-force or bot abuse of the attendance API.
 */
class AttendanceRateLimit
{
    public function __construct(protected RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next, int $maxAttempts = 10): Response
    {
        // Use authenticated user ID + action path as throttle key
        $userId = $request->user()?->id ?? $request->ip();
        $action = Str::slug($request->path());
        $key    = "attendance_api:{$userId}:{$action}";

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $seconds = $this->limiter->availableIn($key);

            return response()->json([
                'status'  => false,
                'message' => "Too many requests. Please try again in {$seconds} seconds.",
                'data'    => ['retry_after_seconds' => $seconds],
            ], 429);
        }

        $this->limiter->hit($key, 60); // 60-second window

        $response = $next($request);

        $response->headers->set('X-RateLimit-Limit', $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', max(0, $maxAttempts - $this->limiter->attempts($key)));

        return $response;
    }
}
