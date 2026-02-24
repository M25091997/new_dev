<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CacheService
{
    // Cache durations in seconds
    const CACHE_DURATION_SHORT = 300; // 5 minutes
    const CACHE_DURATION_MEDIUM = 600; // 10 minutes
    const CACHE_DURATION_LONG = 3600; // 1 hour
    const CACHE_DURATION_VERY_LONG = 86400; // 24 hours

    /**
     * Get cache duration from config
     */
    public static function getCacheDuration($type)
    {
        return config("api-cache.durations.{$type}", self::CACHE_DURATION_SHORT);
    }

    /**
     * Check if caching is enabled
     */
    public static function isEnabled()
    {
        return config('api-cache.enabled', true);
    }

    /**
     * Generate cache key for products
     */
    public static function getProductsCacheKey($request)
    {
        // Get all request parameters that could affect the result
        $params = [
            'user_id' => $request->user('api-customers') ? $request->user('api-customers')->id : 0,
            'latitude' => $request->latitude ?? 0,
            'longitude' => $request->longitude ?? 0,
            'limit' => $request->limit ?? 10,
            'offset' => $request->offset ?? 0,
            'sort' => $request->sort ?? 'row_order',
            'order' => $request->order ?? 'asc',
            'category_id' => $request->category_id ?? 0,
            'brand_id' => $request->brand_id ?? 0,
            'seller_id' => $request->seller_id ?? 0,
            'seller_slug' => $request->seller_slug ?? '',
            'slug' => $request->slug ?? '',
            'search' => $request->search ?? '',
            'section_id' => $request->section_id ?? 0,
            'country_id' => $request->country_id ?? 0,
            'min_price' => $request->min_price ?? 0,
            'max_price' => $request->max_price ?? 0,
            'brand_ids' => $request->brand_ids ?? '',
            'sizes' => $request->sizes ?? '',
            'unit_ids' => $request->unit_ids ?? '',
            'category_ids' => $request->category_ids ?? '',
            'tag_names' => $request->tag_names ?? '',
            'tag_slug' => $request->tag_slug ?? '',
        ];
        
        // Create a hash of all parameters to ensure unique cache key
        $paramString = json_encode($params);
        return "products_" . md5($paramString);
    }

    /**
     * Generate cache key for categories
     */
    public static function getCategoriesCacheKey($request)
    {
        // Get all request parameters that could affect the result
        $params = [
            'category_id' => $request->get('category_id', 0),
            'slug' => $request->get('slug', ''),
            'latitude' => $request->get('latitude', 0),
            'longitude' => $request->get('longitude', 0),
            'limit' => $request->get('limit', 0),
            'offset' => $request->get('offset', 0),
            'user_id' => $request->user('api-customers') ? $request->user('api-customers')->id : 0,
        ];
        
        // Create a hash of all parameters to ensure unique cache key
        $paramString = json_encode($params);
        return "categories_" . md5($paramString);
    }

    /**
     * Generate cache key for cart
     */
    public static function getCartCacheKey($request)
    {
        // Get all request parameters that could affect the result
        $params = [
            'user_id' => $request->user('api-customers') ? $request->user('api-customers')->id : 0,
            'latitude' => $request->latitude ?? 0,
            'longitude' => $request->longitude ?? 0,
            'variant_ids' => $request->variant_ids ?? '',
            'limit' => $request->limit ?? 10,
            'offset' => $request->offset ?? 0,
        ];
        
        // Create a hash of all parameters to ensure unique cache key
        $paramString = json_encode($params);
        return "cart_" . md5($paramString);
    }

    /**
     * Generate cache key for wishlist
     */
    public static function getWishlistCacheKey($request)
    {
        // Get all request parameters that could affect the result
        $params = [
            'user_id' => $request->user('api-customers') ? $request->user('api-customers')->id : 0,
            'variant_id' => $request->variant_id ?? 0,
            'product_variant_id' => $request->product_variant_id ?? 0,
        ];
        
        // Create a hash of all parameters to ensure unique cache key
        $paramString = json_encode($params);
        return "wishlist_" . md5($paramString);
    }

    /**
     * Generate cache key for tags
     */
    public static function getTagsCacheKey($request)
    {
        // Get all request parameters that could affect the result
        $params = [
            'search' => $request->input('search', ''),
            'user_id' => $request->user('api-customers') ? $request->user('api-customers')->id : 0,
        ];
        
        // Create a hash of all parameters to ensure unique cache key
        $paramString = json_encode($params);
        return "tags_" . md5($paramString);
    }

    /**
     * Generate cache key for sellers
     */
    public static function getSellersCacheKey($request)
    {
        // Get all request parameters that could affect the result
        $params = [
            'filterStatus' => $request->input('filterStatus', ''),
            'search' => $request->input('search', ''),
            'sortBy' => $request->input('sortBy', 'id'),
            'sortOrder' => $request->input('sortOrder', 'desc'),
            'page' => $request->input('page', 1),
            'perPage' => $request->input('perPage', 10),
            'user_id' => $request->user('api-customers') ? $request->user('api-customers')->id : 0,
        ];
        
        // Create a hash of all parameters to ensure unique cache key
        $paramString = json_encode($params);
        return "sellers_" . md5($paramString);
    }

    /**
     * Clear cache for specific user
     */
    public static function clearUserCache($user_id)
    {
        $patterns = [
            "products_{$user_id}_*",
            "cart_{$user_id}_*",
            "wishlist_{$user_id}_*"
        ];
        
        foreach ($patterns as $pattern) {
            self::clearCacheByPattern($pattern);
        }
    }

    /**
     * Clear all cache when database changes occur
     */
    public static function clearAllCache()
    {
        try {
            Cache::flush();
            Log::info('All cache cleared due to database changes');
        } catch (\Exception $e) {
            Log::error('Cache clear all error: ' . $e->getMessage());
        }
    }

    /**
     * Clear specific cache types
     */
    public static function clearCacheByType($type)
    {
        try {
            // For sellers, use a more direct approach with Cache::forget()
            if ($type === 'sellers') {
                self::clearSellersCache();
                Log::info("Cache cleared for type: {$type}");
                return;
            }
            
            $patterns = [
                'products' => 'products_*',
                'categories' => 'categories_*',
                'cart' => 'cart_*',
                'wishlist' => 'wishlist_*',
                'tags' => 'tags_*',
            ];

            if (isset($patterns[$type])) {
                self::clearCacheByPattern($patterns[$type]);
                Log::info("Cache cleared for type: {$type}");
            }
        } catch (\Exception $e) {
            Log::error('Cache clear by type error: ' . $e->getMessage());
        }
    }
    
    /**
     * Clear sellers cache using direct Cache::forget() approach
     */
    private static function clearSellersCache()
    {
        try {
            if (Cache::getStore() instanceof \Illuminate\Cache\FileStore) {
                // For file cache, scan all files and check content
                $cachePath = storage_path('framework/cache/data');
                if (!is_dir($cachePath)) {
                    Log::warning("Cache path does not exist: {$cachePath}");
                    return;
                }
                
                $clearedCount = 0;
                $keysToForget = [];
                
                // Get all files recursively
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($cachePath, \RecursiveDirectoryIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::SELF_FIRST
                );
                
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        try {
                            $filePath = $file->getPathname();
                            $content = @file_get_contents($filePath);
                            
                            if ($content !== false) {
                                // Check if content contains "sellers_" (the cache key prefix)
                                if (strpos($content, 'sellers_') !== false) {
                                    // Try to extract the actual cache key from content
                                    // Pattern: sellers_ followed by 32 hex characters (MD5)
                                    if (preg_match('/sellers_[a-f0-9]{32}/i', $content, $matches)) {
                                        $foundKey = $matches[0];
                                        $keysToForget[] = $foundKey;
                                        // Also try to forget using Cache::forget()
                                        Cache::forget($foundKey);
                                    }
                                    
                                    // Delete the file since we found sellers_ in content
                                    @unlink($filePath);
                                    $clearedCount++;
                                }
                            }
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                }
                
                if (count($keysToForget) > 0) {
                    Log::info("Found and forgot " . count($keysToForget) . " sellers cache keys");
                }
                Log::info("Cleared {$clearedCount} sellers cache files");
            } else {
                // For Redis/Memcached, try tags or flush
                try {
                    if (method_exists(Cache::getStore(), 'tags')) {
                        Cache::tags(['sellers'])->flush();
                        Log::info("Cleared sellers cache using tags");
                    } else {
                        Cache::flush();
                        Log::info("Flushed all cache (tags not available)");
                    }
                } catch (\Exception $e) {
                    Cache::flush();
                    Log::warning("Cache flush error, flushed all: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error('Clear sellers cache error: ' . $e->getMessage());
        }
    }

    /**
     * Clear cache by pattern
     */
    public static function clearCacheByPattern($pattern)
    {
        try {
            if (Cache::getStore() instanceof \Illuminate\Cache\FileStore) {
                // For file cache, we need to clear manually
                $cachePath = storage_path('framework/cache/data');
                if (!is_dir($cachePath)) {
                    Log::warning("Cache path does not exist: {$cachePath}");
                    return;
                }
                
                $clearedCount = 0;
                $prefix = str_replace('_*', '', $pattern); // Extract prefix (e.g., "sellers" from "sellers_*")
                
                // Get all files recursively
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($cachePath, \RecursiveDirectoryIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::SELF_FIRST
                );
                
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        try {
                            $filePath = $file->getPathname();
                            $content = @file_get_contents($filePath);
                            
                            if ($content !== false) {
                                // Laravel file cache stores data as: expiration|data
                                // The data part contains serialized value which may include the key
                                // Try multiple approaches to find the cache key
                                $shouldDelete = false;
                                
                                // Method 1: Check if content contains the prefix string
                                // Laravel serializes the data, so "sellers_" might be in the serialized string
                                if (strpos($content, $prefix . '_') !== false) {
                                    $shouldDelete = true;
                                } else {
                                    // Method 2: Try to unserialize and check the value
                                    // Laravel cache format: expiration|serialized_data
                                    $parts = explode('|', $content, 2);
                                    if (count($parts) == 2) {
                                        $serializedData = $parts[1];
                                        $unserialized = @unserialize($serializedData);
                                        
                                        // Check if unserialized data contains the key or prefix
                                        if ($unserialized !== false) {
                                            $dataString = is_string($unserialized) ? $unserialized : serialize($unserialized);
                                            if (strpos($dataString, $prefix . '_') !== false) {
                                                $shouldDelete = true;
                                            }
                                        }
                                    }
                                    
                                    // Method 3: Try to use Cache::forget() with the file's hash
                                    // Get the filename (which is the hashed key)
                                    $filename = basename($filePath);
                                    // Try to forget using the filename as key (Laravel uses hash of key as filename)
                                    try {
                                        // For file cache, we can try to use the actual key if we can reverse it
                                        // But since we can't, we'll rely on content matching
                                    } catch (\Exception $e) {
                                        // Ignore
                                    }
                                }
                                
                                if ($shouldDelete) {
                                    @unlink($filePath);
                                    $clearedCount++;
                                }
                            }
                        } catch (\Exception $e) {
                            // Skip files that can't be read or deleted
                            continue;
                        }
                    }
                }
                
                Log::info("Cleared {$clearedCount} cache files matching pattern: {$pattern}");
            } else {
                // For Redis/Memcached, try to use cache tags or flush
                try {
                    // Try to use cache tags if available (Redis supports tags)
                    if (method_exists(Cache::getStore(), 'tags')) {
                        $tag = str_replace('_*', '', $pattern); // Extract tag from pattern
                        Cache::tags([$tag])->flush();
                        Log::info("Cache cleared using tags for: {$tag}");
                    } else {
                        // For Memcached or other stores without tags, we need to flush all
                        // This is less ideal but necessary
                        Log::warning("Cache tags not available, flushing all cache for pattern: {$pattern}");
                        Cache::flush();
                    }
                } catch (\Exception $e) {
                    // If tags fail, try flushing all
                    Log::warning("Cache tag clear failed, flushing all cache: " . $e->getMessage());
                    Cache::flush();
                }
            }
        } catch (\Exception $e) {
            Log::error('Cache clear error: ' . $e->getMessage());
        }
    }

    /**
     * Remember with error handling
     */
    public static function remember($key, $duration, $callback)
    {
        try {
            return Cache::remember($key, $duration, $callback);
        } catch (\Exception $e) {
            Log::error('Cache error for key ' . $key . ': ' . $e->getMessage());
            return $callback();
        }
    }

    /**
     * Put with error handling
     */
    public static function put($key, $value, $duration)
    {
        try {
            return Cache::put($key, $value, $duration);
        } catch (\Exception $e) {
            Log::error('Cache put error for key ' . $key . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get with error handling
     */
    public static function get($key, $default = null)
    {
        try {
            return Cache::get($key, $default);
        } catch (\Exception $e) {
            Log::error('Cache get error for key ' . $key . ': ' . $e->getMessage());
            return $default;
        }
    }

    /**
     * Has with error handling
     */
    public static function has($key)
    {
        try {
            return Cache::has($key);
        } catch (\Exception $e) {
            Log::error('Cache has error for key ' . $key . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get cache statistics
     */
    public static function getCacheStats()
    {
        try {
            $stats = [
                'total_keys' => 0,
                'memory_usage' => 0,
                'hit_rate' => 0
            ];

            // This is a basic implementation
            // For Redis/Memcached, you can get more detailed stats
            if (Cache::getStore() instanceof \Illuminate\Cache\FileStore) {
                $cachePath = storage_path('framework/cache/data');
                if (is_dir($cachePath)) {
                    $files = glob($cachePath . '/*');
                    $stats['total_keys'] = count($files);
                }
            }

            return $stats;
        } catch (\Exception $e) {
            Log::error('Cache stats error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get cache key with database version to automatically invalidate on DB changes
     */
    public static function getCacheKeyWithVersion($baseKey, $table = null)
    {
        try {
            // Get database version from cache or create one
            $dbVersion = Cache::remember('db_version', 3600, function () use ($table) {
                if ($table) {
                    // Get table-specific version based on last update
                    $lastUpdate = \DB::table($table)->max('updated_at');
                    return $lastUpdate ? $lastUpdate->timestamp : time();
                }
                return time();
            });
            
            return $baseKey . '_v' . $dbVersion;
        } catch (\Exception $e) {
            Log::error('Cache key version error: ' . $e->getMessage());
            return $baseKey . '_v' . time();
        }
    }

    /**
     * Invalidate cache when specific table changes
     */
    public static function invalidateTableCache($table)
    {
        try {
            // Clear database version cache to force new cache keys
            Cache::forget('db_version');
            
            // Clear specific table-related cache
            switch ($table) {
                case 'products':
                case 'product_variants':
                    self::clearCacheByType('products');
                    break;
                case 'categories':
                    self::clearCacheByType('categories');
                    break;
                case 'cart':
                    self::clearCacheByType('cart');
                    break;
                case 'favorites':
                    self::clearCacheByType('wishlist');
                    break;
                case 'tags':
                    self::clearCacheByType('tags');
                    break;
                case 'sellers':
                case 'seller_commissions':
                case 'seller_wallet_transactions':
                case 'admins':
                    self::clearCacheByType('sellers');
                    break;
                default:
                    // Clear all cache for unknown tables
                    self::clearAllCache();
                    break;
            }
            
            Log::info("Cache invalidated for table: {$table}");
        } catch (\Exception $e) {
            Log::error('Cache invalidation error: ' . $e->getMessage());
        }
    }
}
