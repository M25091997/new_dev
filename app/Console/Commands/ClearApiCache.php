<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\CacheService;

class ClearApiCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'api:clear-cache {--type=all : Type of cache to clear (all, products, categories, cart, wishlist)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear API cache for better performance';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $type = $this->option('type');
        
        try {
            switch ($type) {
                case 'products':
                    $this->clearProductsCache();
                    break;
                case 'categories':
                    $this->clearCategoriesCache();
                    break;
                case 'cart':
                    $this->clearCartCache();
                    break;
                case 'wishlist':
                    $this->clearWishlistCache();
                    break;
                case 'all':
                default:
                    $this->clearAllCache();
                    break;
            }
            
            $this->info("API cache cleared successfully for type: {$type}");
            return 0;
        } catch (\Exception $e) {
            $this->error("Error clearing cache: " . $e->getMessage());
            Log::error('Cache clear command error: ' . $e->getMessage());
            return 1;
        }
    }

    private function clearProductsCache()
    {
        $this->info('Clearing products cache...');
        CacheService::clearCacheByType('products');
    }

    private function clearCategoriesCache()
    {
        $this->info('Clearing categories cache...');
        CacheService::clearCacheByType('categories');
    }

    private function clearCartCache()
    {
        $this->info('Clearing cart cache...');
        CacheService::clearCacheByType('cart');
    }

    private function clearWishlistCache()
    {
        $this->info('Clearing wishlist cache...');
        CacheService::clearCacheByType('wishlist');
    }

    private function clearAllCache()
    {
        $this->info('Clearing all API cache...');
        CacheService::clearAllCache();
    }

    private function clearCacheByPattern($pattern)
    {
        if (Cache::getStore() instanceof \Illuminate\Cache\FileStore) {
            // For file cache, we need to clear manually
            $cachePath = storage_path('framework/cache/data');
            if (is_dir($cachePath)) {
                $files = glob($cachePath . '/*');
                $clearedCount = 0;
                foreach ($files as $file) {
                    if (is_file($file)) {
                        $cacheKey = basename($file);
                        if (fnmatch($pattern, $cacheKey)) {
                            unlink($file);
                            $clearedCount++;
                        }
                    }
                }
                $this->info("Cleared {$clearedCount} cache files matching pattern: {$pattern}");
            }
        } else {
            // For Redis/Memcached, we can use tags if available
            Cache::flush();
            $this->info("Cache flushed for pattern: {$pattern}");
        }
    }
}
