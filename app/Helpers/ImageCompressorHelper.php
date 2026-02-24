<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class ImageCompressorHelper
{
    /**
     * Supported image formats
     */
    const SUPPORTED_FORMATS = ['jpg', 'jpeg', 'png', 'gif'];
    
    /**
     * Default compression quality for WebP
     */
    const DEFAULT_WEBP_QUALITY = 85;
    
    /**
     * Default max width for resizing
     */
    const DEFAULT_MAX_WIDTH = 1920;
    
    /**
     * Default max height for resizing
     */
    const DEFAULT_MAX_HEIGHT = 1080;
    
    /**
     * Cache duration in seconds (24 hours)
     */
    const CACHE_DURATION = 86400;

    /**
     * Compress and convert image to WebP format with caching
     * 
     * @param string $imagePath Original image path
     * @param int $quality WebP quality (1-100)
     * @param int $maxWidth Maximum width
     * @param int $maxHeight Maximum height
     * @return string|false Compressed image URL or false on failure
     */
    public static function compressAndCache($imagePath, $quality = self::DEFAULT_WEBP_QUALITY, $maxWidth = self::DEFAULT_MAX_WIDTH, $maxHeight = self::DEFAULT_MAX_HEIGHT)
    {
        try {
            // Validate input
            if (empty($imagePath) || !file_exists($imagePath)) {
                return false;
            }

            // Get file info
            $fileInfo = pathinfo($imagePath);
            $extension = strtolower($fileInfo['extension']);
            
            // Check if format is supported
            if (!in_array($extension, self::SUPPORTED_FORMATS)) {
                return false;
            }

            // Generate cache key
            $cacheKey = self::generateCacheKey($imagePath, $quality, $maxWidth, $maxHeight);
            
            // Check if cached version exists
            $cachedPath = self::getCachedImagePath($cacheKey);
            if (file_exists($cachedPath)) {
                return self::getCachedImageUrl($cacheKey);
            }

            // Process and cache the image
            return self::processAndCacheImage($imagePath, $cacheKey, $quality, $maxWidth, $maxHeight);

        } catch (\Exception $e) {
            \Log::error('Image compression error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Process image and save to cache
     * 
     * @param string $imagePath
     * @param string $cacheKey
     * @param int $quality
     * @param int $maxWidth
     * @param int $maxHeight
     * @return string|false
     */
    private static function processAndCacheImage($imagePath, $cacheKey, $quality, $maxWidth, $maxHeight)
    {
        try {
            // Load image using GD
            $imageInfo = getimagesize($imagePath);
            if (!$imageInfo) {
                return false;
            }

            $width = $imageInfo[0];
            $height = $imageInfo[1];
            $mimeType = $imageInfo['mime'];

            // Create GD image resource
            $sourceImage = self::createImageResource($imagePath, $mimeType);
            if (!$sourceImage) {
                return false;
            }

            // Calculate new dimensions
            $newDimensions = self::calculateDimensions($width, $height, $maxWidth, $maxHeight);
            
            // Create new image with new dimensions
            $newImage = imagecreatetruecolor($newDimensions['width'], $newDimensions['height']);
            
            // Preserve transparency for PNG
            if ($mimeType === 'image/png') {
                imagealphablending($newImage, false);
                imagesavealpha($newImage, true);
                $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
                imagefill($newImage, 0, 0, $transparent);
            }

            // Resize image
            imagecopyresampled(
                $newImage, $sourceImage,
                0, 0, 0, 0,
                $newDimensions['width'], $newDimensions['height'],
                $width, $height
            );

            // Ensure cache directory exists
            $cacheDir = self::getCacheDirectory();
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0755, true);
            }

            // Save as WebP
            $cachedPath = self::getCachedImagePath($cacheKey);
            $success = imagewebp($newImage, $cachedPath, $quality);

            // Clean up
            imagedestroy($sourceImage);
            imagedestroy($newImage);

            if ($success) {
                // Store cache metadata
                self::storeCacheMetadata($cacheKey, $cachedPath);
                return self::getCachedImageUrl($cacheKey);
            }

            return false;

        } catch (\Exception $e) {
            \Log::error('Image processing error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Create GD image resource from file
     * 
     * @param string $imagePath
     * @param string $mimeType
     * @return resource|false
     */
    private static function createImageResource($imagePath, $mimeType)
    {
        switch ($mimeType) {
            case 'image/jpeg':
                return imagecreatefromjpeg($imagePath);
            case 'image/png':
                return imagecreatefrompng($imagePath);
            case 'image/gif':
                return imagecreatefromgif($imagePath);
            default:
                return false;
        }
    }

    /**
     * Calculate new dimensions maintaining aspect ratio
     * 
     * @param int $width
     * @param int $height
     * @param int $maxWidth
     * @param int $maxHeight
     * @return array
     */
    private static function calculateDimensions($width, $height, $maxWidth, $maxHeight)
    {
        // If maxWidth and maxHeight are 0 or null, keep original dimensions
        if ($maxWidth <= 0 || $maxHeight <= 0) {
            return [
                'width' => $width,
                'height' => $height
            ];
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height);
        
        // Don't upscale if image is smaller than max dimensions
        if ($ratio > 1) {
            $ratio = 1;
        }

        return [
            'width' => (int) ($width * $ratio),
            'height' => (int) ($height * $ratio)
        ];
    }

    /**
     * Generate cache key for image
     * 
     * @param string $imagePath
     * @param int $quality
     * @param int $maxWidth
     * @param int $maxHeight
     * @return string
     */
    private static function generateCacheKey($imagePath, $quality, $maxWidth, $maxHeight)
    {
        $fileHash = md5_file($imagePath);
        $params = "q{$quality}_w{$maxWidth}_h{$maxHeight}";
        return "img_cache_{$fileHash}_{$params}";
    }

    /**
     * Get cache directory path
     * 
     * @return string
     */
    private static function getCacheDirectory()
    {
        return storage_path('app/public/converted-images');
    }

    /**
     * Get cached image path
     * 
     * @param string $cacheKey
     * @return string
     */
    private static function getCachedImagePath($cacheKey)
    {
        return self::getCacheDirectory() . '/' . $cacheKey . '.webp';
    }

    /**
     * Get cached image URL
     * 
     * @param string $cacheKey
     * @return string
     */
    private static function getCachedImageUrl($cacheKey)
    {
        return asset('storage/converted-images/' . $cacheKey . '.webp');
    }

    /**
     * Store cache metadata
     * 
     * @param string $cacheKey
     * @param string $filePath
     */
    private static function storeCacheMetadata($cacheKey, $filePath)
    {
        $metadata = [
            'created_at' => now()->timestamp,
            'file_size' => filesize($filePath),
            'file_path' => $filePath
        ];

        Cache::put("image_cache_meta_{$cacheKey}", $metadata, self::CACHE_DURATION);
    }

    /**
     * Get cached image metadata
     * 
     * @param string $cacheKey
     * @return array|null
     */
    public static function getCacheMetadata($cacheKey)
    {
        return Cache::get("image_cache_meta_{$cacheKey}");
    }

    /**
     * Clear image cache
     * 
     * @param string|null $cacheKey Specific cache key or null for all
     * @return bool
     */
    public static function clearCache($cacheKey = null)
    {
        try {
            if ($cacheKey) {
                // Clear specific cache
                $filePath = self::getCachedImagePath($cacheKey);
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                Cache::forget("image_cache_meta_{$cacheKey}");
            } else {
                // Clear all cache
                $cacheDir = self::getCacheDirectory();
                if (is_dir($cacheDir)) {
                    $files = glob($cacheDir . '/*.webp');
                    foreach ($files as $file) {
                        unlink($file);
                    }
                }
                
                // Clear cache metadata
                $keys = Cache::get('image_cache_keys', []);
                foreach ($keys as $key) {
                    Cache::forget("image_cache_meta_{$key}");
                }
                Cache::forget('image_cache_keys');
            }
            
            return true;
        } catch (\Exception $e) {
            \Log::error('Cache clear error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get cache statistics
     * 
     * @return array
     */
    public static function getCacheStats()
    {
        $cacheDir = self::getCacheDirectory();
        $totalFiles = 0;
        $totalSize = 0;

        if (is_dir($cacheDir)) {
            $files = glob($cacheDir . '/*.webp');
            $totalFiles = count($files);
            foreach ($files as $file) {
                $totalSize += filesize($file);
            }
        }

        return [
            'total_files' => $totalFiles,
            'total_size' => $totalSize,
            'total_size_mb' => round($totalSize / 1024 / 1024, 2),
            'cache_directory' => $cacheDir
        ];
    }

    /**
     * Optimize existing image without conversion (for when WebP is not supported)
     * 
     * @param string $imagePath
     * @param int $quality
     * @param int $maxWidth
     * @param int $maxHeight
     * @return string|false
     */
    public static function optimizeImage($imagePath, $quality = 85, $maxWidth = self::DEFAULT_MAX_WIDTH, $maxHeight = self::DEFAULT_MAX_HEIGHT)
    {
        try {
            if (empty($imagePath) || !file_exists($imagePath)) {
                return false;
            }

            $fileInfo = pathinfo($imagePath);
            $extension = strtolower($fileInfo['extension']);
            
            if (!in_array($extension, self::SUPPORTED_FORMATS)) {
                return false;
            }

            $cacheKey = self::generateCacheKey($imagePath, $quality, $maxWidth, $maxHeight) . '_opt';
            $cachedPath = self::getCachedImagePath($cacheKey);
            
            if (file_exists($cachedPath)) {
                return self::getCachedImageUrl($cacheKey);
            }

            $imageInfo = getimagesize($imagePath);
            if (!$imageInfo) {
                return false;
            }

            $sourceImage = self::createImageResource($imagePath, $imageInfo['mime']);
            if (!$sourceImage) {
                return false;
            }

            $newDimensions = self::calculateDimensions($imageInfo[0], $imageInfo[1], $maxWidth, $maxHeight);
            $newImage = imagecreatetruecolor($newDimensions['width'], $newDimensions['height']);

            // Preserve transparency
            if ($imageInfo['mime'] === 'image/png') {
                imagealphablending($newImage, false);
                imagesavealpha($newImage, true);
                $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
                imagefill($newImage, 0, 0, $transparent);
            }

            imagecopyresampled(
                $newImage, $sourceImage,
                0, 0, 0, 0,
                $newDimensions['width'], $newDimensions['height'],
                $imageInfo[0], $imageInfo[1]
            );

            $cacheDir = self::getCacheDirectory();
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0755, true);
            }

            $success = false;
            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    $success = imagejpeg($newImage, $cachedPath, $quality);
                    break;
                case 'png':
                    $success = imagepng($newImage, $cachedPath, round((100 - $quality) / 10));
                    break;
                case 'gif':
                    $success = imagegif($newImage, $cachedPath);
                    break;
            }

            imagedestroy($sourceImage);
            imagedestroy($newImage);

            if ($success) {
                self::storeCacheMetadata($cacheKey, $cachedPath);
                return self::getCachedImageUrl($cacheKey);
            }

            return false;

        } catch (\Exception $e) {
            \Log::error('Image optimization error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if WebP is supported by the server
     * 
     * @return bool
     */
    public static function isWebPSupported()
    {
        return function_exists('imagewebp');
    }

    /**
     * Convert image to WebP without resizing (keep original dimensions)
     * 
     * @param string $imagePath Original image path
     * @param int $quality WebP quality (1-100)
     * @return string|false Compressed image URL or false on failure
     */
    public static function convertToWebP($imagePath, $quality = self::DEFAULT_WEBP_QUALITY)
    {
        return self::compressAndCache($imagePath, $quality, 0, 0);
    }

    /**
     * Get image info
     * 
     * @param string $imagePath
     * @return array|false
     */
    public static function getImageInfo($imagePath)
    {
        if (!file_exists($imagePath)) {
            return false;
        }

        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) {
            return false;
        }

        return [
            'width' => $imageInfo[0],
            'height' => $imageInfo[1],
            'mime_type' => $imageInfo['mime'],
            'file_size' => filesize($imagePath),
            'file_size_mb' => round(filesize($imagePath) / 1024 / 1024, 2),
            'extension' => strtolower(pathinfo($imagePath, PATHINFO_EXTENSION))
        ];
    }
}
