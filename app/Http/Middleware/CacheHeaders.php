<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CacheHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Add cache headers based on the route
        $path = $request->path();
        
        if (str_contains($path, 'products')) {
            // Products cache for 5 minutes
            $response->header('Cache-Control', 'public, max-age=300');
            $response->header('ETag', md5($response->getContent()));
        } elseif (str_contains($path, 'categories')) {
            // Categories cache for 10 minutes
            $response->header('Cache-Control', 'public, max-age=600');
            $response->header('ETag', md5($response->getContent()));
        } elseif (str_contains($path, 'cart')) {
            // Cart cache for 2 minutes (shorter as it changes frequently)
            $response->header('Cache-Control', 'private, max-age=120');
            $response->header('ETag', md5($response->getContent()));
        } elseif (str_contains($path, 'favorites') || str_contains($path, 'wishlist')) {
            // Wishlist cache for 5 minutes
            $response->header('Cache-Control', 'private, max-age=300');
            $response->header('ETag', md5($response->getContent()));
        } elseif (str_contains($path, 'settings') || str_contains($path, 'sliders') || str_contains($path, 'offers')) {
            // Static content cache for 1 hour
            $response->header('Cache-Control', 'public, max-age=3600');
            $response->header('ETag', md5($response->getContent()));
        } else {
            // Default cache for 1 minute
            $response->header('Cache-Control', 'public, max-age=60');
            $response->header('ETag', md5($response->getContent()));
        }

        // Add Vary header to prevent caching issues with different user agents
        $response->header('Vary', 'Accept-Encoding, User-Agent');

        return $response;
    }
}
