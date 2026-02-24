<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Helpers\CommonHelper;
use App\Services\MeilisearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MeilisearchController extends Controller
{
    protected $meilisearch;

    public function __construct(MeilisearchService $meilisearch)
    {
        $this->meilisearch = $meilisearch;
    }

    /**
     * Get Meilisearch status and stats
     */
    public function getStatus(Request $request)
    {
        $enabled = env('MEILISEARCH_ENABLED', false);
        $stats = null;

        if ($this->meilisearch->isEnabled()) {
            $stats = $this->meilisearch->getStats();
        }

        return CommonHelper::responseWithData([
            'enabled' => $enabled,
            'is_connected' => $this->meilisearch->isEnabled(),
            'stats' => $stats,
            'config' => [
                'host' => env('MEILISEARCH_HOST', 'http://127.0.0.1:7700'),
                'index_name' => env('MEILISEARCH_INDEX_NAME', 'products'),
            ]
        ]);
    }

    /**
     * Index all products
     */
    public function indexProducts(Request $request)
    {
        if (!env('MEILISEARCH_ENABLED', false)) {
            return CommonHelper::responseError('Meilisearch is not enabled. Set MEILISEARCH_ENABLED=true in .env');
        }

        try {
            $result = $this->meilisearch->reindexAll();

            if ($result) {
                $stats = $this->meilisearch->getStats();
                return CommonHelper::responseWithData([
                    'success' => true,
                    'message' => 'Products indexed successfully',
                    'stats' => $stats
                ]);
            } else {
                return CommonHelper::responseError('Indexing failed. Check logs for details.');
            }
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error: ' . $e->getMessage());
        }
    }

    /**
     * Index a single product
     */
    public function indexProduct(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        if (!env('MEILISEARCH_ENABLED', false)) {
            return CommonHelper::responseError('Meilisearch is not enabled.');
        }

        try {
            $product = \App\Models\Product::find($request->product_id);
            if (!$product) {
                return CommonHelper::responseError('Product not found');
            }

            $result = $this->meilisearch->indexProduct($product);

            if ($result) {
                return CommonHelper::responseWithData([
                    'success' => true,
                    'message' => 'Product indexed successfully'
                ]);
            } else {
                return CommonHelper::responseError('Indexing failed.');
            }
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error: ' . $e->getMessage());
        }
    }

    /**
     * Delete a product from index
     */
    public function deleteProduct(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        if (!env('MEILISEARCH_ENABLED', false)) {
            return CommonHelper::responseError('Meilisearch is not enabled.');
        }

        try {
            $result = $this->meilisearch->deleteProduct($request->product_id);

            if ($result) {
                return CommonHelper::responseWithData([
                    'success' => true,
                    'message' => 'Product deleted from index successfully'
                ]);
            } else {
                return CommonHelper::responseError('Deletion failed.');
            }
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error: ' . $e->getMessage());
        }
    }

    /**
     * Toggle Meilisearch (requires env file access)
     * Note: This is a read-only operation for security. Actual changes should be made in .env file
     */
    public function toggleStatus(Request $request)
    {
        return CommonHelper::responseError('To enable/disable Meilisearch, update MEILISEARCH_ENABLED in .env file and restart the application.');
    }
}

