<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Helpers\ImageCompressorHelper;

class ImageCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'image:cache {action=stats : Action to perform (stats, clear, clear-all)} {--key= : Specific cache key to clear}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage image cache (stats, clear, clear-all)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $action = $this->argument('action');
        $cacheKey = $this->option('key');

        switch ($action) {
            case 'stats':
                $this->showStats();
                break;
                
            case 'clear':
                $this->clearCache($cacheKey);
                break;
                
            case 'clear-all':
                $this->clearAllCache();
                break;
                
            default:
                $this->error("Unknown action: {$action}");
                $this->info("Available actions: stats, clear, clear-all");
                return 1;
        }

        return 0;
    }

    /**
     * Show cache statistics
     */
    private function showStats()
    {
        $this->info('Image Cache Statistics:');
        $this->line('');

        $stats = ImageCompressorHelper::getCacheStats();
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Files', $stats['total_files']],
                ['Total Size', $stats['total_size_mb'] . ' MB'],
                ['Cache Directory', $stats['cache_directory']],
                ['WebP Support', ImageCompressorHelper::isWebPSupported() ? 'Yes' : 'No'],
            ]
        );
    }

    /**
     * Clear specific cache
     */
    private function clearCache($cacheKey)
    {
        if (!$cacheKey) {
            $this->error('Please provide a cache key using --key option');
            return;
        }

        $this->info("Clearing cache for key: {$cacheKey}");
        
        if (ImageCompressorHelper::clearCache($cacheKey)) {
            $this->info('Cache cleared successfully!');
        } else {
            $this->error('Failed to clear cache');
        }
    }

    /**
     * Clear all cache
     */
    private function clearAllCache()
    {
        if ($this->confirm('Are you sure you want to clear all image cache?')) {
            $this->info('Clearing all image cache...');
            
            if (ImageCompressorHelper::clearCache()) {
                $this->info('All cache cleared successfully!');
            } else {
                $this->error('Failed to clear cache');
            }
        } else {
            $this->info('Operation cancelled.');
        }
    }
}
