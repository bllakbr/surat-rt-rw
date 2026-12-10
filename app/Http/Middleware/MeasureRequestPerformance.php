<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MeasureRequestPerformance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->logDuration($request, $startedAt, null, $exception::class);

            throw $exception;
        }

        $duration = (hrtime(true) - $startedAt) / 1_000_000;
        $response->headers->set('Server-Timing', sprintf('app;dur=%.2f', $duration));

        $this->logDuration($request, $startedAt, $response->getStatusCode(), null);

        return $response;
    }

    private function logDuration(
        Request $request,
        int $startedAt,
        ?int $status,
        ?string $exceptionClass,
    ): void {
        Log::info('request.performance', [
            'route' => $request->route()?->getName() ?? 'unmatched',
            'method' => $request->method(),
            'status' => $status,
            'duration_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
            'exception_class' => $exceptionClass,
        ]);
    }
}
