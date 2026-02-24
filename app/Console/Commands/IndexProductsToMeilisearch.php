<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MeilisearchService;
use App\Models\Product;
use App\Models\Seller;

class IndexProductsToMeilisearch extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meilisearch:index-products 
                            {--force : Force reindex even if Meilisearch is disabled}
                            {--product-id= : Index a specific product by ID}
                            {--batch-size=100 : Number of products to index per batch}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Index products to Meilisearch (all products or specific product)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $meilisearch = app(MeilisearchService::class);
        
        if (!$meilisearch->isEnabled() && !$this->option('force')) {
            $this->error('Meilisearch is not enabled. Set MEILISEARCH_ENABLED=true in .env or use --force flag.');
            return 1;
        }

        $productId = $this->option('product-id');
        
        // Index single product if ID is provided
        if ($productId) {
            return $this->indexSingleProduct($meilisearch, $productId);
        }

        // Index all products
        $batchSize = (int) $this->option('batch-size');
        $this->info('Starting product indexing...');
        $this->info("Indexing products to Meilisearch (batch size: {$batchSize}, geo location is taken from seller relationship)...");
        
        // Check how many products will be indexed
        $productCount = Product::where('is_approved', 1)
            ->where('status', 1)
            ->whereHas('seller', function($query) {
                $query->where('status', Seller::$statusActive);
            })
            ->count();
        
        $this->info("Found {$productCount} products to index");
        
        if ($productCount == 0) {
            $this->warn('No products found to index. Products must be:');
            $this->line('  - is_approved = 1');
            $this->line('  - status = 1');
            $this->line('  - Have an active seller (status = 1)');
            return 1;
        }
        
        $result = $meilisearch->reindexAll($batchSize);

        if ($result) {
            // Wait longer for Meilisearch to process all documents
            // Meilisearch processes documents asynchronously, so we need to wait
            $this->info('Waiting for Meilisearch to process documents...');
            sleep(5);
            
            $stats = $meilisearch->getStats();
            if ($stats) {
                $this->info('Indexing completed successfully!');
                // Meilisearch stats structure may vary, try different possible keys
                $docCount = $stats['numberOfDocuments'] ?? $stats['number_of_documents'] ?? $stats['numberOfDocuments'] ?? null;
                if ($docCount !== null) {
                    $this->info('Total documents in index: ' . $docCount);
                } else {
                    $this->info('Indexing completed successfully!');
                    $this->line('Stats: ' . json_encode($stats, JSON_PRETTY_PRINT));
                }
            } else {
                $this->info('Indexing completed successfully! (Stats unavailable)');
            }
            $this->info('Check logs for detailed indexing information: storage/logs/laravel.log');
            return 0;
        } else {
            $this->error('Indexing failed. Check logs for details: storage/logs/laravel.log');
            return 1;
        }
    }

    /**
     * Index a single product
     */
    protected function indexSingleProduct($meilisearch, $productId)
    {
        $this->info("Indexing product ID: {$productId}...");
        
        $product = Product::with(['seller', 'category', 'brand', 'variants', 'tax'])->find($productId);
        
        if (!$product) {
            $this->error("Product with ID {$productId} not found.");
            return 1;
        }

        if ($product->is_approved != 1 || $product->status != 1) {
            $this->warn("Product {$productId} is not approved or not active. Indexing anyway due to --force flag.");
        }

        $result = $meilisearch->indexProduct($product);

        if ($result) {
            $this->info("Product {$productId} indexed successfully!");
            return 0;
        } else {
            $this->error("Failed to index product {$productId}. Check logs for details.");
            return 1;
        }
    }
}

