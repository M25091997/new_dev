<?php
namespace App\Http\Controllers\API;
use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Services\CacheService;
use Illuminate\Http\Request;
use App\Models\Tag;

class TagsApiController extends Controller
{
    public function search(Request $request)
    {
        // Check if caching is enabled
        if (!CacheService::isEnabled()) {
            $tags = $this->getTagsFromDatabase($request);
            return CommonHelper::responseWithData($tags, $tags->count());
        }

        // Generate cache key
        $cacheKey = CacheService::getTagsCacheKey($request);
        
        // Get cache duration
        $cacheDuration = CacheService::getCacheDuration('tags');
        
        // Try to get from cache, otherwise fetch from database
        $tags = CacheService::remember($cacheKey, $cacheDuration, function () use ($request) {
            return $this->getTagsFromDatabase($request);
        });
        
        $total = $tags->count();
        return CommonHelper::responseWithData($tags, $total);
    }

    /**
     * Get tags from database
     */
    private function getTagsFromDatabase(Request $request)
    {
        $query = $request->input('search');
        return Tag::where('name', 'like', "%{$query}%")->select('id', 'name')->get();
    }
}