<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Helpers\ImageCompressorHelper;
use Illuminate\Support\Facades\Storage;

class ImageCompressionMiddleware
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

        // Only process if it's an image request
        if ($this->isImageRequest($request)) {
            $imagePath = $this->getImagePath($request);
            
            if ($imagePath && file_exists($imagePath)) {
                // Check if WebP is supported by the browser
                if ($this->supportsWebP($request)) {
                    $compressedUrl = ImageCompressorHelper::compressAndCache($imagePath);
                    if ($compressedUrl) {
                        return redirect($compressedUrl);
                    }
                } else {
                    // Fallback to optimized original format
                    $optimizedUrl = ImageCompressorHelper::optimizeImage($imagePath);
                    if ($optimizedUrl) {
                        return redirect($optimizedUrl);
                    }
                }
            }
        }

        return $response;
    }

    /**
     * Check if the request is for an image
     */
    private function isImageRequest(Request $request)
    {
        $path = $request->path();
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        
        return in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']);
    }

    /**
     * Get the full image path from the request
     */
    private function getImagePath(Request $request)
    {
        $path = $request->path();
        
        // Handle storage/app/public paths
        if (strpos($path, 'storage/') === 0) {
            $relativePath = str_replace('storage/', '', $path);
            return storage_path('app/public/' . $relativePath);
        }
        
        // Handle public directory paths
        return public_path($path);
    }

    /**
     * Check if the browser supports WebP
     */
    private function supportsWebP(Request $request)
    {
        $accept = $request->header('Accept');
        return strpos($accept, 'image/webp') !== false;
    }
}
