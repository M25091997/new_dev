<?php

namespace App\Services;

use Meilisearch\Client;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MeilisearchService
{
    protected $client;
    protected $indexName;
    protected $enabled;

    public function __construct()
    {
        $this->enabled = env('MEILISEARCH_ENABLED', false);
        $this->indexName = env('MEILISEARCH_INDEX_NAME', 'products');
        
        if ($this->enabled) {
            $host = env('MEILISEARCH_HOST', 'http://127.0.0.1:7700');
            $apiKey = env('MEILISEARCH_KEY', '');
            
            try {
                $this->client = new Client($host, $apiKey);
            } catch (\Exception $e) {
                Log::error('Meilisearch client initialization failed: ' . $e->getMessage());
                $this->enabled = false;
            }
        }
    }

    /**
     * Check if Meilisearch is enabled
     */
    public function isEnabled()
    {
        return $this->enabled && $this->client !== null;
    }

    /**
     * Get or create the products index
     */
    public function getIndex()
    {
        if (!$this->isEnabled()) {
            return null;
        }

        try {
            // Try to get existing index first
            $index = $this->client->index($this->indexName);
            
            // Check if index exists and has primary key set
            try {
                $settings = $index->getSettings();
                if (!isset($settings['primaryKey']) || empty($settings['primaryKey'])) {
                    // Update primary key
                    $index->updateSettings(['primaryKey' => 'id']);
                    Log::info('Updated Meilisearch index primary key to: id');
                }
            } catch (\Exception $e) {
                // Index might not exist, create it with primary key
                try {
                    $this->client->createIndex($this->indexName, ['primaryKey' => 'id']);
                    Log::info('Created Meilisearch index with primary key: id');
                    $index = $this->client->index($this->indexName);
                } catch (\Exception $e2) {
                    Log::error('Failed to create index: ' . $e2->getMessage());
                    throw $e2;
                }
            }
            
            // Configure index settings
            $this->configureIndex($index);
            
            return $index;
        } catch (\Exception $e) {
            Log::error('Meilisearch index error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Configure index settings for products
     */
    protected function configureIndex($index)
    {
        try {
            // Set searchable attributes
            // Order matters: earlier attributes have higher priority in search
            // Products matching in 'name' will rank higher than those matching only in 'description'
            $index->updateSearchableAttributes([
                'name',              // Highest priority - exact product name matches
                'slug',              // Second priority - product slug matches
                'description',      // Third priority - description matches
                'manufacturer',      // Fourth priority
                'brand_name',        // Fifth priority
                'category_name',     // Sixth priority
                'seller_name',       // Lower priority
                'seller_store_name'  // Lowest priority
            ]);

            // Set filterable attributes
            $index->updateFilterableAttributes([
                'id',
                'seller_id',
                'category_id',
                'brand_id',
                'is_approved',
                'status',
                'seller_status',
                'min_price',
                'max_price',
                'min_discounted_price',
                'has_variants',
                'tax_id',
                '_geo' // Required for geo-location search
            ]);

            // Set sortable attributes
            $index->updateSortableAttributes([
                'id',
                'name',
                'created_at',
                'min_price',
                'min_discounted_price'
            ]);

            // Set ranking rules - prioritize exact matches and relevance
            // Note: 'sort' rule is applied last, so relevance is considered first
            // This means when you sort by price, results are first ranked by relevance,
            // then sorted by price within each relevance group
            $index->updateRankingRules([
                'words',        // Number of matching words
                'typo',         // Typo tolerance  
                'proximity',    // Word proximity
                'attribute',    // Attribute priority (name > description > others)
                'exactness',    // Exact matches first
                'sort'          // Custom sort comes last (so relevance is prioritized)
            ]);
        } catch (\Exception $e) {
            Log::warning('Meilisearch index configuration failed: ' . $e->getMessage());
        }
    }

    /**
     * Index a single product
     */
    public function indexProduct(Product $product)
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $index = $this->getIndex();
            if (!$index) {
                Log::error('Meilisearch index not available for product ' . $product->id);
                return false;
            }

            $document = $this->prepareProductDocument($product);
            
            // Ensure product has required data
            if (empty($document['id'])) {
                Log::error('Product document missing ID: ' . $product->id);
                return false;
            }
            
            $response = $index->addDocuments([$document], 'id');
            Log::info('Indexed product ' . $product->id . ' to Meilisearch');
            
            return true;
        } catch (\Exception $e) {
            Log::error('Meilisearch indexing failed for product ' . $product->id . ': ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Index multiple products
     */
    public function indexProducts($products, $batchSize = 100)
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $index = $this->getIndex();
            if (!$index) {
                Log::error('Meilisearch index not available');
                return false;
            }

            $totalIndexed = 0;
            $documents = [];
            $productCount = $products->count();
            $taskUids = [];
            
            Log::info("Starting to index {$productCount} products to Meilisearch");

            foreach ($products as $product) {
                try {
                    $document = $this->prepareProductDocument($product);
                    $documents[] = $document;
                    
                    if (count($documents) >= $batchSize) {
                        try {
                            // Specify primary key when adding documents (second parameter is primaryKey as string)
                            $task = $index->addDocuments($documents, 'id');
                            $totalIndexed += count($documents);
                            
                            // Log task response for debugging
                            if (is_array($task)) {
                                Log::debug('Meilisearch task response: ' . json_encode($task));
                                $taskUid = $task['taskUid'] ?? $task['uid'] ?? null;
                            } elseif (is_object($task)) {
                                $taskArray = json_decode(json_encode($task), true);
                                Log::debug('Meilisearch task response: ' . json_encode($taskArray));
                                $taskUid = $taskArray['taskUid'] ?? $taskArray['uid'] ?? null;
                            } else {
                                $taskUid = null;
                            }
                            
                            if ($taskUid) {
                                $taskUids[] = $taskUid;
                            } else {
                                Log::warning('No task UID returned from addDocuments. Response: ' . json_encode($task));
                            }
                            
                            Log::info("Indexed batch of " . count($documents) . " products. Total: {$totalIndexed}");
                            $documents = [];
                        } catch (\Exception $e) {
                            Log::error('Error adding batch to Meilisearch: ' . $e->getMessage());
                            Log::error('Error trace: ' . $e->getTraceAsString());
                            Log::error('Sample document from failed batch: ' . json_encode($documents[0] ?? []));
                            $documents = [];
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Error preparing document for product ' . $product->id . ': ' . $e->getMessage());
                    continue;
                }
            }

            // Index remaining documents
            if (count($documents) > 0) {
                try {
                    // Specify primary key when adding documents (second parameter is primaryKey as string)
                    $task = $index->addDocuments($documents, 'id');
                    $totalIndexed += count($documents);
                    
                    // Extract task UID
                    $taskUid = null;
                    if (is_array($task)) {
                        $taskUid = $task['taskUid'] ?? $task['uid'] ?? null;
                    } elseif (is_object($task) && isset($task->taskUid)) {
                        $taskUid = $task->taskUid;
                    }
                    
                    if ($taskUid) {
                        $taskUids[] = $taskUid;
                    }
                    
                    Log::info("Indexed final batch of " . count($documents) . " products. Total: {$totalIndexed}");
                } catch (\Exception $e) {
                    Log::error('Error indexing final batch: ' . $e->getMessage());
                }
            }

            Log::info("Completed indexing. Total products processed: {$totalIndexed} out of {$productCount}");
            
            // Wait for indexing to complete by polling stats
            // This is more efficient than waiting for individual tasks
            $maxWaitTime = 300; // 5 minutes max wait
            $waitInterval = 2; // Check every 2 seconds
            $waited = 0;
            
            Log::info("Waiting for Meilisearch to finish indexing...");
            while ($waited < $maxWaitTime) {
                try {
                    $stats = $index->stats();
                    if (is_object($stats)) {
                        $stats = json_decode(json_encode($stats), true);
                    }
                    
                    $isIndexing = $stats['isIndexing'] ?? false;
                    if (!$isIndexing) {
                        $docCount = $stats['numberOfDocuments'] ?? 0;
                        Log::info("Indexing completed! Total documents in index: {$docCount}");
                        break;
                    }
                    
                    // Show progress every 10 seconds
                    if ($waited % 10 == 0 && $waited > 0) {
                        Log::info("Still indexing... (waited {$waited}s)");
                    }
                    
                    sleep($waitInterval);
                    $waited += $waitInterval;
                } catch (\Exception $e) {
                    Log::warning('Error checking indexing status: ' . $e->getMessage());
                    break;
                }
            }
            
            if ($waited >= $maxWaitTime) {
                Log::warning("Indexing timeout reached. Documents may still be processing.");
            }

            return true;
        } catch (\Exception $e) {
            Log::error('Meilisearch batch indexing failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Prepare product document for indexing
     */
    protected function prepareProductDocument(Product $product)
    {
        // Ensure relationships are loaded if not already
        if (!$product->relationLoaded('seller')) {
            $product->load('seller');
        }
        if (!$product->relationLoaded('category')) {
            $product->load('category');
        }
        if (!$product->relationLoaded('brand')) {
            $product->load('brand');
        }
        if (!$product->relationLoaded('variants')) {
            $product->load('variants');
        }
        if (!$product->relationLoaded('tax')) {
            $product->load('tax');
        }
        
        $seller = $product->seller;
        $category = $product->category;
        $brand = $product->brand;
        $tax = $product->tax;
        $variants = $product->variants;

        // Get seller location for geo search
        $geoLocation = null;
        if ($seller && $seller->latitude && $seller->longitude) {
            $geoLocation = [
                'lat' => (float) $seller->latitude,
                'lng' => (float) $seller->longitude
            ];
        }

        // Get price information from variants
        $minPrice = null;
        $maxPrice = null;
        $minDiscountedPrice = null;
        $hasVariants = false;
        
        if ($variants && $variants->count() > 0) {
            $hasVariants = true;
            $prices = [];
            $discountedPrices = [];
            
            foreach ($variants as $variant) {
                if ($variant->status == 1) { // Only active variants
                    $price = (float) ($variant->price ?? 0);
                    $discountedPrice = (float) ($variant->discounted_price ?? 0);
                    
                    if ($price > 0) {
                        $prices[] = $price;
                    }
                    if ($discountedPrice > 0) {
                        $discountedPrices[] = $discountedPrice;
                    } else if ($price > 0) {
                        $discountedPrices[] = $price; // Use price if no discounted price
                    }
                }
            }
            
            if (!empty($prices)) {
                $minPrice = min($prices);
                $maxPrice = max($prices);
            }
            if (!empty($discountedPrices)) {
                $minDiscountedPrice = min($discountedPrices);
            }
        }

        // Build full image URL
        $imageUrl = '';
        if ($product->image) {
            $imageUrl = asset('storage/' . $product->image);
        }

        // Get tax information
        $taxTitle = '';
        $taxPercentage = '0';
        if ($tax) {
            $taxTitle = $tax->title ?? '';
            $taxPercentage = (string) ($tax->percentage ?? '0');
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug ?? '',
            'description' => $product->description ?? '',
            'manufacturer' => $product->manufacturer ?? '',
            'seller_id' => $product->seller_id,
            'seller_name' => $seller ? $seller->name : '',
            'seller_store_name' => $seller ? ($seller->store_name ?? '') : '',
            'category_id' => $product->category_id,
            'category_name' => $category ? $category->name : '',
            'brand_id' => $product->brand_id,
            'brand_name' => $brand ? $brand->name : '',
            'is_approved' => $product->is_approved,
            'status' => $product->status,
            'seller_status' => $seller ? $seller->status : 0,
            'image' => $product->image ?? '',
            'image_url' => $imageUrl,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'min_discounted_price' => $minDiscountedPrice,
            'has_variants' => $hasVariants,
            'tax_id' => $product->tax_id ?? 0,
            'tax_title' => $taxTitle,
            'tax_percentage' => $taxPercentage,
            'fssai_lic_no' => $product->fssai_lic_no ?? '',
            'seller_fssai_lic_no' => $seller ? ($seller->fssai_lic_no ?? '') : '',
            'created_at' => $product->created_at ? $product->created_at->timestamp : time(),
            '_geo' => $geoLocation
        ];
    }

    /**
     * Delete a product from index
     */
    public function deleteProduct($productId)
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $index = $this->getIndex();
            if (!$index) {
                return false;
            }

            $index->deleteDocument($productId);
            return true;
        } catch (\Exception $e) {
            Log::error('Meilisearch delete failed for product ' . $productId . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Search products
     */
    public function search($query, $options = [])
    {
        if (!$this->isEnabled()) {
            return null;
        }

        try {
            $index = $this->getIndex();
            if (!$index) {
                return null;
            }

            $searchParams = [
                'q' => $query,
                'limit' => $options['limit'] ?? 20,
                'offset' => $options['offset'] ?? 0,
            ];

            // Add filters
            $filters = [];
            if (isset($options['is_approved'])) {
                $filters[] = 'is_approved = ' . ($options['is_approved'] ? '1' : '0');
            }
            if (isset($options['status'])) {
                $filters[] = 'status = ' . ($options['status'] ? '1' : '0');
            }
            if (isset($options['seller_status'])) {
                $filters[] = 'seller_status = ' . ($options['seller_status'] ? '1' : '0');
            }
            if (isset($options['seller_id'])) {
                $filters[] = 'seller_id = ' . $options['seller_id'];
            }
            if (isset($options['category_id'])) {
                $filters[] = 'category_id = ' . $options['category_id'];
            }

            // Add geo location search if provided (must be added to filters)
            if (isset($options['latitude']) && isset($options['longitude'])) {
                $lat = (float) $options['latitude'];
                $lng = (float) $options['longitude'];
                $radius = isset($options['radius']) ? ((float) $options['radius'] * 1000) : 10000; // Convert km to meters, default 10km
                
                // Use _geoRadius filter for geo-location search
                // Format: _geoRadius(lat, lng, radius_in_meters)
                $geoFilter = "_geoRadius({$lat}, {$lng}, {$radius})";
                $filters[] = $geoFilter;
            }

            if (!empty($filters)) {
                $searchParams['filter'] = implode(' AND ', $filters);
            }

            // Add sorting
            if (isset($options['sort'])) {
                // Handle sort format: "field:order" or just "field"
                $sortValue = $options['sort'];
                if (is_string($sortValue) && strpos($sortValue, ':') !== false) {
                    // Already in format "field:order"
                    $searchParams['sort'] = [$sortValue];
                } else {
                    // Just field name, use default order or provided order
                    $order = isset($options['order']) ? strtolower($options['order']) : 'asc';
                    $searchParams['sort'] = [$sortValue . ':' . $order];
                }
            }

            try {
                $results = $index->search($query, $searchParams);
                
                return [
                    'hits' => $results->getHits(),
                    'total' => $results->getEstimatedTotalHits(),
                    'offset' => $results->getOffset(),
                    'limit' => $results->getLimit(),
                ];
            } catch (\Exception $searchError) {
                // If search fails due to geo filter, try without geo filter
                if (isset($options['latitude']) && isset($options['longitude']) && 
                    (strpos($searchError->getMessage(), '_geo') !== false || 
                     strpos($searchError->getMessage(), 'geo') !== false)) {
                    Log::warning('Meilisearch geo search failed, retrying without geo filter: ' . $searchError->getMessage());
                    
                    // Remove geo filter and retry
                    $filtersWithoutGeo = array_filter($filters, function($filter) {
                        return strpos($filter, '_geoRadius') === false;
                    });
                    
                    if (!empty($filtersWithoutGeo)) {
                        $searchParams['filter'] = implode(' AND ', $filtersWithoutGeo);
                    } else {
                        unset($searchParams['filter']);
                    }
                    
                    $results = $index->search($query, $searchParams);
                    
                    return [
                        'hits' => $results->getHits(),
                        'total' => $results->getEstimatedTotalHits(),
                        'offset' => $results->getOffset(),
                        'limit' => $results->getLimit(),
                    ];
                }
                
                // Re-throw if it's not a geo-related error
                throw $searchError;
            }
        } catch (\Exception $e) {
            Log::error('Meilisearch search failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return null;
        }
    }

    /**
     * Reindex all products
     */
    public function reindexAll($batchSize = 100)
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $index = $this->getIndex();
            if (!$index) {
                return false;
            }

            // Delete all documents first
            try {
                $index->deleteAllDocuments();
            } catch (\Exception $e) {
                // Index might be empty, continue
            }

            // Get all approved products with active sellers
            // Load all necessary relationships including variants and tax
            $products = Product::with(['seller', 'category', 'brand', 'variants', 'tax'])
                ->where('is_approved', 1)
                ->where('status', 1)
                ->whereHas('seller', function($query) {
                    $query->where('status', Seller::$statusActive);
                })
                ->get();

            $productCount = $products->count();
            Log::info("Found {$productCount} products to index");

            if ($productCount == 0) {
                Log::warning('No products found to index. Check product criteria.');
                return true; // Return true as there's nothing to index, not an error
            }

            return $this->indexProducts($products, $batchSize);
        } catch (\Exception $e) {
            Log::error('Meilisearch reindex failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get search suggestions (autocomplete)
     */
    public function getSuggestions($query, $options = [])
    {
        if (!$this->isEnabled()) {
            return null;
        }

        try {
            $index = $this->getIndex();
            if (!$index) {
                return null;
            }

            $limit = $options['limit'] ?? 10;
            
            $searchParams = [
                'q' => $query,
                'limit' => $limit,
                'attributesToRetrieve' => [
                    'id',
                    'name',
                    'slug',
                    'image_url',
                    'min_discounted_price',
                    'min_price',
                    'category_name',
                    'seller_store_name'
                ],
            ];

            // Add filters
            $filters = [];
            if (isset($options['is_approved'])) {
                $filters[] = 'is_approved = ' . ($options['is_approved'] ? '1' : '0');
            }
            if (isset($options['status'])) {
                $filters[] = 'status = ' . ($options['status'] ? '1' : '0');
            }
            if (isset($options['seller_status'])) {
                $filters[] = 'seller_status = ' . ($options['seller_status'] ? '1' : '0');
            }

            // Add geo location search if provided (must be added to filters)
            if (isset($options['latitude']) && isset($options['longitude'])) {
                $lat = (float) $options['latitude'];
                $lng = (float) $options['longitude'];
                $radius = isset($options['radius']) ? ((float) $options['radius'] * 1000) : 10000; // Convert km to meters, default 10km
                
                // Use _geoRadius filter for geo-location search
                // Format: _geoRadius(lat, lng, radius_in_meters)
                $geoFilter = "_geoRadius({$lat}, {$lng}, {$radius})";
                $filters[] = $geoFilter;
            }

            if (!empty($filters)) {
                $searchParams['filter'] = implode(' AND ', $filters);
            }

            $results = $index->search($query, $searchParams);
            
            return [
                'hits' => $results->getHits(),
                'total' => $results->getEstimatedTotalHits(),
            ];
        } catch (\Exception $e) {
            Log::error('Meilisearch suggestions failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get index stats
     */
    public function getStats()
    {
        if (!$this->isEnabled()) {
            return null;
        }

        try {
            $index = $this->getIndex();
            if (!$index) {
                return null;
            }

            // Use stats() method - returns array of index statistics
            $stats = $index->stats();
            
            // Ensure we return an array
            if (is_object($stats)) {
                return json_decode(json_encode($stats), true);
            }
            
            return $stats;
        } catch (\Exception $e) {
            Log::error('Meilisearch stats failed: ' . $e->getMessage());
            return null;
        }
    }
}

