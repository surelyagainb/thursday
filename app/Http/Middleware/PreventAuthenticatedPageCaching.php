<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PreventAuthenticatedPageCaching
{
    public function handle(Request $request, Closure $next)
    {
        $isAuthenticated = $request->user() !== null;
        $response = $next($request);

        if ($isAuthenticated) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
