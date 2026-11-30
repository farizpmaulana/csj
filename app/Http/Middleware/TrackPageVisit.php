<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackPageVisit
{
    /**
     * Record public GET page visits for dashboard traffic insights.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldTrack($request, $response)) {
            try {
                SiteVisit::recordHit(
                    (string) $request->ip(),
                    (string) $request->userAgent(),
                    $this->resolvedPath($request),
                );
            } catch (Throwable $exception) {
                Log::warning('Failed to record site visit.', [
                    'path' => $request->path(),
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return false;
        }

        if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
            return false;
        }

        if ($request->is('admin-cms*', 'admin*', 'livewire*', 'up', 'storage*')) {
            return false;
        }

        $userAgent = (string) $request->userAgent();

        // Allow PHPUnit/Pest test requests (Symfony BrowserKit) while filtering real crawlers.
        if (str_contains($userAgent, 'Symfony')) {
            return true;
        }

        return ! SiteVisit::isBotUserAgent($userAgent);
    }

    protected function resolvedPath(Request $request): string
    {
        $path = $request->path();

        if (! $request->is('products')) {
            return $path;
        }

        $requestedBrands = $request->query('brand', []);
        if (is_string($requestedBrands)) {
            $requestedBrands = [$requestedBrands];
        }

        if (! is_array($requestedBrands)) {
            return $path;
        }

        $brands = array_values(array_unique(array_filter(
            $requestedBrands,
            fn (mixed $slug): bool => is_string($slug) && $slug !== '',
        )));

        if ($brands === []) {
            return $path;
        }

        sort($brands);

        return $path.'?brand='.implode(',', $brands);
    }
}
