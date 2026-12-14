<?php

namespace App\Http\Middleware;

use App\Support\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Stops the browser from showing a cached page after logout (back button). */
class PreventAuthenticatedPageCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! PortalContext::anyAuthenticated()) {
            return $response;
        }

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
