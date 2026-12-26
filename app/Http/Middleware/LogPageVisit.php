<?php

namespace App\Http\Middleware;

use App\Services\VisitStatistics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogPageVisit
{
    public function __construct(private readonly VisitStatistics $statistics) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (Auth::check() && $request->isMethod('GET') && $response->isSuccessful()
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->prefetch() && $request->route()) {
            $this->statistics->record($request->route()->uri(), $request->userAgent());
        }

        return $response;
    }
}
