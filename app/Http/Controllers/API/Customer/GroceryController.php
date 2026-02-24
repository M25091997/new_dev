<?php
namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Category;
use App\Models\Setting;
use DB;
use App\Models\Favorite;

class GroceryController extends Controller
{
    public function getNearbyProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required',
            'longitude' => 'required',
            'seller_id' => 'nullable|exists:sellers,id',
        ], [
            'latitude.required' => 'The latitude field is required.',
            'longitude.required' => 'The longitude field is required.',
            'seller_id.exists' => 'The selected seller does not exist.',
        ]);

        $radius = $request->radius ?? env('GROCERY_RADIUS', 4); // 4 is the default radius in km
        
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $currency = Setting::get_value('currency');
            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';

            $limit = ($request->limit) ?? 10;
            $offset = ($request->offset) ?? 0;
            $sellerId = $request->seller_id;

            // Get grocery category IDs (190 and all its subcategories plus additional grocery categories)
            $categoryIds = CommonHelper::getGroceryCategoryIds();
            
            // If seller_id not provided, find the nearest seller for grocery products
            if (!$sellerId) {
                $nearestSeller = CommonHelper::findNearestGrocerySeller(
                    floatval($request->latitude),
                    floatval($request->longitude),
                    $radius
                );
                if ($nearestSeller) {
                    $sellerId = $nearestSeller->id;
                } else {
                    // No seller found within radius
                    return CommonHelper::responseSuccessWithData("Nearby products retrieved successfully!", [
                        'products' => [],
                        'sellers' => [],
                        'categories' => [],
                        'total_products' => 0,
                        'total_sellers' => 0,
                        'total_categories' => 0
                    ]);
                }
            }
            
            // Get products within 3km radius for category 190 and its subcategories
            $productsQuery = Product::select(
                'p.*',
                's.id as seller_id',
                's.store_name as seller_name',
                's.slug as seller_slug',
                's.status as seller_status',
                's.latitude as seller_latitude',
                's.longitude as seller_longitude',
                's.logo as seller_image',
                's.street as seller_address',
                's.store_description as seller_description',
                'c.id as category_id',
                'c.name as category_name',
                'c.slug as category_slug',
                'c.image as category_image',
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) AS distance"),
                DB::raw("MIN(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price)) as min_price"),
                DB::raw("MAX(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price)) as max_price")
            )
            ->from('products as p')
            ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('product_variants as pv', 'p.id', '=', 'pv.product_id')
            ->with(['variants' => function($query) {
                $query->select('*',
                    DB::raw('(SELECT short_code FROM units as u WHERE u.id = stock_unit_id) as stock_unit_name')
                );
            }])
            ->whereIn('p.category_id', $categoryIds)
            ->where('p.status', 1)
            ->where('p.is_approved', 1)
            ->where('s.status', Seller::$statusActive)
            ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= $radius");
            
            // Filter by nearest seller_id (always applied for grocery)
            $productsQuery->where('p.seller_id', $sellerId);
            
            $products = $productsQuery->groupBy('p.id', 's.id', 'c.id')
            ->orderBy('distance', 'asc')
            ->skip($offset)
            ->take($limit)
            ->get();

            // Get unique sellers from the products
            $sellerIds = $products->pluck('seller_id')->unique();
            $sellersQuery = Seller::select(
                'sellers.id',
                'sellers.name',
                'sellers.store_name',
                'sellers.logo',
                DB::raw('(SELECT COUNT(*) FROM products WHERE seller_id = sellers.id AND is_approved = 1 AND status = 1) as total_products'),
                DB::raw('(SELECT COALESCE(AVG(rate), 0) FROM product_ratings pr 
                        INNER JOIN products p ON p.id = pr.product_id 
                        WHERE p.seller_id = sellers.id) as rating'),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(sellers.latitude)) * cos(radians(sellers.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(sellers.latitude))), 2) AS distance")
            )
            ->where('sellers.id', $sellerId)
            ->where('sellers.status', Seller::$statusActive);
            
            $sellers = $sellersQuery->orderBy('distance', 'asc')
            ->get();

            // Get categories for the products
            $categoryIds = $products->pluck('category_id')->unique();
            $categories = Category::select(
                'id',
                'name',
                'slug',
                'image',
                'parent_id'
            )
            ->whereIn('id', $categoryIds)
            ->where('status', 1)
            ->get();

            // Process products to add additional data
            $processedProducts = [];
            foreach ($products as $product) {
                // Process variants
                $variants = $product->variants;
                $categoryId = $product->category_id ?? null;
                foreach ($variants as $variant) {
                    // Apply price hike for customer-facing views
                    $originalDiscountedPrice = floatval($variant->discounted_price ?? 0);
                    $mainPrice = floatval($variant->price ?? 0);
                    
                    if ($originalDiscountedPrice > 0) {
                        $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $categoryId);
                        $variant->discounted_price = CommonHelper::doubleNumber($hikedPrice);
                    } else {
                        $variant->discounted_price = CommonHelper::doubleNumber($originalDiscountedPrice);
                    }
                    
                    $variant->price = CommonHelper::doubleNumber($mainPrice);
                    $variant->taxable_amount = CommonHelper::doubleNumber($variant->discounted_price ?? 0);
                    $variant->images = CommonHelper::getImages($variant->product_id, $variant->id);
                }

                $productData = $product->toArray();
                
                // Add images
                $productData['images'] = CommonHelper::getImages($product->id);
                
                // Add favorite status
                if ($user_id) {
                    $fav = Favorite::where('product_id', $product->id)->where('user_id', $user_id)->first();
                    $productData['is_favorite'] = !is_null($fav) ? true : false;
                } else {
                    $productData['is_favorite'] = false;
                }

                // Add deliverable status
                if (isset($product->seller_latitude) && isset($product->seller_longitude)) {
                    $productData['is_deliverable'] = true; // Within 3km radius
                } else {
                    $productData['is_deliverable'] = false;
                }

                // Add empty tag_names since we removed the tags join
                $productData['tag_names'] = '';

                $processedProducts[] = $productData;
            }

            $response = [
                'products' => $processedProducts,
                'sellers' => $sellers,
                'categories' => $categories,
                'total_products' => $products->count(),
                'total_sellers' => $sellers->count(),
                'total_categories' => $categories->count()
            ];

            return CommonHelper::responseSuccessWithData("Nearby products retrieved successfully!", $response);

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error retrieving nearby products: " . $e->getMessage());
        }
    }

    public function searchProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required',
            'longitude' => 'required',
        ], [
            'latitude.required' => 'The latitude field is required.',
            'longitude.required' => 'The longitude field is required.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $currency = Setting::get_value('currency');
            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';

            $limit = ($request->limit) ?? 10;
            $offset = ($request->offset) ?? 0;
            $radius = $request->radius ?? env('GROCERY_RADIUS', 4); // default 4 km

            // Get grocery category IDs (190 and all its subcategories plus additional grocery categories)
            $categoryIds = CommonHelper::getGroceryCategoryIds();
            
            // Find the nearest seller for grocery products
            $nearestSeller = CommonHelper::findNearestGrocerySeller(
                floatval($request->latitude),
                floatval($request->longitude),
                $radius
            );
            
            if (!$nearestSeller) {
                // No seller found within radius
                return CommonHelper::responseSuccessWithData("Products retrieved successfully!", [
                    'products' => [],
                    'total_products' => 0
                ]);
            }
            
            $sellerId = $nearestSeller->id;

            $productsQuery = Product::select(
                'p.*',
                's.id as seller_id',
                's.store_name as seller_name',
                's.slug as seller_slug',
                's.status as seller_status',
                's.latitude as seller_latitude',
                's.longitude as seller_longitude',
                's.logo as seller_image',
                's.street as seller_address',
                's.store_description as seller_description',
                'c.id as category_id',
                'c.name as category_name',
                'c.slug as category_slug',
                'c.image as category_image',
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) AS distance"),
                DB::raw("MIN(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price)) as min_price"),
                DB::raw("MAX(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price)) as max_price")
            )
            ->from('products as p')
            ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('product_variants as pv', 'p.id', '=', 'pv.product_id')
            ->with(['variants' => function($query) {
                $query->select('*',
                    DB::raw('(SELECT short_code FROM units as u WHERE u.id = stock_unit_id) as stock_unit_name')
                );
            }])
            ->whereIn('p.category_id', $categoryIds)
            ->where('p.seller_id', $sellerId)
            ->where('p.status', 1)
            ->where('p.is_approved', 1)
            ->where('s.status', Seller::$statusActive)
            ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= $radius");

            // 🔍 Text Search
            if ($request->has('q') && !empty($request->q)) {
                $search = $request->q;
                $productsQuery->where(function ($q) use ($search) {
                    $q->where('p.name', 'like', '%' . $search . '%')
                      ->orWhere('c.name', 'like', '%' . $search . '%')
                      ->orWhere('s.store_name', 'like', '%' . $search . '%');
                });
            }

            // 🎯 Category Filter
            if ($request->has('category_id') && !empty($request->category_id)) {
                $productsQuery->where('p.category_id', $request->category_id);
            }

            // 🛒 Seller Filter - already applied (nearest seller)

            // Pagination + Sorting
            $products = $productsQuery
                ->groupBy('p.id', 's.id', 'c.id')
                ->orderBy('distance', 'asc')
                ->skip($offset)
                ->take($limit)
                ->get();

            // Process products
            $processedProducts = [];
            foreach ($products as $product) {
                // Process variants
                $variants = $product->variants;
                $categoryId = $product->category_id ?? null;
                foreach ($variants as $variant) {
                    // Apply price hike for customer-facing views
                    $originalDiscountedPrice = floatval($variant->discounted_price ?? 0);
                    $mainPrice = floatval($variant->price ?? 0);
                    
                    if ($originalDiscountedPrice > 0) {
                        $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $categoryId);
                        $variant->discounted_price = CommonHelper::doubleNumber($hikedPrice);
                    } else {
                        $variant->discounted_price = CommonHelper::doubleNumber($originalDiscountedPrice);
                    }
                    
                    $variant->price = CommonHelper::doubleNumber($mainPrice);
                    $variant->taxable_amount = CommonHelper::doubleNumber($variant->discounted_price ?? 0);
                    $variant->images = CommonHelper::getImages($variant->product_id, $variant->id);
                }

                $productData = $product->toArray();

                // Add images
                $productData['images'] = CommonHelper::getImages($product->id);

                // Add favorite
                if ($user_id) {
                    $fav = Favorite::where('product_id', $product->id)->where('user_id', $user_id)->first();
                    $productData['is_favorite'] = !is_null($fav) ? true : false;
                } else {
                    $productData['is_favorite'] = false;
                }

                // Deliverable (already checked via radius)
                $productData['is_deliverable'] = true;

                $processedProducts[] = $productData;
            }

            $response = [
                'products' => $processedProducts,
                'total_products' => $products->count()
            ];

            return CommonHelper::responseSuccessWithData("Products retrieved successfully!", $response);

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error retrieving products: " . $e->getMessage());
        }
    }


    public function getNearbySellers(Request $request)
{
    $validator = Validator::make($request->all(), [
        'latitude' => 'required',
        'longitude' => 'required',
    ]);

    if ($validator->fails()) {
        return CommonHelper::responseError($validator->errors()->first());
    }

    try {
        $radius = $request->radius ?? env('GROCERY_RADIUS', 4); // default 4 km
        $limit  = $request->limit ?? 10;
        $offset = $request->offset ?? 0;

        // Get grocery category IDs (190 and all its subcategories plus additional grocery categories)
        $categoryIds = CommonHelper::getGroceryCategoryIds();

        // -------------------------
        // Find sellers having grocery products nearby
        // -------------------------
        $sellers = Seller::select(
                'sellers.id',
                'sellers.name',
                'sellers.store_name',
                'sellers.logo',
                'sellers.latitude',
                'sellers.longitude',
                'sellers.street',
                'sellers.store_description',
                DB::raw('(SELECT COUNT(*) FROM products 
                          WHERE products.seller_id = sellers.id 
                            AND products.status = 1 
                            AND products.is_approved = 1
                            AND products.category_id IN (' . implode(",", $categoryIds) . ')
                         ) as total_products'),
                DB::raw('(SELECT COALESCE(AVG(pr.rate),0) FROM product_ratings pr 
                          INNER JOIN products p ON p.id = pr.product_id
                          WHERE p.seller_id = sellers.id
                         ) as rating'),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                        * cos(radians(sellers.latitude)) 
                        * cos(radians(sellers.longitude) - radians(" . $request->longitude . "))
                        + sin(radians(" . $request->latitude . ")) 
                        * sin(radians(sellers.latitude))), 2) AS distance")
            )
            ->where('sellers.status', Seller::$statusActive)
            ->having('total_products', '>', 0)
            ->having('distance', '<=', $radius)
            ->orderBy('distance', 'asc')
            ->skip($offset)
            ->take($limit)
            ->get();

        $response = [
            'sellers'        => $sellers,
            'total_sellers'  => $sellers->count()
        ];

        return CommonHelper::responseSuccessWithData("Nearby sellers retrieved successfully!", $response);

    } catch (\Exception $e) {
        return CommonHelper::responseError("Error retrieving nearby sellers: " . $e->getMessage());
    }
}


    public function getNearbyCategories(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required',
            'longitude' => 'required',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $radius = $request->radius ?? env('GROCERY_RADIUS', 4); // default 4 km
            $limit  = $request->limit ?? 10;
            $offset = $request->offset ?? 0;

            // Get grocery category IDs (190 and all its subcategories plus additional grocery categories)
            $categoryIds = CommonHelper::getGroceryCategoryIds();

            // -------------------------
            // Find categories of nearby products
            // -------------------------
            $categories = Category::select(
                    'categories.id',
                    'categories.name',
                    'categories.slug',
                    'categories.image',
                    'categories.parent_id',
                    DB::raw('(SELECT COUNT(*) FROM products 
                              INNER JOIN sellers ON sellers.id = products.seller_id
                              WHERE products.category_id = categories.id 
                                AND products.status = 1 
                                AND products.is_approved = 1
                                AND sellers.status = 1
                                AND ROUND(6371 * acos(cos(radians(' . $request->latitude . '))
                                        * cos(radians(sellers.latitude)) 
                                        * cos(radians(sellers.longitude) - radians(' . $request->longitude . '))
                                        + sin(radians(' . $request->latitude . ')) 
                                        * sin(radians(sellers.latitude))), 2) <= ' . $radius . ') as total_products')
                )
                ->whereIn('categories.id', $categoryIds)
                ->where('categories.status', 1)
                ->having('total_products', '>', 0) // only categories with products
                ->orderBy('total_products', 'desc')
                ->skip($offset)
                ->take($limit)
                ->get();

            $response = [
                'categories'       => $categories,
                'total_categories' => $categories->count(),
            ];

            return CommonHelper::responseSuccessWithData("Nearby grocery categories retrieved successfully!", $response);

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error retrieving nearby categories: " . $e->getMessage());
        }
    }

    private function getCategoryAndSubcategoryIds($parentId)
    {
        $categoryIds = [$parentId];
        
        // Get direct subcategories
        $subcategories = Category::where('parent_id', $parentId)
            ->where('status', 1)
            ->get();
        
        foreach ($subcategories as $subcategory) {
            $categoryIds[] = $subcategory->id;
            
            // Recursively get subcategories of subcategories
            $childIds = $this->getCategoryAndSubcategoryIds($subcategory->id);
            $categoryIds = array_merge($categoryIds, $childIds);
        }
        
        return array_unique($categoryIds);
    }
}