<?php

namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Helpers\ProductHelper;
use App\Http\Controllers\Controller;
use App\Http\Repository\CategoryRepository;
use App\Http\Repository\ProductRepository;
use App\Models\Cart;
use App\Models\Category;
use App\Models\City;
use App\Models\Favorite;
use App\Models\Offer;
use App\Models\Pincode;
use App\Models\Product;
use App\Models\Section;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\Brand;
use App\Models\Country;
use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class ShopApiController extends Controller
{

    public $categoryRepository;

    public function __construct(CategoryRepository $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }
    
    /**
     * Get grocery category IDs (190 and all subcategories)
     */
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
    public function getShopData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required',
            'longitude' => 'required',
        ], [
            'latitude.required' => 'The latitude field is required.',
            'longitude.required' => 'The longitude field is required.'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Simple cache key
        $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : 0;
        $cacheKey = "shop_data_{$request->latitude}_{$request->longitude}_{$user_id}";
        
        // Try to get from cache first (5 minutes cache)
        if (Cache::has($cacheKey)) {
            return CommonHelper::responseWithData(Cache::get($cacheKey));
        }

        // Get seller IDs (with simple caching)
        $seller_ids = $this->getSellerIdsWithCache($request->latitude, $request->longitude);
        
        // Get product radius from environment variable (default 4 km)
        $productRadius = env('PRODUCT_RADIUS', 4);
        
        $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : 0;
        $sections = CommonHelper::getSectionWithProduct($seller_ids, $user_id);
       
        $sliders = $this->getSlidersWithCache();
        $offers = $this->getOffersWithCache();
        
        $is_category_section_in_homepage = CommonHelper::getIsCategorySectionInHomepage();
        $is_brand_section_in_homepage = CommonHelper::getIsBrandSectionInHomepage();
        $is_seller_section_in_homepage = CommonHelper::getIsSellerSectionInHomepage()['is_seller_section_in_homepage'];
        $is_country_section_in_homepage = CommonHelper::getIsCountrySectionInHomepage()['is_country_section_in_homepage'];
        $is_best_seller_product_in_homepage = 1;
        $is_recommended_product_in_homepage = 1;
        
        $output = array(
            'sliders' => $sliders,
            'offers' => $offers,
            'sections' => $sections,
            'is_category_section_in_homepage' => $is_category_section_in_homepage,
            'is_brand_section_in_homepage' => $is_brand_section_in_homepage,
            'is_seller_section_in_homepage' => $is_seller_section_in_homepage,
            'is_country_section_in_homepage' => $is_country_section_in_homepage,
            'is_best_seller_product_in_homepage' => $is_best_seller_product_in_homepage,
            'is_recommended_product_in_homepage' => $is_recommended_product_in_homepage,
        );
        
        if($is_category_section_in_homepage && $is_category_section_in_homepage==1){
            $count_category_section_in_homepage = CommonHelper::getCountCategorySectionInHomepage();
            $categories = Category::where('status', 1)
            ->where('parent_id', 0)
            ->where('status', 1)
            ->orderByRaw('CASE WHEN `order` = 0 THEN 1 ELSE 0 END, `order` ASC')
            ->get(['id', 'name', 'subtitle', 'image', 'slug']);
            
        $categories = $categories->makeHidden(['image']);
        $categories = $categories->makeHidden(['cat_active_childs']);
        $output['categories'] = $categories->toArray();
        }

        
        if($is_brand_section_in_homepage && $is_brand_section_in_homepage==1){
            $count_brand_section_in_homepage = CommonHelper::getCountBrandSectionInHomepage();
            $brands = Brand::orderBy('id','ASC')->where('status',1)->whereExists(function($query) {
                $query->select(DB::raw(1))
                    ->from('products')
                    ->whereColumn('products.brand_id', 'brands.id');
            });
            $brands = $brands->limit($count_brand_section_in_homepage)->get();
            $brands = $brands->makeHidden(['created_at','updated_at','image','status']);
            $output['brands'] = $brands->toArray();
        }

        if($is_seller_section_in_homepage && $is_seller_section_in_homepage==1){
            $count_seller_section_in_homepage = CommonHelper::getIsSellerSectionInHomepage()['count_seller_section_in_homepage'];
            $sellers = Seller::select('sellers.id', 'sellers.name', 'sellers.store_name', 'sellers.logo', 'sellers.fssai_lic_no',
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                                * cos(radians(sellers.latitude)) * cos(radians(sellers.longitude) - radians(" . $request->longitude . "))
                                + sin(radians(" .$request->latitude. ")) * sin(radians(sellers.latitude))), 2) AS distance"), 
                'cities.max_deliverable_distance',
                DB::raw('(SELECT COUNT(*) FROM products WHERE products.seller_id = sellers.id AND products.status = 1 AND products.is_approved = 1) as total_products'),
                DB::raw('(SELECT ROUND(AVG(rate), 1) FROM product_ratings pr 
                         INNER JOIN products p ON pr.product_id = p.id 
                         WHERE p.seller_id = sellers.id) as average_rating'),
                DB::raw('(SELECT COUNT(*) FROM product_ratings pr 
                         INNER JOIN products p ON pr.product_id = p.id 
                         WHERE p.seller_id = sellers.id) as total_ratings'))
            ->leftJoin("cities", "sellers.city_id", "cities.id")
            ->where('status', Seller::$statusActive)
            ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                * cos(radians(sellers.latitude)) * cos(radians(sellers.longitude) - radians(" . $request->longitude . "))
                + sin(radians(" . $request->latitude . ")) * sin(radians(sellers.latitude))), 2) <= " . $productRadius)
            ->whereExists(function($query) {
                $query->select(DB::raw(1))
                    ->from('products')
                    ->whereColumn('products.seller_id', 'sellers.id');
            })
            ->orderBy('distance','asc')
            ->limit($count_seller_section_in_homepage) 
            ->get();

            $sellers = $sellers->makeHidden(['national_identity_card_url','address_proof_url','logo','fssai_certificate']);
            $output['sellers'] = $sellers->toArray();
        }
        
        if($is_country_section_in_homepage && $is_country_section_in_homepage==1){
            $count_country_section_in_homepage = CommonHelper::getIsCountrySectionInHomepage()['count_country_section_in_homepage'];
            $countries = Country::orderBy('id','ASC')->where('status',1)->whereExists(function($query) {
                $query->select(DB::raw(1))
                    ->from('products')
                    ->whereColumn('products.made_in', 'countries.id');
            });
            $countries = $countries->limit($count_country_section_in_homepage)->get();
            $countries = $countries->makeHidden(['created_at','updated_at','status']);
            $output['countries'] = $countries->toArray();
        }

        if($is_recommended_product_in_homepage && $is_recommended_product_in_homepage==1){
            $count_recommended_product_in_homepage = CommonHelper::getCountRecommendedProductInHomepage();
            
            // For grocery products, filter by nearest seller
            $groceryCategoryIds = CommonHelper::getGroceryCategoryIds();
            $nearestGrocerySeller = CommonHelper::findNearestGrocerySeller(
                floatval($request->latitude),
                floatval($request->longitude),
                $productRadius
            );
            
            $recommended_products = Product::select('p.*', 'p.type as d_type', 's.store_name as seller_name', 's.slug as seller_slug', 's.status as seller_status')
                ->from('products as p')
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->where('p.status', 1)
                ->where('p.is_approved',1)
                ->where('s.status', 1)
                ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                ->where(function($query) use ($groceryCategoryIds, $nearestGrocerySeller) {
                    // For grocery products, ONLY show from nearest seller
                    if ($nearestGrocerySeller) {
                        $query->where(function($q) use ($groceryCategoryIds, $nearestGrocerySeller) {
                            // Grocery products: only from nearest seller
                            $q->whereIn('p.category_id', $groceryCategoryIds)
                              ->where('p.seller_id', $nearestGrocerySeller->id);
                        })
                        // OR non-grocery products from all sellers
                        ->orWhereNotIn('p.category_id', $groceryCategoryIds);
                    }
                })
                ->whereExists(function($query) {
                    $query->select(DB::raw(1))
                        ->from('sellers')
                        ->whereColumn('sellers.id', 'p.seller_id');
                })
                ->with(['variants' => function($query) {
                    $query->select('*',
                        DB::raw('(SELECT short_code FROM units as u WHERE u.id = stock_unit_id) as stock_unit_name')
                    );
                }])
                ->inRandomOrder()
                ->limit($count_recommended_product_in_homepage)
                ->get();

            foreach ($recommended_products as $product) {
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
            }
            $recommended_products = $recommended_products->makeHidden(['created_at','updated_at','status']);
            $output['recommended_products'] = $recommended_products->toArray();
        }
        
        if($is_best_seller_product_in_homepage && $is_best_seller_product_in_homepage==1){
            $count_best_seller_product_in_homepage = CommonHelper::getCountBestSellerProductInHomepage();
            
            // For grocery products, filter by nearest seller
            $groceryCategoryIds = CommonHelper::getGroceryCategoryIds();
            $nearestGrocerySeller = CommonHelper::findNearestGrocerySeller(
                floatval($request->latitude),
                floatval($request->longitude),
                $productRadius
            );
            
            $best_seller_products = Product::select('p.*', 'p.type as d_type', 's.store_name as seller_name', 's.slug as seller_slug', 's.status as seller_status')
                ->from('products as p')
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->where('p.status', 1)
                ->where('p.is_approved',1)
                ->where('s.status', 1)
                ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                ->where(function($query) use ($groceryCategoryIds, $nearestGrocerySeller) {
                    // For grocery products, ONLY show from nearest seller
                    if ($nearestGrocerySeller) {
                        $query->where(function($q) use ($groceryCategoryIds, $nearestGrocerySeller) {
                            // Grocery products: only from nearest seller
                            $q->whereIn('p.category_id', $groceryCategoryIds)
                              ->where('p.seller_id', $nearestGrocerySeller->id);
                        })
                        // OR non-grocery products from all sellers
                        ->orWhereNotIn('p.category_id', $groceryCategoryIds);
                    }
                })
                ->whereExists(function($query) {
                    $query->select(DB::raw(1))
                        ->from('sellers')
                        ->whereColumn('sellers.id', 'p.seller_id');
                })
                ->with(['variants' => function($query) {
                    $query->select('*',
                        DB::raw('(SELECT short_code FROM units as u WHERE u.id = stock_unit_id) as stock_unit_name')
                    );
                }])
                ->orderBy('p.id','DESC')
                ->limit($count_best_seller_product_in_homepage)
                ->get();

            foreach ($best_seller_products as $product) {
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
            }
            $best_seller_products = $best_seller_products->makeHidden(['created_at','updated_at','status']);
            $output['best_seller_products'] = $best_seller_products->toArray();
        }
       
        // Cache the result for 5 minutes
        Cache::put($cacheKey, $output, 300);
        
        return CommonHelper::responseWithData($output);
    }

    private function getSellerIdsWithCache($latitude, $longitude)
    {
        $cacheKey = "seller_ids_{$latitude}_{$longitude}";
        return Cache::remember($cacheKey, 300, function () use ($latitude, $longitude) {
            return CommonHelper::getSellerIds($latitude, $longitude);
        });
    }

    private function getSlidersWithCache()
    {
        return Cache::remember('sliders', 600, function () {
            $sliders = Slider::where('status', 1)->orderBy('id', 'DESC')->get();
            $sliders = $sliders->makeHidden(['image', 'product', 'category', 'created_at', 'updated_at', 'status']);

            foreach ($sliders as $key => $slider) {
                $sliders[$key]->slider_url = $sliders[$key]->slider_url ?? "";
                $sliders[$key]->type_id = $sliders[$key]->type_id ? intval($sliders[$key]->type_id) : 0;
            }
            
            return $sliders;
        });
    }

    private function getOffersWithCache()
    {
        return Cache::remember('offers', 600, function () {
            $offers = Offer::orderBy('id', 'DESC')->get();
            return $offers->makeHidden(['image']);
        });
    }
}
