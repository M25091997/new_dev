<?php

// namespace App\Http\Controllers\Api\Customer;
namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Helpers\ProductHelper;
use App\Http\Controllers\Controller;
use App\Http\Repository\CategoryRepository;
use App\Http\Repository\ProductRepository;
use App\Models\Admin;
use App\Models\Cart;
use App\Models\City;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImages;
use App\Models\ProductsAttribute;
use App\Models\ProductVariant;
use App\Models\Section;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\Transaction;
use App\Models\Material;
use App\Models\Pattern;
use App\Models\WalletTransaction;
use App\Models\Color;
use App\Models\ProductSpecification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use function App\Models\Setting;
use App\Models\ProductRating;
use App\Models\RatingImages;
use Illuminate\Validation\Rule;
use Doctrine\Inflector\InflectorFactory;

use Response;

class ProductApiController extends Controller
{
    public $productRepository;
    public $categoryRepository;

    public function __construct(ProductRepository $productRepository, CategoryRepository $categoryRepository)
    {
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
    }
    public function getProducts(Request $request)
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

        try {
            $currency = Setting::get_value('currency');
            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';

            $limit = ($request->limit) ?? 10;
            $offset = ($request->offset) ?? 0;

            $sort = ($request->sort) ?? 'row_order';
            $order = ($request->order) ?? 'asc';

            if ($sort == 'new') {
                $sort = 'created_at DESC';
                $price = 'MIN(discounted_price)';
                $price_sort = 'pv.discounted_price  ASC';
            } elseif ($sort == 'old') {
                $sort = 'created_at ASC';
                $price = 'MIN(discounted_price)';
                $price_sort = 'pv.discounted_price  ASC';
            } elseif ($sort == 'high') {
                $sort = 'max_price DESC';
                $price = 'MAX(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price))';
                $price_sort = 'if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price) DESC';
            } elseif ($sort == 'low') {
                $sort = 'min_price ASC';
                $price = 'MIN(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price))';
                $price_sort = 'if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price) ASC';
            } elseif ($sort == 'discount') {
                $sort = 'cal_discount_percentage DESC';
                $price = 'MIN(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price))';
                $price_sort = 'cal_discount_percentage DESC';
            } elseif ($sort == 'popular') {
                $sort = 'order_counter DESC';
                $price = 'MIN(pv.discounted_price)';
                $price_sort = 'order_counter DESC';
            } else {
                $sort = 'p.row_order ASC';
                $price = 'MIN(pv.discounted_price)';
                $price_sort = 'pv.id  ASC'; 
            }

            $category_id = $request->get('category_id');
            $seller_id = $request->get('seller_id');
            $brand_id = $request->get('brand_id');
            $country_id = $request->get('country_id');
            $seller_slug = '';
            $where = "";
            
            // Check if category is grocery (190) - if yes and seller_id not provided, find nearest seller
            // Check both category_id (singular) and category_ids (plural)
            $isGroceryCategory = false;
            $groceryCategoryIds = CommonHelper::getGroceryCategoryIds();
            
            // Check category_id (singular)
            if (!empty($category_id) && is_numeric($category_id)) {
                $isGroceryCategory = in_array(intval($category_id), $groceryCategoryIds);
            }
            
            // Check category_ids (plural) if not already grocery
            if (!$isGroceryCategory && (isset($request['category_ids']) || isset($request->category_ids))) {
                $categoryIdsParam = $request['category_ids'] ?? $request->category_ids ?? '';
                if (!empty($categoryIdsParam)) {
                    $requestCategoryIds = is_numeric($categoryIdsParam) 
                        ? [intval($categoryIdsParam)] 
                        : array_map('intval', explode(",", $categoryIdsParam));
                    
                    // Check if any of the requested category IDs is a grocery category
                    foreach ($requestCategoryIds as $reqCatId) {
                        if (in_array($reqCatId, $groceryCategoryIds)) {
                            $isGroceryCategory = true;
                            break;
                        }
                    }
                }
            }
            
            // For grocery category, find nearest seller if seller_id not provided
            if ($isGroceryCategory && (empty($seller_id) || !is_numeric($seller_id))) {
                $nearestSeller = CommonHelper::findNearestGrocerySeller(
                    floatval($request->latitude),
                    floatval($request->longitude),
                    env('PRODUCT_RADIUS', 4)
                );
                if ($nearestSeller) {
                    $seller_id = $nearestSeller->id;
                } else {
                    // No seller found within radius
                    return CommonHelper::responseError(__('no_products_found') . ' - No grocery seller found nearby.');
                }
            }

            if (isset($request['search']) && $request['search'] != '') {
                $search = $request['search'];

                $where .= " AND ( p.`name` like '%" . $search . "%' OR p.`slug` like '%" . $search . "%' OR p.`tags` like '%" . $search . "%') ";
                
                // For search, if no category specified, filter grocery products by nearest seller
                if (!$isGroceryCategory && (empty($category_id) && (!isset($request['category_ids']) || empty($request['category_ids'])))) {
                    // Find nearest grocery seller for search results
                    $nearestGrocerySeller = CommonHelper::findNearestGrocerySeller(
                        floatval($request->latitude),
                        floatval($request->longitude),
                        env('PRODUCT_RADIUS', 4)
                    );
                    if ($nearestGrocerySeller) {
                        $groceryCategoryIdsStr = implode(',', $groceryCategoryIds);
                        // Filter: (NOT grocery) OR (grocery AND seller_id = nearest seller)
                        $where .= " AND (p.`category_id` NOT IN (" . $groceryCategoryIdsStr . ") OR (p.`category_id` IN (" . $groceryCategoryIdsStr . ") AND p.`seller_id` = " . $nearestGrocerySeller->id . "))";
                    }
                }
            }

            if (isset($request->section_id) && $request->section_id != "") {
                $section_id = $request->section_id;
                $section = Section::select("*")->where("id", "=", $section_id)->first();

                $product_ids = CommonHelper::getProductIdsSection($section);
                $product_ids_array = explode(",", $product_ids);
                if ($product_ids !== "") {
                    $where .= "AND p.id IN  ($product_ids)";
                   // $order_by = " FIELD(p.id, " . $product_ids . ")";
                     //$order_by = "ORDER BY ORDER BY p.id DESC";
                }
            }

            if (isset($request['seller_slug']) && !empty($request['seller_slug'])) {
                $seller_slug = $request['seller_slug'];
                if (isset($request['category_id']) && !empty($request['category_id']) && is_numeric($request['category_id'])) {
                    $seller_category = Seller::where('slug', $seller_slug)->first(['categories']);
                    if(!empty($seller_category)) {
                        $category = $seller_category['categories'];
                        $data = explode(",", $category);
                        $search = (in_array($category_id, $data, TRUE)) ? 1 : 2;
                        if ($search == 2) {
                            return CommonHelper::responseError(__('no_products_found'));
                        } else {
                            $where .= " AND s.`slug` = '$seller_slug' AND p.`category_id` IN (" . $category_id . ") ";
                        }
                    }else{
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                } else {
                     $seller_category = Seller::where('slug', $seller_slug)->first(['categories']);
                    if(!empty($seller_category)) {
                        $category_ids = explode(",", $seller_category['categories']);
                
                // Query categories based on the provided category IDs
                $categories = Category::where('status', 1)
                                        ->whereIn('id', $category_ids)
                                        ->orderBy('id', 'ASC')
                                        ->get()
                                        ->toArray();
                
                // Get all child category IDs
                $ids = CommonHelper::getCategoryChildIds($categories);
                
                // Convert array of category IDs to comma-separated string
                $category_ids = implode(",", $ids);
            
              
                        $where .= " AND s.`slug` =  '$seller_slug' AND p.category_id IN (" . $category_ids . " )";
                    }else{
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                    
                }
            }

            if (isset($request['slug']) && !empty($request['slug'])) {
                $slug = $request['slug'];
                $where .= " AND p.`slug` =  '$slug' ";
            }

            // For grocery category, filter by nearest seller (already found above if needed)
            if ($isGroceryCategory && !empty($seller_id)) {
                // Already set seller_id above, just add to where clause
                $where .= " AND p.`seller_id` = " . $seller_id;
            } elseif (isset($request['seller_id']) && !empty($request['seller_id']) && is_numeric($request['seller_id'])) {
                // Original logic for non-grocery categories
                if (isset($request['category_id']) && !empty($request['category_id']) && is_numeric($request['category_id'])) {
                    $seller_category = Seller::where('slug', $seller_slug)->first(['categories']);
                    if(!empty($seller_category)) {
                        $category = $seller_category['categories'];
                        $data = explode(",", $category);
                        $search = (in_array($category_id, $data, TRUE)) ? 1 : 2;
                        if ($search == 2) {
                            return CommonHelper::responseError(__('no_products_found'));
                        } else {
                            $where .= " AND p.`seller_id` = " . $seller_id . " AND p.`category_id` IN (" . $category_id . ") ";
                        }
                    }else{
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                } else {
                    $seller_category = Seller::where('id', $seller_id)->first(['categories']);
                    if(!empty($seller_category)) {
                        $category_ids = explode(",", $seller_category['categories']);
                
                        // Query categories based on the provided category IDs
                        $categories = Category::where('status', 1)
                                                ->whereIn('id', $category_ids)
                                                ->orderBy('id', 'ASC')
                                                ->get()
                                                ->toArray();
                        
                        // Get all child category IDs
                        $ids = CommonHelper::getCategoryChildIds($categories);
                        
                        // Convert array of category IDs to comma-separated string
                        $category_ids = implode(",", $ids);
                    
                        $where .= " AND p.`seller_id` = " . $seller_id . " AND p.category_id IN (" . $category_ids . " )";
                    }else{
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                }
            }

            if (isset($request['category_id']) && !empty($request['category_id']) && is_numeric($request['category_id'])) {
                if (!isset($request['seller_id']) && empty($request['seller_id']) && !isset($request['seller_slug']) && empty($request['seller_slug'])) {
                    $where .= " AND p.`category_id`=" . $category_id;
                }
            }


            if (isset($request['category_id']) && !empty($request['category_id']) && is_numeric($request['category_id'])) {
                $where .= " AND p.`category_id`=" . $category_id; 
            }

            

            if (isset($request['brand_id']) && !empty($request['brand_id']) && is_numeric($request['brand_id'])) {
                $where .= " AND p.`brand_id`=" . $brand_id;
            }
            if (isset($request['country_id']) && !empty($request['country_id']) && is_numeric($request['country_id'])) {
                $where .= " AND p.`made_in`=" . $country_id;
            }
            $seller_ids = CommonHelper::getSellerIds($request->latitude, $request->longitude);
            
            // Get product radius from environment variable (default 4 km)
            $productRadius = env('PRODUCT_RADIUS', 4);
            
            $products = array();
            $i = 0;

             $products = Product::select('p.*', 'p.type as d_type', 's.store_name as seller_name', 's.slug as seller_slug', 's.status as seller_status',

             'pv.price', 'pv.discounted_price',

             DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0)  as cal_discount_percentage"),

             DB::raw("ceil((pv.price - pv.discounted_price)) as cal_discount"),

             DB::raw('count(*) as order_counter'),
            
            //  DB::raw("(select MIN(if(discounted_price > 0, discounted_price, price)) from product_variants where product_variants.product_id = p.id) as min_price"),
            //  DB::raw("(select MAX(if(discounted_price > 0, discounted_price, price)) from product_variants where product_variants.product_id = p.id) as max_price"),
             'co.name as country_made_in',
             's.longitude', 's.latitude', 'cities.max_deliverable_distance', 'cities.boundary_points',
             's.fssai_lic_no as seller_fssai_lic_no',
             DB::raw("GROUP_CONCAT(t.name) as tag_names"),
             DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) AS distance"))
                ->from('products as p')
                ->leftJoin("countries as co", "p.made_in", "=", "co.id")
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('cities', 's.city_id', '=', 'cities.id')
                ->Join("product_variants as pv", "pv.product_id", "=", "p.id")
                ->leftJoin('product_tag as pt', 'p.id', '=', 'pt.product_id')
                ->leftJoin('tags as t', 'pt.tag_id', '=', 't.id')
                ->where('p.is_approved',1)
                ->where('p.status',1)
                ->where('c.status',1)
                ->where('s.status',1)
                ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                ->selectRaw('
        MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
        MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price'
    )
                ->with('ratings');
                if(isset($product_ids_array) && $product_ids_array != NULL){
               $products = $products->orderByRaw(DB::raw("FIELD(p.id, " . implode(',', $product_ids_array) . ")"));
                }
                $products = $products->groupBy("p.id");
                
                 if (isset($request->min_price) && isset($request->max_price) && intval($request->max_price)) {
                $products = $products->havingRaw(" min_price > " . intval(intval($request->min_price) - 1) . " and max_price < " . intval(intval($request->max_price) + 1));
            }

            if (isset($request->brand_ids) && $request->brand_ids != "") {
                $brand_ids = explode(",", $request->brand_ids);
                $products = $products->whereIn('p.brand_id', $brand_ids);
            }
            if (isset($request->sizes) && $request->sizes != "" && isset($request->unit_ids) && $request->unit_ids != "") {
                $sizes = explode(",", $request->sizes);
                $unit_ids = explode(",", $request->unit_ids);
                $products = $products->whereIn('pv.measurement', $sizes)->whereIn('pv.stock_unit_id', $unit_ids);
            }
            if (isset($request->category_ids) && !empty($request->category_ids)) {
                // Explode the comma-separated string of category IDs into an array
                $category_ids = explode(",", $request->category_ids);
                
                // Query categories based on the provided category IDs
                $categories = Category::where('status', 1)->whereIn('id', $category_ids)->orderBy('id', 'ASC') ->get()->toArray();
                
                // Get all child category IDs
                $ids = CommonHelper::getCategoryChildIds($categories);
                
                // Convert array of category IDs to comma-separated string
                $category_ids = implode(",", $ids);
               // dd($category_ids);
                // Filter products based on category IDs
                $products = $products->whereIn('p.category_id', explode(",", $category_ids));
            }
            if (isset($request->tag_names) && !empty($request->tag_names)) {
                $tagsArray = explode(',', $request->tag_names);
                $tagIds = DB::table('tags')->whereIn('name', $tagsArray)->pluck('id')->toArray();
                
               //dd( $tagIds);
                $products = $products->havingRaw("SUM(CASE WHEN pt.tag_id IN (" . implode(',', $tagIds) . ") THEN 1 ELSE 0 END) > 0")->where('p.slug', '!=', $request->tag_slug);
            }
            if ($where != "") {
                $products = $products->whereRaw(substr($where, 4));
            }
           
            // Get total count before any sorting or pagination
            $total = $products->get()->count();
            
            // Apply sorting based on the sort parameter
            if ($sort == 'new') {
                $products = $products->orderBy('p.created_at', 'DESC');
            } elseif ($sort == 'old') {
                $products = $products->orderBy('p.created_at', 'ASC');
            } elseif ($sort == 'high') {
                $products = $products->orderBy('max_price', 'DESC');
            } elseif ($sort == 'low') {
                $products = $products->orderBy('min_price', 'ASC');
            } elseif ($sort == 'discount') {
                $products = $products->orderBy('cal_discount_percentage', 'DESC');
            } elseif ($sort == 'popular') {
                $products = $products->orderBy('order_counter', 'DESC');
            } else {
                $products = $products->orderBy('p.row_order', 'ASC');
            }
            
            // Apply pagination after sorting
            $products = $products->skip($offset)->take($limit)->get();
          
            $products = $products->makeHidden(['row_order','return_status',
                'cancelable_status','till_status','description','status','is_approved','return_days','pincodes',
                'cod_allowed','pickup_location','tags','d_type','seller_slug','seller_status',
                'created_at', 'updated_at','deleted_at','image','other_images']);

            $i = 0;
            foreach ($products as $row){

                $sql = ProductVariant::select('*',
                    DB::raw("(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name"))
                    ->from('product_variants as pv')
                    ->where('pv.product_id','=',$row['id'])
                    ->orderBy('pv.status','ASC');
                $variants = $sql->get();
                $variants = $variants->makeHidden(['product_id','status','measurement_unit_id','stock_unit_id','deleted_at']);
                if (empty($variants)) {
                    continue;
                }

                CommonHelper::getProductDetails($row['id'],$user_id,false);
                $variantArray = array();
                $categoryId = $row['category_id'] ?? null;
                for ($k = 0; $k < count($variants); $k++) {
                    $variantData = CommonHelper::getProductVariant($variants[$k]['id'],$user_id, true, $categoryId);
                    
                    // Add color handling for each variant
                    if ($variantData) {
                        $rawColorValue = null;
                        if (is_array($variantData) && array_key_exists('color', $variantData)) {
                            $rawColorValue = $variantData['color'];
                        } elseif (is_object($variantData) && isset($variantData->color)) {
                            $rawColorValue = $variantData->color;
                        }

                        $colorMeta = $this->prepareVariantColorMetadata($rawColorValue);

                        if (is_array($variantData)) {
                            $variantData['color_id'] = $colorMeta['color_id'];
                            $variantData['color_name'] = $colorMeta['color_name'];
                            $variantData['color_codes'] = $colorMeta['color_codes'];
                            $variantData['color'] = $colorMeta['color_value'];
                        } elseif (is_object($variantData)) {
                            $variantData->color_id = $colorMeta['color_id'];
                            $variantData->color_name = $colorMeta['color_name'];
                            $variantData->color_codes = $colorMeta['color_codes'];
                            $variantData->color = $colorMeta['color_value'];
                        }
                    }
                    
                    array_push($variantArray, $variantData);
                }
                $products[$i]['variants'] = $variantArray;
 
                $products[$i]->rating_count =CommonHelper::productAverageRating($row['id'])['rating_count'];
                $products[$i]->average_rating =CommonHelper::productAverageRating($row['id'])['average_rating'];
                
                // Add FSSAI information
                $products[$i]->fssai_info = [
                    'product_fssai_lic_no' => $row['fssai_lic_no'] ?? '',
                    'seller_fssai_lic_no' => $row['seller_fssai_lic_no'] ?? ''
                ];

                // Add category details as array
                $products[$i]->category_details = [
                    'id' => $row['category_id'] ?? '',
                    'name' => $row['category_name'] ?? '',
                    'slug' => $row['category_slug'] ?? '',
                    'image' => !empty($row['category_image']) ? asset('storage/' . $row['category_image']) : ''
                ];

                // Get main category details for product listing
                $mainCategory = null;
                $currentCategory = Category::find($row['category_id']);
                if ($currentCategory) {
                    // If current category is already a main category (parent_id = 0)
                    if ($currentCategory->parent_id == 0) {
                        $mainCategory = $currentCategory;
                    } else {
                        // Find the main category by traversing up the hierarchy
                        $mainCategory = Category::where('id', $currentCategory->parent_id)->first();
                        while ($mainCategory && $mainCategory->parent_id != 0) {
                            $mainCategory = Category::where('id', $mainCategory->parent_id)->first();
                        }
                    }
                }

                // Add main category details as array
                $products[$i]->main_category_details = $mainCategory ? [
                    'id' => $mainCategory->id,
                    'name' => $mainCategory->name,
                    'slug' => $mainCategory->slug,
                    'image' => !empty($mainCategory->image) ? asset('storage/' . $mainCategory->image) : ''
                ] : null;
                
                $i++;
            }
           
            $productResult = Product::from('products as p')
            ->leftJoin('product_variants as pv', 'pv.product_id', '=', 'p.id')
            ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
            ->where('p.is_approved', 1)
            ->where('p.status', 1)
            ->where('s.status', 1)
            ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
            ->selectRaw('
                MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
                MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price'
            )
            ->first();
       
            $total_min_price = $productResult->min_price;
            $total_max_price = $productResult->max_price;
          
            if (!empty($products)) {
                $brands = CommonHelper::getBrandsHavingProducts();
                $sizes = CommonHelper::getProductVariantsSize();
               
                return Response::json(array(
                    'status' => 1,
                    'message' => 'success',
                    'total' => $total,
                    'total_min_price' => $total_min_price ?? 0,
                    'total_max_price' => $total_max_price ?? 0,
                    //'brands' => $brands,
                    //'sizes' => $sizes,
                    'data' => $products
                ));
            } else {
                return CommonHelper::responseError(__('no_products_found'));
            }
            

        } catch (\Exception $e) {
            Log::info("Products Error : " . $e->getMessage());
            throw $e;
            return CommonHelper::responseError("Something Went Wrong!");
        }

    }


    public function getProduct(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required_without:slug',
            'slug' => 'required_without:id',
            'latitude' => 'required',
            'longitude' => 'required'
        ], [
            'required' => 'The product :attribute field is required.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $product_id = $request->id;
        $product_slug = $request->slug;
       
        $sql = Product::with(['variants' => function ($query) {
            $query->select('*',
                DB::raw("(SELECT short_code FROM units as u WHERE u.id = stock_unit_id) as stock_unit_name")
            );
        }])->select('p.*', 'p.type as d_type', 
            's.id as seller_id', 
            's.store_name as seller_name', 
            's.slug as seller_slug', 
            's.status as seller_status', 
            's.latitude', 
            's.longitude', 
            's.logo as seller_image',
            's.street as seller_address',
            's.store_description as seller_description',
            's.created_at as seller_created_at',
            's.fssai_lic_no as seller_fssai_lic_no',
            's.fssai_certificate',
            'co.name as country_made_in', 
            'co.id as made_in_id', 
            'cities.boundary_points', 
            'cities.max_deliverable_distance', 
            'c.id as category_id',
            'c.name as category_name',
            'c.slug as category_slug',
            'c.image as category_image',
            'br.id as brand_id',
            'br.name as brand_name',
            'br.image as brand_image',
            DB::raw("GROUP_CONCAT(t.name) as tag_names"))
            ->from('products as p')
            ->leftJoin("countries as co", "p.made_in", "=", "co.id")
            ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
            ->leftJoin('cities', 's.city_id', '=', 'cities.id')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id') 
            ->leftJoin('brands as br', 'p.brand_id', '=', 'br.id')
            ->leftJoin('product_tag as pt', 'p.id', '=', 'pt.product_id')
            ->leftJoin('tags as t', 'pt.tag_id', '=', 't.id')
            ->where('s.status', 1)
            ->where('p.is_approved', 1)
            ->where(function ($query) use ($product_id, $product_slug) {
                if (isset($product_id) && $product_id != NULL) {
                    $query->where('p.id', $product_id);
                } else {
                    $query->where('p.slug', $product_slug);
                }
            })
            ->groupBy('p.id');  // Group by product ID to handle the GROUP_CONCAT
        
        $product = $sql->first();

        if ($product) {

            $product = $product->makeHidden(['row_order', 'pincodes', 'pickup_location', 'tags', 'seller_slug', 'seller_status',
                'created_at', 'updated_at', 'deleted_at', 'image', 'other_images','boundary_points','country_made_in']);

            $product->images = CommonHelper::getImages($product->id);
            $product->made_in = $product->country_made_in ?? "";

            /*if(isset($product->boundary_points) && $product->boundary_points != "") {
                $vertices_x = $product->boundary_points ? array_column(json_decode($product->boundary_points, true), "lng") : [];    // lng x-coordinates of the vertices of the polygon
                $vertices_y = $product->boundary_points ? array_column(json_decode($product->boundary_points, true), "lat") : [];    // lat y-coordinates of the vertices of the polygon
                $points_polygon = count($vertices_x);  // number vertices - zero-based array
                if (isset($request->longitude) && CommonHelper::isInPolygon($points_polygon, $vertices_x, $vertices_y, $request->longitude, $request->latitude)) {
                    $product->is_deliverable = true;
                } else {
                    $product->is_deliverable = false;
                }
            }else{
                $product->is_deliverable = false;
            }*/

            if(isset($product->max_deliverable_distance) && $product->max_deliverable_distance != 0 && $product->max_deliverable_distance != ""){
                if(CommonHelper::isDeliverable($product->max_deliverable_distance, $product->longitude, $product->latitude, $request->longitude, $request->latitude)){
                    $product->is_deliverable = true;
                }else{
                    $product->is_deliverable = false;
                }
            }else{
                $product->is_deliverable = false;
            }



            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';
            if ($user_id) {
                $fav = Favorite::where('product_id', $product->id)->where('user_id', $user_id)->first();
                $product->is_favorite = !is_null($fav) ? true : false;
            } else {
                $product->is_favorite = false;
            }
            $product->till_status = $product->till_status ?? '';
            $product->seller_name = $product->seller_name ?? '';
           if($product->indicator == 1){
                $product->indicator = 'Veg';
            }elseif($product->indicator == 2){
                $product->indicator = 'Non Veg';
            }
            else{
                $product->indicator = 'None';
            }
           
            $variants = $product->variants;

            if ($variants->count() == 0) {
                return CommonHelper::responseError(__('no_items_found'));
            }
            foreach ($variants as $key => $variant) {
                $variants = $variants->makeHidden(['product_id', 'measurement_unit_id', 'stock_unit_id', 'deleted_at']);
                if ($variants[$key]->stock <= 0 && $product->is_unlimited_stock == 0 ) {
                    $variants[$key]->status = 0;
                } else {
                    $variants[$key]->status = intval($variants[$key]->status) ?? 0;
                }
                if ($user_id) {
                    $cart = Cart::where('product_variant_id', $variants[$key]->id)
                        ->where('user_id', $user_id)->first();
                    if ($cart) {
                        $variants[$key]->cart_count = $cart->qty;
                    } else {
                        $variants[$key]->cart_count = 0;
                    }
                } else {
                    $variants[$key]->cart_count = 0;
                }
                // $taxed = ProductHelper::getTaxableAmount($variants[$key]['id']);
                // $variants[$key]['discounted_price'] = CommonHelper::doubleNumber($taxed->taxable_discounted_price ?? $variants[$key]['discounted_price']);
                // $variants[$key]['price'] = CommonHelper::doubleNumber($taxed->taxable_price ?? $variants[$key]['price']);
                // $variants[$key]['taxable_amount'] = CommonHelper::doubleNumber($taxed->taxable_amount);
                
                // Apply price hike for customer-facing views
                $originalDiscountedPrice = floatval($variants[$key]['discounted_price'] ?? 0);
                $mainPrice = floatval($variants[$key]['price'] ?? 0);
                $categoryId = $product->category_id ?? null;
                
                if ($originalDiscountedPrice > 0) {
                    $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $categoryId);
                    $variants[$key]['discounted_price'] = CommonHelper::doubleNumber($hikedPrice);
                } else {
                    $variants[$key]['discounted_price'] = CommonHelper::doubleNumber($originalDiscountedPrice);
                }
                
                $variants[$key]['price'] = CommonHelper::doubleNumber($mainPrice);
                $variants[$key]['taxable_amount'] = CommonHelper::doubleNumber($variants[$key]['discounted_price'] ?? 0);
                
                // Get tax information from database
                $tax = Tax::find($product->tax_id);
                $variants[$key]['tax_percentage'] = $tax ? $tax->percentage : 0;
                $variants[$key]['tax_title'] = $tax ? $tax->title : "";
                
                $variants[$key]->images = CommonHelper::getImages($variants[$key]->product_id, $variants[$key]->id);

                $variants[$key]->stock_unit_name = $variants[$key]->stock_unit_name ?? '';
                // show meterial 
                $material = Material::find($variants[$key]->material);
                $variants[$key]->material = $material ? $material->name : '';
                // show pattern
                $pattern = Pattern::find($variants[$key]->pattern_id);
                $variants[$key]->pattern = $pattern ? $pattern->name : '';

                $colorMeta = $this->prepareVariantColorMetadata($variants[$key]->color);
                $variants[$key]->color_id = $colorMeta['color_id'];
                $variants[$key]->color_name = $colorMeta['color_name'];
                $variants[$key]->color_codes = $colorMeta['color_codes'];
                $variants[$key]->color = $colorMeta['color_value'];
            }

            $product->variants = $variants;
            $product->fssai_lic_img = CommonHelper::getFssaiLicImg();
            
            // Structure seller data
            $product->seller = [
                'id' => $product->seller_id,
                'name' => $product->seller_name,
                'slug' => $product->seller_slug,
                'status' => $product->seller_status,
                'latitude' => $product->latitude,
                'longitude' => $product->longitude,
                'address' => $product->seller_address,
                'description' => $product->seller_description,
                'image_url' => !empty($product->seller_image) ? asset('storage/' . $product->seller_image) : '',
                'created_at' => $product->seller_created_at,
                'total_products' => Product::where('seller_id', $product->seller_id)
                    ->where('is_approved', 1)
                    ->where('status', 1)
                    ->count(),
                'fssai_lic_no' => $product->seller_fssai_lic_no,
                'fssai_certificate_url' => !empty($product->fssai_certificate) ? asset('storage/' . $product->fssai_certificate) : ''
            ];

            // Add separate FSSAI information for product and seller
            $product->fssai_info = [
                'product_fssai_lic_no' => $product->fssai_lic_no ?? '',
                'seller_fssai_lic_no' => $product->seller_fssai_lic_no ?? '',
                'seller_fssai_certificate_url' => !empty($product->fssai_certificate) ? asset('storage/' . $product->fssai_certificate) : ''
            ];

            // Structure category data
            $product->category = [
                'id' => $product->category_id,
                'name' => $product->category_name,
                'slug' => $product->category_slug,
                'image_url' => !empty($product->category_image) ? asset('storage/' . $product->category_image) : ''
            ];

            // Structure brand data
            $product->brand = [
                'id' => $product->brand_id,
                'name' => $product->brand_name,
                'image_url' => !empty($product->brand_image) ? asset('storage/' . $product->brand_image) : ''
            ];

            // Structure made_in data
            $product->made_in = [
                'id' => $product->made_in_id ?? 0,
                'name' => $product->country_made_in ?? ''
            ];

            $product->image_url = !empty($product->image) ? asset('storage/' . $product->image) : '';
            
            // Convert other_images to full URLs
            if (!empty($product->other_images)) {
                $other_images = explode(',', $product->other_images);
                $product->other_images = array_map(function($image) {
                    return asset('storage/' . $image);
                }, $other_images);
            } else {
                $product->other_images = [];
            }

            // get product specification
            $product_specification = ProductSpecification::select('id', 'value', 'attribute_id')
                ->with(['attribute:id,name,label'])
                ->where('product_id', $product->id)
                ->get()
                ->filter(function ($spec) {
                    return $spec->attribute !== null;
                })
                ->map(function ($spec) {
                    return [
                        'name' => $spec->attribute->name,
                        'label' => $spec->attribute->label,
                        'value' => $spec->value
                    ];
                });
            $product->product_specification = $product_specification;
            
            // Check if product is related to grocery (using central helper function)
            $groceryCategoryIds = CommonHelper::getGroceryCategoryIds();
            $is_for_grocery = in_array($product->category_id, $groceryCategoryIds);
            $product->is_for_grocery = $is_for_grocery;

            // Get main category details (top-level category)
            $mainCategory = null;
            $currentCategory = Category::find($product->category_id);
            if ($currentCategory) {
                // If current category is already a main category (parent_id = 0)
                if ($currentCategory->parent_id == 0) {
                    $mainCategory = $currentCategory;
                } else {
                    // Find the main category by traversing up the hierarchy
                    $mainCategory = Category::where('id', $currentCategory->parent_id)->first();
                    while ($mainCategory && $mainCategory->parent_id != 0) {
                        $mainCategory = Category::where('id', $mainCategory->parent_id)->first();
                    }
                }
            }

            // Add main category details as array
            $product->main_category_details = $mainCategory ? [
                'id' => $mainCategory->id,
                'name' => $mainCategory->name,
                'slug' => $mainCategory->slug,
                'image' => !empty($mainCategory->image) ? asset('storage/' . $mainCategory->image) : ''
            ] : null;

            // Remove individual fields that are now in nested objects
            $product = $product->makeHidden([
                'seller_id', 'seller_name', 'seller_slug', 'seller_status',
                'latitude', 'longitude', 'seller_address', 'seller_description',
                'seller_phone', 'seller_email', 'seller_image',
                'category_id', 'category_name', 'category_slug', 'category_image',
                'brand_id', 'brand_name', 'brand_image',
                'made_in_id', 'country_made_in'
            ]);

            return CommonHelper::responseWithData($product);

        } else {
            return CommonHelper::responseError(__('no_items_found'));
        }
    }

    private function findColorByNameOrCode($colorValue)
    {
        if (empty($colorValue)) {
            return null;
        }

        if (is_numeric($colorValue)) {
            return Color::find($colorValue);
        }

        // Handle comma-separated color codes (new format)
        if (strpos($colorValue, ',') !== false) {
            $colorCodesArray = explode(',', $colorValue);
            $firstColorCode = trim($colorCodesArray[0]);
            
            // Try to find colors that contain the first color code in their JSON array
            $colors = Color::all();
            foreach ($colors as $color) {
                try {
                    $colorCodes = json_decode($color->color_code, true);
                    if (is_array($colorCodes) && in_array($firstColorCode, $colorCodes)) {
                        return $color;
                    }
                } catch (\Exception $e) {
                    // If JSON decode fails, continue to next color
                    continue;
                }
            }
        }

        // First try to find by exact color_code match (for old single color codes)
        $color = Color::where('color_code', $colorValue)->first();
        if ($color) {
            return $color;
        }

        // If not found, try to find by color name
        $color = Color::where('name', $colorValue)->first();
        if ($color) {
            return $color;
        }

        // If still not found, try to find colors that contain this color code in their JSON array
        $colors = Color::all();
        foreach ($colors as $color) {
            try {
                $colorCodes = json_decode($color->color_code, true);
                if (is_array($colorCodes) && in_array($colorValue, $colorCodes)) {
                    return $color;
                }
            } catch (\Exception $e) {
                // If JSON decode fails, continue to next color
                continue;
            }
        }

        return null;
    }

    private function prepareVariantColorMetadata($rawColorValue)
    {
        $metadata = [
            'color_id' => null,
            'color_name' => '',
            'color_codes' => [],
            'color_value' => null,
        ];

        if ($rawColorValue === null || $rawColorValue === '') {
            return $metadata;
        }

        if (is_numeric($rawColorValue)) {
            $colorModel = Color::find($rawColorValue);
            if (!$colorModel) {
                return $metadata;
            }

            $metadata['color_id'] = $colorModel->id;
            $metadata['color_name'] = $colorModel->name ?? '';
            $metadata['color_codes'] = $this->normalizeColorCodes($colorModel->color_code);
            $metadata['color_value'] = implode(',', $metadata['color_codes']) ?: null;

            return $metadata;
        }

        $colorModel = $this->findColorByNameOrCode($rawColorValue);
        if ($colorModel) {
            $metadata['color_id'] = $colorModel->id;
            $metadata['color_name'] = $colorModel->name ?? '';
        }

        $metadata['color_codes'] = $this->normalizeColorCodes($rawColorValue);
        $metadata['color_value'] = implode(',', $metadata['color_codes']) ?: null;

        return $metadata;
    }

    private function normalizeColorCodes($colorCodeData)
    {
        if ($colorCodeData === null || $colorCodeData === '') {
            return [];
        }

        if (is_array($colorCodeData)) {
            return array_values(array_filter(array_map('trim', $colorCodeData), function ($value) {
                return $value !== '' && $value !== null;
            }));
        }

        if (is_string($colorCodeData)) {
            $decoded = json_decode($colorCodeData, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $this->normalizeColorCodes($decoded);
            }

            if (strpos($colorCodeData, ',') !== false) {
                return array_values(array_filter(array_map('trim', explode(',', $colorCodeData)), function ($value) {
                    return $value !== '';
                }));
            }

            return [trim($colorCodeData)];
        }

        return [];
    }

    private function formatColorCodesForFrontend($colorCodeData)
    {
        return $this->normalizeColorCodes($colorCodeData);
    }


    /* This is not using */

    public function getProductsOffline(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'product_ids' => 'required',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $product_ids = $request->product_ids;
        $where = "";

        if (isset($request['slug']) && !empty($request['slug'])) {
            $slug = $request['slug'];
            $where = " AND p.`slug` =  '$slug' ";
        }

        /*$sql = "SELECT  count(p.id) as total FROM `products` p JOIN `sellers`s ON s.id=p.seller_id WHERE p.is_approved = 1 AND p.status = 1 AND s.status = 1 AND p.id IN ($product_ids) " . $where;
        $total = \DB::select(\DB::raw($sql));
        echo $where;*/

        $sql = Product::select(DB::raw('COUNT(p.id) AS total'))
            ->from('products as p')
            ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
            ->where('p.is_approved', '=', 1)
            ->where('p.status', '=', 1)
            ->where('s.status', '=', 1)
            ->whereIn('p.id', explode(',', $product_ids));
        if ($where != "") {
            $sql = $sql->whereRaw($where);
        }
        $total = $sql->first();
        //dd($total);
        if ($total->count() > 0) {
            $total = $total->total;
        } else {
            $total = 0;
        }

        /*$sql = "SELECT p.*,s.name as seller_name,s.status as seller_status
            FROM `products` p
                JOIN `sellers`s ON s.id=p.seller_id
        WHERE p.is_approved = 1 AND p.status = 1 AND s.status = 1 AND p.id IN ($product_ids)" . $where;
        $records = \DB::select(\DB::raw($sql));
        $records = json_decode(json_encode($records), true);*/

        $sql = Product::with('images')->select('p.*', 's.name as seller_name', 's.status as seller_status')
            ->from('products as p')
            ->leftJoin('sellers as s', 's.id', '=', 'p.seller_id')
            ->where('p.is_approved', '=', 1)
            ->where('p.status', '=', 1)
            ->where('s.status', '=', 1)
            ->whereIn('p.id', explode(',', $product_ids));
        if ($where != "") {
            $sql = $sql->whereRaw($where);
        }
        $records = $sql->get()->toarray();
        //$records = json_decode(json_encode($records), true);
        //dd($records);

        $products = array();
        $i = 0;
        foreach ($records as $row) {

            /* $sql = "SELECT *,(SELECT short_code FROM units u WHERE u.id=pv.measurement_unit_id) as measurement_unit_name,
                     (SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name
                 FROM product_variants pv
                 WHERE pv.product_id=" . $row['id'] . " ORDER BY `pv`.`status` ASC";

             $variants = \DB::select(\DB::raw($sql));
             $variants = json_decode(json_encode($variants), true);*/

            $sql = ProductVariant::with('images')->select('*',
                DB::raw("(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name"))
                ->from('product_variants as pv')
                ->where('pv.product_id', '=', $row['id'])
                ->orderBy('pv.status', 'ASC');
            $variants = $sql->get()->toarray();

            if (empty($variants)) {
                continue;
            }

            $row['is_item_deliverable'] = true;
            unset($row['type']);
            $row['seller_name'] = !empty($row['seller_name']) ? $row['seller_name'] : "";
            $row['pincodes'] = (isset($row['pincodes']) == null) ? "" : $row['pincodes'];
            $row['is_approved'] = (isset($row['is_approved']) == null) ? "" : $row['is_approved'];
            $row['seller_id'] = (isset($row['seller_id']) == null) ? "" : $row['seller_id'];

            // Other images also taken with relation
            /*$otherImages = ProductImages::where('product_id',$row['id'])->where('product_variant_id',0)->get();
            $row['other_images'] = (empty($otherImages)) ? array() : $otherImages;
            for ($j = 0; $j < count($row['other_images']); $j++) {
                $row['other_images'][$j] = asset('storage/'.$row['other_images'][$j]['image']);
            }
            $row['image'] = asset('storage/'.$row['image']);*/

            if ($row['tax_id'] == 0) {
                $row['tax_title'] = "";
                $row['tax_percentage'] = "0";
            } else {

                $tax1 = Tax::find($row['tax_id']);
                $row['tax_title'] = (!empty($tax1['title'])) ? $tax1['title'] : "";
                $row['tax_percentage'] = (!empty($tax1['percentage'])) ? $tax1['percentage'] : "0";
            }

            $row['is_favorite'] = false;

            $products[$i] = $row;

            for ($k = 0; $k < count($variants); $k++) {

                // images also taken with relation
                /*$variantImages = ProductImages::where('product_id',$row['id'])->where('product_variant_id',$variants[$k]['id'])->get();
                $variants[$k]['images'] = (empty($variantImages)) ? array() :$variantImages;
                for ($j = 0; $j < count($variantImages); $j++) {
                    //$variants[$k]['images'][$j] = !empty(DOMAIN_URL . $variants[$k]['images'][$j]) ? DOMAIN_URL . $variants[$k]['images'][$j] : "";
                    $variants[$k]['images'][$j] = asset('storage/'.$variantImages[$j]['image']);
                }*/

                if ($variants[$k]['stock'] <= 0) {
                    $variants[$k]['status'] = 'Sold Out';
                } else {
                    $variants[$k]['status'] = $variants[$k]['status'];
                }

                $variants[$k]['cart_count'] = "0";
            }

            $products[$i]['variants'] = $variants;
            $i++;
        }

        if (!empty($products)) {
            $response['total'] = $total;
            $response['data'] = array_values($products);
            return CommonHelper::responseWithData($response);
        } else {
            return CommonHelper::responseError(__('no_items_found'));
        }
    }

    public function getVariantsOffline(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'variant_ids' => 'required',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }


        $variant_ids = $request->variant_ids;
        $where = "";

        if (isset($request['slug']) && !empty($request['slug'])) {
            $slug = $request['slug'];
            $where = " AND p.`slug` = '$slug' ";
        }

        $sql = "SELECT  count(pv.id) as total FROM product_variants pv JOIN products p ON p.id=pv.product_id JOIN sellers s ON s.id=p.seller_id where pv.id IN ($variant_ids) and p.is_approved = 1 AND p.status = 1 AND s.status = 1 " . $where;
        $total = \DB::select(\DB::raw($sql));
        if (count($total) > 0) {
            $total = $total[0]->total;
        } else {
            $total = 0;
        }

        $sql = "SELECT pv.id as product_variant_id,pv.*,p.tax_id FROM product_variants pv JOIN products p ON p.id=pv.product_id where pv.id IN ($variant_ids)" . $where;
        $records = \DB::select(\DB::raw($sql));
        $records = json_decode(json_encode($records), true);
        $i = 0;
        $j = 0;


        foreach ($records as $row) {

            unset($records[$i]['images']);
            $sql = "select pv.*,p.*,s.name as seller_name,p.type as d_type,s.status as seller_status,pv.measurement,(select short_code from units u where u.id=pv.stock_unit_id) as units,(Select short_code from units su where su.id=pv.stock_unit_id) as stock_unit_name from product_variants pv left join products p on p.id=pv.product_id JOIN sellers s ON s.id=p.seller_id where pv.id=" . $row['product_variant_id'];

            $item = \DB::select(\DB::raw($sql));
            $item = json_decode(json_encode($item), true);
            $res[$i]['item'] = $item;

            for ($k = 0; $k < count($res[$i]['item']); $k++) {
                /*if (!empty($pincode_id) || $pincode_id != "") {
                    $pincodes = ($res[$i]['item'][$k]['d_type'] == "all") ? "" : $res[$i]['item'][$k]['pincodes'];

                    $pincodes = explode(',', $pincodes);
                    if ($res[$i]['item'][$k]['d_type'] == "all") {
                        $res[$i]['item'][$k]['is_item_deliverable'] = true;
                    } else if ($res[$i]['item'][$k]['d_type'] == "included") {
                        if (in_array($pincode_id, $pincodes)) {
                            $res[$i]['item'][$k]['is_item_deliverable']  = true;
                        } else {
                            $res[$i]['item'][$k]['is_item_deliverable']  = false;
                        }
                    } else if ($res[$i]['item'][$k]['d_type'] == "excluded") {

                        if (in_array($pincode_id, $pincodes)) {
                            $res[$i]['item'][$k]['is_item_deliverable']  = false;
                        } else {
                            $res[$i]['item'][$k]['is_item_deliverable']  = true;
                        }
                    }
                } else {
                    $res[$i]['item'][$k]['is_item_deliverable'] = false;
                }*/
                $res[$i]['item'][$k]['is_item_deliverable'] = true;


                $variantImages = ProductImages::where('product_id', $row['id'])->where('product_variant_id', $res[$i]['item'][$k]['id'])->get();
                $res[$i]['item'][$k]['images'] = (empty($variantImages)) ? array() : $variantImages;

                for ($j = 0; $j < count($variantImages); $j++) {
                    $res[$i]['item'][$k]['images'][$j] = asset('storage/' . $variantImages[$j]['image']);;
                }

                $res[$i]['item'][$k]['cart_count'] = "0";

                $otherImages = ProductImages::where('product_id', $res[$i]['item'][$k]['id'])->where('product_variant_id', 0)->get();
                //$res[$i]['item'][$k]['other_images'] = empty($otherImages) ? array() : $res[$i]['item'][$k]['other_images'];
                for ($l = 0; $l < count($otherImages); $l++) {
                    $res[$i]['item'][$k]['other_images'][$l] = asset('storage/' . $otherImages[$l]['image']);;
                }

                if ($row['tax_id'] == 0) {
                    $res[$i]['item'][$k]['tax_title'] = "";
                    $res[$i]['item'][$k]['tax_percentage'] = "0";
                } else {
                    $tax1 = Tax::find($row['tax_id']);
                    $row['tax_title'] = (!empty($tax1['title'])) ? $tax1['title'] : "";
                    $row['tax_percentage'] = (!empty($tax1['percentage'])) ? $tax1['percentage'] : "0";
                }
            }

            for ($j = 0; $j < count($res[$i]['item']); $j++) {
                //$res[$i]['item'][$j]['image'] = !empty($res[$i]['item'][$j]['image']) ? DOMAIN_URL . $res[$i]['item'][$j]['image'] : "";
                $res[$i]['item'][$j]['image'] = !empty($res[$i]['item'][$j]['image']) ? asset('storage/' . $res[$i]['item'][$j]['image']) : "";
            }
            $i++;
        }
        if (!empty($res)) {
            $response['total'] = $total;
            $response['data'] = array_values($res);
            return CommonHelper::responseWithData($response);
        } else {
            return CommonHelper::responseError(__('no_items_found'));
        }
    }


    public function getSimilarProducts(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
            'category_id' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';


        $product_id = $request['product_id'];
        $category_id = $request['category_id'];
        $latitude = floatval($request->latitude);
        $longitude = floatval($request->longitude);
        $productRadius = env('PRODUCT_RADIUS', 4);


        $limit = $request->get('limit', 6);
        $offset = 0;
        $order = "RAND()";
        $where = '';
        
        // Add distance filter for 4 km radius
        $distanceFilter = " AND ROUND(6371 * acos(cos(radians($latitude)) * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians($longitude)) + sin(radians($latitude)) * sin(radians(s.latitude))), 2) <= $productRadius";



        $sql = "SELECT count(p.id) as total FROM `products` p JOIN `sellers`s ON s.id=p.seller_id where p.id != $product_id AND p.category_id = $category_id AND p.is_approved = 1 AND p.status = 1 and s.status = 1 $distanceFilter $where ORDER BY $order LIMIT $offset,$limit";
        $total = \DB::select(\DB::raw($sql));
        if (count($total) > 0) {
            $total = $total[0]->total;
        } else {
            $total = 0;
        }


        $rows = array();

        $sql = "SELECT p.*,s.name as seller_name,s.status as seller_status,(SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id=p.id) as price FROM products p  JOIN sellers s on s.id=p.seller_id where p.id != $product_id and p.status=1  and p.is_approved = 1 and  s.status = 1 and category_id = $category_id $distanceFilter $where ORDER BY $order LIMIT $offset,$limit";
        $res = \DB::select(\DB::raw($sql));
        $res = json_decode(json_encode($res), true);

        if (!empty($res)) {
            foreach ($res as $row) {
                $tempRow['id'] = $row['id'];
                $tempRow['seller_id'] = $row['seller_id'];
                $tempRow['seller_name'] = $row['seller_name'];
                $tempRow['tax_id'] = $row['tax_id'];
                $tempRow['row_order'] = $row['row_order'];
                $tempRow['name'] = $row['name'];
                $tempRow['slug'] = $row['slug'];
                $tempRow['category_id'] = $row['category_id'];

                $tempRow['indicator'] = $row['indicator'];
                $tempRow['manufacturer'] = $row['manufacturer'];
                $tempRow['made_in'] = $row['made_in'];
                $tempRow['return_status'] = $row['return_status'];
                $tempRow['cancelable_status'] = $row['cancelable_status'];
                $tempRow['till_status'] = $row['till_status'];
                $tempRow['seller_status'] = $row['seller_status'];
                $tempRow['date_added'] = $row['created_at'];
                $tempRow['price'] = $row['price'];
                $tempRow['type'] = $row['type'];
                $tempRow['pincodes'] = $row['pincodes'];
                $tempRow['is_approved'] = $row['is_approved'];
                $tempRow['return_days'] = $row['return_days'];
                $tempRow['image'] = (!empty($row['image'])) ? asset('storage/' . $row['image']) : '';

                $otherImages = ProductImages::where('product_id', $row['id'])->where('product_variant_id', 0)->get();
                if (!empty($otherImages)) {
                    for ($j = 0; $j < count($otherImages); $j++) {
                        $tempRow['other_images'][$j] = asset('storage/' . $otherImages[$j]['image']);
                    }
                } else {
                    $tempRow['other_images'] = array();
                }

                if ($row['tax_id'] == 0) {
                    $tempRow['tax_title'] = "";
                    $tempRow['tax_percentage'] = "0";
                } else {

                    $tax1 = Tax::find($row['tax_id']);
                    $tempRow['tax_title'] = $tax1['title'];
                    $tempRow['tax_percentage'] = $tax1['percentage'];

                }

                if ($user_id) {
                    $fav = Favorite::where('product_id', $row['id'])->where('user_id', $user_id)->first();
                    $row['is_favorite'] = !is_null($fav) ? true : false;
                } else {
                    $row['is_favorite'] = false;
                }

                $tempRow['description'] = $row['description'];
                $tempRow['status'] = $row['status'];

                $sql1 = "SELECT *,(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as measurement_unit_name,(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name FROM product_variants pv WHERE pv.product_id=" . $row['id'] . " ORDER BY pv.status ASC";
                $variants = \DB::select(\DB::raw($sql1));
                $variants = json_decode(json_encode($variants), true);
                if (empty($variants)) {
                    continue;
                }
                for ($k = 0; $k < count($variants); $k++) {
                    $variantImages = ProductImages::where('product_id', $row['id'])->where('product_variant_id', $variants[$k]['id'])->get();
                    $variants[$k]['images'] = (empty($variantImages)) ? array() : $variantImages;
                    for ($j = 0; $j < count($variantImages); $j++) {
                        $variants[$k]['images'][$j] = !empty($variantImages[$j]['image']) ? asset('storage/' . $variantImages[$j]['image']) : "";
                    }

                    $cart = Cart::where('product_variant_id', $variants[$k]['id'])->where('user_id', $user_id)->first();
                    if ($cart) {
                        $variants[$k]['cart_count'] = $cart['qty'];
                    } else {
                        $variants[$k]['cart_count'] = "0";
                    }
                    
                    // Apply price hike for customer-facing views
                    $originalDiscountedPrice = floatval($variants[$k]['discounted_price'] ?? 0);
                    $mainPrice = floatval($variants[$k]['price'] ?? 0);
                    if ($originalDiscountedPrice > 0) {
                        $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $category_id);
                        $variants[$k]['discounted_price'] = CommonHelper::doubleNumber($hikedPrice);
                    } else {
                        $variants[$k]['discounted_price'] = CommonHelper::doubleNumber($originalDiscountedPrice);
                    }
                    $variants[$k]['price'] = CommonHelper::doubleNumber($mainPrice);
                    $variants[$k]['taxable_amount'] = CommonHelper::doubleNumber($variants[$k]['discounted_price'] ?? 0);
                }
                $tempRow['variants'] = $variants;
                $rows[] = $tempRow;

            }

            $response['total'] = $total;
            $response['data'] = $rows;
            return CommonHelper::responseWithData($response);
        } else {
            return CommonHelper::responseError(__('data_not_found'));
        }
    }

    public function getSearchProducts(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'search' => 'required',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';

        $limit = $request->get('limit', 10);
        $offset = $request->get('offset', 0);

        $sort = $request->get('sort', 'id');
        $order = $request->get('order', 'DESC');

        // Check if Meilisearch is enabled
        $meilisearchService = app(\App\Services\MeilisearchService::class);
        $useMeilisearch = $meilisearchService->isEnabled();

        if ($useMeilisearch) {
            // Use Meilisearch for search
            $searchOptions = [
                'limit' => $limit,
                'offset' => $offset,
                'is_approved' => 1,
                'status' => 1,
                'seller_status' => 1,
            ];

            // Add seller_id filter if provided
            if (isset($request['seller_id']) && !empty($request['seller_id']) && is_numeric($request['seller_id'])) {
                $searchOptions['seller_id'] = $request['seller_id'];
            }

            // Add geo location search (required for 4 km radius filtering)
            if ($request->has('latitude') && $request->has('longitude')) {
                $searchOptions['latitude'] = $request->get('latitude');
                $searchOptions['longitude'] = $request->get('longitude');
                // Default to 4 km radius if not provided
                $searchOptions['radius'] = $request->has('radius') ? $request->get('radius') : env('PRODUCT_RADIUS', 4);
            } else {
                return CommonHelper::responseError('Latitude and longitude are required for product search.');
            }

            // Add sorting
            if ($sort && $order) {
                $searchOptions['sort'] = $sort . ':' . strtolower($order);
            }

            $searchResults = $meilisearchService->search($request->get('search'), $searchOptions);

            if ($searchResults && isset($searchResults['hits']) && !empty($searchResults['hits'])) {
                $productIds = array_column($searchResults['hits'], 'id');
                
                if (empty($productIds)) {
                    return CommonHelper::responseError(__('no_products_available'));
                }

                // Get products with all relationships
                // Sanitize product IDs to prevent SQL injection
                $productIds = array_map('intval', $productIds);
                $productIds = array_filter($productIds, function($id) {
                    return $id > 0;
                });
                
                if (empty($productIds)) {
                    return CommonHelper::responseError(__('no_products_available'));
                }
                
                // Use Eloquent query builder for safer query
                $latitude = floatval($request->latitude);
                $longitude = floatval($request->longitude);
                $productRadius = env('PRODUCT_RADIUS', 4);
                
                $query = \DB::table('products as p')
                    ->select('p.*', 's.name as seller_name', 's.status as seller_status', 's.fssai_lic_no as seller_fssai_lic_no')
                    ->join('sellers as s', 's.id', '=', 'p.seller_id')
                    ->whereIn('p.id', $productIds)
                    // Apply distance filter to ensure products are within radius
                    ->whereRaw("ROUND(6371 * acos(cos(radians($latitude)) * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians($longitude)) + sin(radians($latitude)) * sin(radians(s.latitude))), 2) <= $productRadius");
                
                $res = $query->orderByRaw('FIELD(p.id, ' . implode(',', $productIds) . ')')
                    ->get()
                    ->toArray();
                $res = json_decode(json_encode($res), true);
                $total = $searchResults['total'];
            } else {
                // Log why Meilisearch failed
                \Log::warning('Meilisearch search failed or returned no results', [
                    'search' => $request->get('search'),
                    'searchResults' => $searchResults,
                    'enabled' => $meilisearchService->isEnabled()
                ]);
                // Fallback to regular search if Meilisearch fails
                $useMeilisearch = false;
            }
        }

        // Fallback to regular database search
        if (!$useMeilisearch) {
            // Require latitude/longitude for distance filtering
            if (!$request->has('latitude') || !$request->has('longitude')) {
                return CommonHelper::responseError('Latitude and longitude are required for product search.');
            }
            
            $latitude = floatval($request->latitude);
            $longitude = floatval($request->longitude);
            $productRadius = env('PRODUCT_RADIUS', 4);
            
            $where = '';
            if (isset($request['search']) && $request['search'] != '') {
                $search = $request['search'];
                $search = str_replace(' ', '%', $search);
                $where = " AND (p.`id` like '%" . $search . "%' OR p.`name` like '%" . $search . "%' OR p.`image` like '%" . $search . "%' OR p.`slug` like '%" . $search . "%' OR p.`description` like '%" . $search . "%')";
            }
            
            // Add seller_id filter if provided
            if (isset($request['seller_id']) && !empty($request['seller_id']) && is_numeric($request['seller_id'])) {
                $where .= " AND p.`seller_id` = " . $request['seller_id'];
            }
            
            // Add distance filter for 4 km radius
            $distanceFilter = " AND ROUND(6371 * acos(cos(radians($latitude)) * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians($longitude)) + sin(radians($latitude)) * sin(radians(s.latitude))), 2) <= $productRadius";
            
            /*if (isset($_POST['pincode_id']) && $_POST['pincode_id'] != "") {
                $pincode_id = $_POST['pincode_id'];
                $where .=  " AND (p.type='included' and FIND_IN_SET('$pincode_id', p.pincodes) OR (p.type='excluded' and NOT FIND_IN_SET('$pincode_id', p.pincodes)) or p.type='all')";
            }*/

            $sql = "SELECT COUNT(p.id) as total FROM `products`p JOIN `sellers` s ON s.id=p.seller_id WHERE p.is_approved = 1 AND p.status = 1 AND s.status = 1 " . $distanceFilter . $where;

            $total = \DB::select(\DB::raw($sql));
            if (count($total) > 0) {
                $total = $total[0]->total;
            } else {
                $total = 0;
            }

            $sql = "SELECT p.*,s.name as seller_name,s.status as seller_status,s.fssai_lic_no as seller_fssai_lic_no FROM `products`p JOIN sellers s ON s.id=p.seller_id WHERE p.is_approved = 1 AND p.status = 1 AND s.status = 1 " . $distanceFilter . $where . " ORDER BY p." . $sort . " " . $order . " LIMIT " . $limit . " OFFSET " . $offset;
            $res = \DB::select(\DB::raw($sql));
            $res = json_decode(json_encode($res), true);
        }

        $products = array();
        $i = 0;

        foreach ($res as $row) {
            $sql = "SELECT *,(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as measurement_unit_name,(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name FROM product_variants pv WHERE pv.product_id=" . $row['id'] . " ORDER BY pv.status ASC";
            $variants = \DB::select(\DB::raw($sql));
            $variants = json_decode(json_encode($variants), true);
            if (empty($variants)) {
                continue;
            }

            if ($user_id) {
                $fav = Favorite::where('product_id', $row['id'])->where('user_id', $user_id)->first();
                $row['is_favorite'] = !is_null($fav) ? true : false;
            } else {
                $row['is_favorite'] = false;
            }


            $row['type'] = (isset($row['type']) == null) ? "" : $row['type'];
            $row['pincodes'] = (isset($row['pincodes']) == null) ? "" : $row['pincodes'];
            $row['is_approved'] = (isset($row['is_approved']) == null) ? "" : $row['is_approved'];
            $row['seller_id'] = (isset($row['seller_id']) == null) ? "" : $row['seller_id'];

            $otherImages = ProductImages::where('product_id', $row['id'])->where('product_variant_id', 0)->get();
            $row['other_images'] = (empty($otherImages)) ? array() : $otherImages;
            for ($j = 0; $j < count($otherImages); $j++) {
                $row['other_images'][$j] = asset('storage/' . $row['other_images'][$j]['image']);
            }
            if ($row['tax_id'] == 0) {
                $row['tax_title'] = "";
                $row['tax_percentage'] = "0";
            } else {
                $tax1 = Tax::find($row['tax_id']);
                $row['tax_title'] = (!empty($tax1['title'])) ? $tax1['title'] : "";
                $row['tax_percentage'] = (!empty($tax1['percentage'])) ? $tax1['percentage'] : "0";
            }
            $row['image'] = asset('storage/' . $row['image']);
            
            // Add FSSAI information
            $row['fssai_info'] = [
                'product_fssai_lic_no' => $row['fssai_lic_no'] ?? '',
                'seller_fssai_lic_no' => $row['seller_fssai_lic_no'] ?? ''
            ];
            
            $product[$i] = $row;
            $categoryId = $row['category_id'] ?? null;
            for ($k = 0; $k < count($variants); $k++) {
                $variantImages = ProductImages::where('product_id', $row['id'])->where('product_variant_id', $variants[$k]['id'])->get();
                $variants[$k]['images'] = (empty($variantImages)) ? array() : $variantImages;
                for ($j = 0; $j < count($variantImages); $j++) {
                    //$variants[$k]['images'][$j] = !empty(DOMAIN_URL . $variants[$k]['images'][$j]) ? DOMAIN_URL . $variants[$k]['images'][$j] : "";
                    $variants[$k]['images'][$j] = asset('storage/' . $variantImages[$j]['image']);
                }

                $cart = null;
                if ($user_id && auth()->check()) {
                    $cart = Cart::where('product_variant_id', $variants[$k]['id'])->where('user_id', $user_id)->first();
                }
                if ($cart) {
                    $variants[$k]['cart_count'] = $cart['qty'];
                } else {
                    $variants[$k]['cart_count'] = "0";
                }
                
                // Apply price hike for customer-facing views
                $originalDiscountedPrice = floatval($variants[$k]['discounted_price'] ?? 0);
                $mainPrice = floatval($variants[$k]['price'] ?? 0);
                if ($originalDiscountedPrice > 0) {
                    $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $categoryId);
                    $variants[$k]['discounted_price'] = CommonHelper::doubleNumber($hikedPrice);
                } else {
                    $variants[$k]['discounted_price'] = CommonHelper::doubleNumber($originalDiscountedPrice);
                }
                $variants[$k]['price'] = CommonHelper::doubleNumber($mainPrice);
                $variants[$k]['taxable_amount'] = CommonHelper::doubleNumber($variants[$k]['discounted_price'] ?? 0);
            }
            $product[$i]['variants'] = $variants;
            $i++;
        }
        if (empty($product)) {
            return CommonHelper::responseError(__('no_products_available'));
        } else {
            $response['total'] = $total;
            $response['data'] = array_values($product);
            return CommonHelper::responseWithData($response);
        }
    }

    public function getAllProductNames(Request $request)
    {

        $sql = "SELECT p.name FROM `products` p JOIN sellers s on s.id = p.seller_id where p.is_approved = 1 AND p.status = 1 AND s.status = 1";
        $res = \DB::select(\DB::raw($sql));
        $res = json_decode(json_encode($res), true);

        $rows = $tempRow = $blog_array = $blog_array1 = array();
        foreach ($res as $row) {
            $tempRow['name'] = $row['name'];
            $rows[] = $tempRow;
        }
        $names = array_column($rows, 'name');

        $pr_names = implode(",", $names);
        $pr_name = explode(",", $pr_names);

        return CommonHelper::responseWithData($pr_name);
    }

    /**
     * Get product search suggestions (autocomplete)
     */
    public function getSearchSuggestions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'search' => 'required|string|min:1',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $limit = $request->get('limit', 10);
        $searchQuery = $request->get('search', '');

        // Check if Meilisearch is enabled
        $meilisearchService = app(\App\Services\MeilisearchService::class);
        $useMeilisearch = $meilisearchService->isEnabled();

        $suggestions = [];

        if ($useMeilisearch) {
            // Use Meilisearch for suggestions
            $searchOptions = [
                'limit' => $limit,
                'is_approved' => 1,
                'status' => 1,
                'seller_status' => 1,
            ];

            // Add geo location search if provided
            if ($request->has('latitude') && $request->has('longitude')) {
                $searchOptions['latitude'] = $request->get('latitude');
                $searchOptions['longitude'] = $request->get('longitude');
                if ($request->has('radius')) {
                    $searchOptions['radius'] = $request->get('radius'); // in kilometers
                }
            }

            $searchResults = $meilisearchService->getSuggestions($searchQuery, $searchOptions);

            if ($searchResults && isset($searchResults['hits'])) {
                foreach ($searchResults['hits'] as $hit) {
                    $suggestions[] = [
                        'id' => $hit['id'] ?? null,
                        'name' => $hit['name'] ?? '',
                        'slug' => $hit['slug'] ?? '',
                        'image_url' => $hit['image_url'] ?? '',
                        'price' => $hit['min_discounted_price'] ?? $hit['min_price'] ?? null,
                        'category_name' => $hit['category_name'] ?? '',
                        'seller_store_name' => $hit['seller_store_name'] ?? '',
                    ];
                }
            }
        } else {
            // Fallback to database search
            // Require latitude/longitude for distance filtering
            if (!$request->has('latitude') || !$request->has('longitude')) {
                return CommonHelper::responseError('Latitude and longitude are required for product suggestions.');
            }
            
            $latitude = floatval($request->latitude);
            $longitude = floatval($request->longitude);
            $productRadius = env('PRODUCT_RADIUS', 4);
            
            $sql = "SELECT p.id, p.name, p.slug, p.image, c.name as category_name, s.store_name as seller_store_name 
                    FROM `products` p 
                    JOIN sellers s ON s.id = p.seller_id 
                    LEFT JOIN categories c ON c.id = p.category_id
                    WHERE p.is_approved = 1 AND p.status = 1 AND s.status = 1 
                    AND (p.name LIKE '%" . $searchQuery . "%' OR p.slug LIKE '%" . $searchQuery . "%')
                    AND ROUND(6371 * acos(cos(radians($latitude)) * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians($longitude)) + sin(radians($latitude)) * sin(radians(s.latitude))), 2) <= $productRadius
                    LIMIT " . $limit;
            
            $res = \DB::select(\DB::raw($sql));
            $res = json_decode(json_encode($res), true);

            foreach ($res as $row) {
                // Get minimum price from variants
                $variant = ProductVariant::where('product_id', $row['id'])
                    ->where('status', 1)
                    ->orderByRaw('IF(discounted_price > 0, discounted_price, price) ASC')
                    ->first();
                
                $price = null;
                if ($variant) {
                    $categoryId = $row['category_id'] ?? null;
                    $originalPrice = $variant->discounted_price > 0 ? $variant->discounted_price : $variant->price;
                    if ($variant->discounted_price > 0) {
                        // Apply price hike
                        $hikedPrice = CommonHelper::applyPriceHike($variant->discounted_price, $variant->price, $categoryId);
                        $price = $hikedPrice;
                    } else {
                        $price = $originalPrice;
                    }
                }

                $suggestions[] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'slug' => $row['slug'] ?? '',
                    'image_url' => $row['image'] ? asset('storage/' . $row['image']) : '',
                    'price' => $price,
                    'category_name' => $row['category_name'] ?? '',
                    'seller_store_name' => $row['seller_store_name'] ?? '',
                ];
            }
        }

        // Return suggestions even if empty (for better UX in autocomplete)
        return CommonHelper::responseWithData($suggestions, count($suggestions));
    }

    /**
     * Proxy search API - Meilisearch only (no database fallback)
     */
    public function proxySearch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'search' => 'required|string|min:1',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $limit = $request->get('limit', 20);
        $offset = $request->get('offset', 0);
        $sort = $request->get('sort', 'id');
        $order = $request->get('order', 'DESC');

        $meilisearchService = app(\App\Services\MeilisearchService::class);
        
        if (!$meilisearchService->isEnabled()) {
            return CommonHelper::responseError('Meilisearch is not enabled', 503);
        }

        $searchOptions = [
            'limit' => $limit,
            'offset' => $offset,
            'is_approved' => 1,
            'status' => 1,
            'seller_status' => 1,
        ];

        // Add geo location search (required for 4 km radius filtering)
        if ($request->has('latitude') && $request->has('longitude')) {
            $searchOptions['latitude'] = $request->get('latitude');
            $searchOptions['longitude'] = $request->get('longitude');
            // Default to 4 km radius if not provided
            $searchOptions['radius'] = $request->has('radius') ? $request->get('radius') : env('PRODUCT_RADIUS', 4);
        } else {
            return CommonHelper::responseError('Latitude and longitude are required for product search.');
        }
        
        // Add seller_id filter if provided
        if (isset($request['seller_id']) && !empty($request['seller_id']) && is_numeric($request['seller_id'])) {
            $searchOptions['seller_id'] = $request['seller_id'];
        }

        // Add sorting
        if ($sort && $order) {
            $searchOptions['sort'] = $sort . ':' . strtolower($order);
        }

        $searchResults = $meilisearchService->search($request->get('search'), $searchOptions);

        if (!$searchResults || !isset($searchResults['hits'])) {
            return CommonHelper::responseError('Meilisearch search failed', 500);
        }


        // Return Meilisearch results directly
        return CommonHelper::responseWithData([
            'hits' => $searchResults['hits'],
            'total' => $searchResults['total'] ?? 0,
            'offset' => $searchResults['offset'] ?? $offset,
            'limit' => $searchResults['limit'] ?? $limit,
        ], $searchResults['total'] ?? 0);
    }

    /**
     * Proxy suggestions API - Meilisearch only (no database fallback)
     */
    public function proxySuggestions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'search' => 'required|string|min:1',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $limit = $request->get('limit', 10);
        $searchQuery = $request->get('search', '');

        $meilisearchService = app(\App\Services\MeilisearchService::class);
        
        if (!$meilisearchService->isEnabled()) {
            return CommonHelper::responseError('Meilisearch is not enabled', 503);
        }

        $searchOptions = [
            'limit' => $limit,
            'is_approved' => 1,
            'status' => 1,
            'seller_status' => 1,
        ];

        // Add geo location search if provided (required for 4 km radius filtering)
        if ($request->has('latitude') && $request->has('longitude')) {
            $searchOptions['latitude'] = $request->get('latitude');
            $searchOptions['longitude'] = $request->get('longitude');
            // Default to 4 km radius if not provided
            $searchOptions['radius'] = $request->has('radius') ? $request->get('radius') : env('PRODUCT_RADIUS', 4);
        } else {
            return CommonHelper::responseError('Latitude and longitude are required for product suggestions.');
        }

        $searchResults = $meilisearchService->getSuggestions($searchQuery, $searchOptions);

        if (!$searchResults || !isset($searchResults['hits'])) {
            return CommonHelper::responseError('Meilisearch suggestions failed', 500);
        }

        // Format suggestions
        $suggestions = [];
        foreach ($searchResults['hits'] as $hit) {
            $suggestions[] = [
                'id' => $hit['id'] ?? null,
                'name' => $hit['name'] ?? '',
                'slug' => $hit['slug'] ?? '',
                'image_url' => $hit['image_url'] ?? '',
                'price' => $hit['min_discounted_price'] ?? $hit['min_price'] ?? null,
                'category_name' => $hit['category_name'] ?? '',
                'seller_store_name' => $hit['seller_store_name'] ?? '',
            ];
        }

        return CommonHelper::responseWithData($suggestions, count($suggestions));
    }
    public function productRatingSave(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // 'user_id' => 'required',
            'rate' => 'required',
            'product_id' => ['required', Rule::unique('product_ratings')->where(function ($query) use ($request) {
                return $query->where('user_id', auth()->user()->id);
            })],
            'image.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
      
        $product_rating = new ProductRating();
        $product_rating->product_id = $request->product_id;
        $product_rating->user_id = auth()->user()->id;
        $product_rating->rate = $request->rate;
        $product_rating->review = $request->review ?? ''; // Default to empty string if review is not provided
        $product_rating->status = 1;
        $product_rating->save();
        if ($request->hasFile('image')) {
            CommonHelper::uploadRatingImages($request->file('image'),$product_rating->id);
        }
        $data = ProductRating::with('user','images')->where('id', $product_rating->id )->get();
        return CommonHelper::responseSuccessWithData("Product Rating Saved Successfully!",$data);
        
    }

    public function productRatingEdit(Request $request){
        $id=$request->id;
        $product_rating = ProductRating::with('images')->where('id',$id)->first();
        //log::info('product edit function :=> ',[$product]);
        if(!$product_rating){
            return CommonHelper::responseError("Product Rating Not found!");
        }
        return CommonHelper::responseWithData($product_rating);
    }

    public function productRatingUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
           // 'user_id' => 'required',
            'rate' => 'required',
            // 'product_id' => ['required', Rule::unique('product_ratings')->where(function ($query) use ($request) {
            //     return $query->where('user_id', $request->user_id)->where('id', '!=', $request->id);
            // })],
            'image.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $product_image_ids = json_decode($request->deleteImageIds);
        // Check if $product_image_ids is not null and is an array or countable
        if (!is_null($product_image_ids) && (is_array($product_image_ids) || $product_image_ids instanceof Countable)) {
            // Check if $product_image_ids is not empty
            if (count($product_image_ids) !== 0) {
                foreach ($product_image_ids as $index => $product_image_id) {
                    $image = RatingImages::find($product_image_id);
                    if ($image) {
                        // Uncomment the line below if you want to delete the image file
                        // Storage::disk('public')->delete($image->image);
        
                        $image->delete();
                    }
                }
            } 
        } 
        $product_rating = ProductRating::find($request->id);
        // $product_rating->product_id = $request->product_id;
        // $product_rating->user_id = $request->user_id;
        $product_rating->rate = $request->rate;
        $product_rating->review = $request->review ?? ''; // Default to empty string if review is not provided
        $product_rating->status = 1;
        $product_rating->save();
        if ($request->hasFile('image')) {
            CommonHelper::uploadRatingImages($request->file('image'),$product_rating->id);
        }
        $data = ProductRating::with('user','images')->where('id', $request->id )->get();
        return CommonHelper::responseSuccessWithData("Product Updated Successfully!",$data);
    }

    public function productRatingsList(Request $request)
    {
        $limit = $request->get('limit', 10);
        $offset = $request->get('offset', 0);

        $sort = $request->get('sort', 'id');
        $order = $request->get('order', 'DESC');
        
        $product_id = $request->product_id;
        if($product_id != null){
        $productRatings = ProductRating::with('user','images')->where('product_id', $product_id);
        $total = $productRatings->count();
        $productRatingsData['average_rating'] = CommonHelper::productAverageRating($product_id)['average_rating'];
        $productRatingsData['one_star_rating'] = CommonHelper::productAverageRating($product_id)['one_star_rating'];
        $productRatingsData['two_star_rating'] = CommonHelper::productAverageRating($product_id)['two_star_rating'];
        $productRatingsData['three_star_rating'] = CommonHelper::productAverageRating($product_id)['three_star_rating'];
        $productRatingsData['four_star_rating'] = CommonHelper::productAverageRating($product_id)['four_star_rating'];
        $productRatingsData['five_star_rating'] = CommonHelper::productAverageRating($product_id)['five_star_rating'];
        $productRatingsData['rating_list'] = $productRatings->orderBy($sort, $order)->skip($offset)->take($limit)->get();
        return CommonHelper::responseWithData($productRatingsData, $total);
        }
        else{
            return CommonHelper::responseError("Please select product first");
        }
    }
    public function productRatingImageList(Request $request)
    {
        $limit = $request->get('limit', 10);
        $offset = $request->get('offset', 0);

        $sort = $request->get('sort', 'id');
        $order = $request->get('order', 'DESC');
        
        $product_id = $request->product_id;
        if ($product_id != null) {
            $productRatingImages = ProductRating::with('images')->where('product_id', $product_id)->get();
            if ($productRatingImages->isNotEmpty()) {
                $images = $productRatingImages->pluck('images')->flatten();
                   $total = $images->count(); 
                   $images = $productRatingImages->pluck('images')->flatten()->skip($offset)->take($limit);
                $RatingImages = [];
                foreach ($images as $image) {
                    $RatingImages[] = $image->image_url;
                }
                return CommonHelper::responseWithData($RatingImages, $total);
            } 
            return CommonHelper::responseError("Product not available");
        }
        else{
            return CommonHelper::responseError("Please select product first");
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
            $radius = $request->radius ?? env('GROCERY_RADIUS', 3); // default 3 km
            $limit  = $request->limit ?? 10;
            $offset = $request->offset ?? 0;

            // Get grocery category IDs (190 and all its subcategories plus additional grocery categories)
            $categoryIds = CommonHelper::getGroceryCategoryIds();

            $sellers = Seller::select(
                'sellers.id',
                'sellers.name',
                'sellers.store_name',
                'sellers.logo',
                'sellers.latitude',
                'sellers.longitude',
                DB::raw('(SELECT COUNT(*) FROM products 
                          WHERE seller_id = sellers.id 
                          AND status = 1 AND is_approved = 1 
                          AND category_id IN (' . implode(",", $categoryIds) . ')) as total_products'),
                DB::raw('(SELECT COALESCE(AVG(rate), 0) FROM product_ratings pr 
                          INNER JOIN products p ON p.id = pr.product_id 
                          WHERE p.seller_id = sellers.id 
                          AND p.category_id IN (' . implode(",", $categoryIds) . ')) as rating'),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                        * cos(radians(sellers.latitude)) 
                        * cos(radians(sellers.longitude) - radians(" . $request->longitude . "))
                        + sin(radians(" . $request->latitude . ")) 
                        * sin(radians(sellers.latitude))), 2) AS distance")
            )
            ->where('sellers.status', Seller::$statusActive)
            ->whereExists(function ($q) use ($categoryIds) {
                $q->select(DB::raw(1))
                  ->from('products')
                  ->whereColumn('products.seller_id', 'sellers.id')
                  ->whereIn('products.category_id', $categoryIds)
                  ->where('products.status', 1)
                  ->where('products.is_approved', 1);
            })
            ->having('distance', '<=', $radius)
            ->orderBy('distance', 'asc')
            ->skip($offset)
            ->take($limit)
            ->get();

            $response = [
                'sellers'       => $sellers,
                'total_sellers' => $sellers->count(),
            ];

            return CommonHelper::responseSuccessWithData("Nearby grocery sellers retrieved successfully!", $response);

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error retrieving nearby sellers: " . $e->getMessage());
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
    
    
    public function searchCategoryProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required',
            'longitude' => 'required',
            'category_ids' => 'required',
            'search' => 'required|string|min:1'
        ], [
            'latitude.required' => 'The latitude field is required.',
            'longitude.required' => 'The longitude field is required.',
            'category_ids.required' => 'The category_ids field is required.',
            'search.required' => 'The search field is required.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $currency = Setting::get_value('currency');
            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';

            $limit = ($request->limit) ?? 10;
            $offset = ($request->offset) ?? 0;

            $sort = ($request->sort) ?? 'row_order';
            $search = $request->search;

            // Get category IDs including subcategories
            // Handle both integer and comma-separated string formats
            if (is_numeric($request->category_ids)) {
                $category_ids = [$request->category_ids];
            } else {
                $category_ids = explode(",", $request->category_ids);
            }
            $categories = Category::where('status', 1)
                ->whereIn('id', $category_ids)
                ->orderBy('id', 'ASC')
                ->get()
                ->toArray();

            // Get all child category IDs
            $ids = CommonHelper::getCategoryChildIds($categories);
            $category_ids_string = implode(",", $ids);

            // Build search condition
            $search = str_replace(' ', '%', $search);
            $where = " AND ( p.`name` like '%" . $search . "%' OR p.`slug` like '%" . $search . "%' OR p.`tags` like '%" . $search . "%' OR p.`description` like '%" . $search . "%') ";

            $seller_ids = CommonHelper::getSellerIds($request->latitude, $request->longitude);

            // Get product radius from environment variable (default 4 km)
            $productRadius = env('PRODUCT_RADIUS', 4);

            $products = Product::select(
                'p.*',
                'p.type as d_type',
                's.store_name as seller_name',
                's.slug as seller_slug',
                's.status as seller_status',
                'pv.price',
                'pv.discounted_price',
                DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0) as cal_discount_percentage"),
                DB::raw("ceil((pv.price - pv.discounted_price)) as cal_discount"),
                DB::raw('count(*) as order_counter'),
                'co.name as country_made_in',
                's.longitude',
                's.latitude',
                'cities.max_deliverable_distance',
                'cities.boundary_points',
                's.fssai_lic_no as seller_fssai_lic_no',
                DB::raw("GROUP_CONCAT(t.name) as tag_names"),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) AS distance")
            )
                ->from('products as p')
                ->leftJoin("countries as co", "p.made_in", "=", "co.id")
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('cities', 's.city_id', '=', 'cities.id')
                ->Join("product_variants as pv", "pv.product_id", "=", "p.id")
                ->leftJoin('product_tag as pt', 'p.id', '=', 'pt.product_id')
                ->leftJoin('tags as t', 'pt.tag_id', '=', 't.id')
                ->where('p.is_approved', 1)
                ->where('p.status', 1)
                ->where('c.status', 1)
                ->where('s.status', 1)
                ->whereIn('p.category_id', explode(",", $category_ids_string))
                ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                ->selectRaw('
                MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
                MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price'
                )
                ->with('ratings')
                ->groupBy("p.id");

            if ($where != "") {
                $products = $products->whereRaw(substr($where, 4));
            }

            // Apply price filters if provided
            if (isset($request->min_price) && isset($request->max_price) && intval($request->max_price)) {
                $products = $products->havingRaw(" min_price > " . intval(intval($request->min_price) - 1) . " and max_price < " . intval(intval($request->max_price) + 1));
            }

            // Apply brand filters if provided
            if (isset($request->brand_ids) && $request->brand_ids != "") {
                $brand_ids = explode(",", $request->brand_ids);
                $products = $products->whereIn('p.brand_id', $brand_ids);
            }

            // Get total count before sorting and pagination
            $total = $products->get()->count();

            // Apply sorting based on the sort parameter
            if ($sort == 'new') {
                $products = $products->orderBy('p.created_at', 'DESC');
            } elseif ($sort == 'old') {
                $products = $products->orderBy('p.created_at', 'ASC');
            } elseif ($sort == 'high') {
                $products = $products->orderBy('max_price', 'DESC');
            } elseif ($sort == 'low') {
                $products = $products->orderBy('min_price', 'ASC');
            } elseif ($sort == 'discount') {
                $products = $products->orderBy('cal_discount_percentage', 'DESC');
            } elseif ($sort == 'popular') {
                $products = $products->orderBy('order_counter', 'DESC');
            } else {
                $products = $products->orderBy('p.row_order', 'ASC');
            }

            // Apply pagination after sorting
            $products = $products->skip($offset)->take($limit)->get();

            $products = $products->makeHidden([
                'row_order',
                'return_status',
                'cancelable_status',
                'till_status',
                'description',
                'status',
                'is_approved',
                'return_days',
                'pincodes',
                'cod_allowed',
                'pickup_location',
                'tags',
                'd_type',
                'seller_slug',
                'seller_status',
                'created_at',
                'updated_at',
                'deleted_at',
                'image',
                'other_images'
            ]);

            $i = 0;
            foreach ($products as $row) {
                $sql = ProductVariant::select(
                    '*',
                    DB::raw("(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name")
                )
                    ->from('product_variants as pv')
                    ->where('pv.product_id', '=', $row['id'])
                    ->orderBy('pv.status', 'ASC');
                $variants = $sql->get();
                $variants = $variants->makeHidden(['product_id', 'status', 'measurement_unit_id', 'stock_unit_id', 'deleted_at']);

                if (empty($variants)) {
                    continue;
                }

                CommonHelper::getProductDetails($row['id'], $user_id, false);
                $variantArray = array();
                $categoryId = $row['category_id'] ?? null;
                for ($k = 0; $k < count($variants); $k++) {
                    $variantData = CommonHelper::getProductVariant($variants[$k]['id'], $user_id, true, $categoryId);

                    // Add color handling for each variant
                    if ($variantData) {
                        $rawColorValue = null;
                        if (is_array($variantData) && array_key_exists('color', $variantData)) {
                            $rawColorValue = $variantData['color'];
                        } elseif (is_object($variantData) && isset($variantData->color)) {
                            $rawColorValue = $variantData->color;
                        }

                        $colorMeta = $this->prepareVariantColorMetadata($rawColorValue);

                        if (is_array($variantData)) {
                            $variantData['color_id'] = $colorMeta['color_id'];
                            $variantData['color_name'] = $colorMeta['color_name'];
                            $variantData['color_codes'] = $colorMeta['color_codes'];
                            $variantData['color'] = $colorMeta['color_value'];
                        } elseif (is_object($variantData)) {
                            $variantData->color_id = $colorMeta['color_id'];
                            $variantData->color_name = $colorMeta['color_name'];
                            $variantData->color_codes = $colorMeta['color_codes'];
                            $variantData->color = $colorMeta['color_value'];
                        }
                    }

                    array_push($variantArray, $variantData);
                }
                $products[$i]['variants'] = $variantArray;

                $products[$i]->rating_count = CommonHelper::productAverageRating($row['id'])['rating_count'];
                $products[$i]->average_rating = CommonHelper::productAverageRating($row['id'])['average_rating'];

                // Add FSSAI information
                $products[$i]->fssai_info = [
                    'product_fssai_lic_no' => $row['fssai_lic_no'] ?? '',
                    'seller_fssai_lic_no' => $row['seller_fssai_lic_no'] ?? ''
                ];

                // Add category details as array
                $products[$i]->category_details = [
                    'id' => $row['category_id'] ?? '',
                    'name' => $row['category_name'] ?? '',
                    'slug' => $row['category_slug'] ?? '',
                    'image' => !empty($row['category_image']) ? asset('storage/' . $row['category_image']) : ''
                ];

                // Get main category details for product listing
                $mainCategory = null;
                $currentCategory = Category::find($row['category_id']);
                if ($currentCategory) {
                    // If current category is already a main category (parent_id = 0)
                    if ($currentCategory->parent_id == 0) {
                        $mainCategory = $currentCategory;
                    } else {
                        // Find the main category by traversing up the hierarchy
                        $mainCategory = Category::where('id', $currentCategory->parent_id)->first();
                        while ($mainCategory && $mainCategory->parent_id != 0) {
                            $mainCategory = Category::where('id', $mainCategory->parent_id)->first();
                        }
                    }
                }

                // Add main category details as array
                $products[$i]->main_category_details = $mainCategory ? [
                    'id' => $mainCategory->id,
                    'name' => $mainCategory->name,
                    'slug' => $mainCategory->slug,
                    'image' => !empty($mainCategory->image) ? asset('storage/' . $mainCategory->image) : ''
                ] : null;

                $i++;
            }

            $productResult = Product::from('products as p')
                ->leftJoin('product_variants as pv', 'pv.product_id', '=', 'p.id')
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->where('p.is_approved', 1)
                ->where('p.status', 1)
                ->where('s.status', 1)
                ->whereIn('p.category_id', explode(",", $category_ids_string))
                ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                ->selectRaw('
                    MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
                    MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price'
                )
                ->first();

            $total_min_price = $productResult->min_price;
            $total_max_price = $productResult->max_price;

            if (!empty($products)) {
                return Response::json(array(
                    'status' => 1,
                    'message' => 'success',
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset,
                    'total_min_price' => $total_min_price ?? 0,
                    'total_max_price' => $total_max_price ?? 0,
                    'search_query' => $request->search,
                    'category_ids' => $category_ids_string,
                    'data' => $products
                ));
            } else {
                return CommonHelper::responseError(__('no_products_found'));
            }

        } catch (\Exception $e) {
            Log::info("Category Product Search Error : " . $e->getMessage());
            return CommonHelper::responseError("Something Went Wrong!");
        }
    }
     public function getRandomCategoryProducts(Request $request)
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

        try {
            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';

            $products_per_category = $request->get('products_per_category', 20);
            $category_limit = $request->get('category_limit', 12);

            // Get seller IDs based on location
            $seller_ids = CommonHelper::getSellerIds($request->latitude, $request->longitude);
            
            // Get product radius from environment variable (default 4 km)
            $productRadius = env('PRODUCT_RADIUS', 4);

            // Debug log
            Log::info("Random Category Products - Seller IDs: " . json_encode($seller_ids));

            // If no sellers found nearby, try to get all active sellers as fallback
            if (empty($seller_ids) || !is_array($seller_ids)) {
                Log::warning("No sellers found via getSellerIds, fetching all active sellers");
                $seller_ids = Seller::where('status', 1)->pluck('id')->toArray();
                
                if (empty($seller_ids)) {
                    return CommonHelper::responseError(__('no_sellers_found_in_your_area'));
                }
            }

            Log::info("Final Seller IDs count: " . count($seller_ids));

            // Get active categories with products
            $categories = Category::select('id', 'name', 'slug', 'image')
                ->where('status', 1)
                ->whereExists(function ($query) use ($seller_ids) {
                    $query->select(DB::raw(1))
                        ->from('products')
                        ->whereColumn('products.category_id', 'categories.id')
                        ->where('products.status', 1)
                        ->where('products.is_approved', 1)
                        ->whereIn('products.seller_id', $seller_ids);
                })
                ->orderBy('row_order', 'ASC')
                ->limit($category_limit)
                ->get();

            Log::info("Categories found: " . $categories->count());

            if ($categories->isEmpty()) {
                return CommonHelper::responseError(__('no_categories_found'));
            }

            $result = [];

            foreach ($categories as $category) {
                Log::info("Processing category: " . $category->name . " (ID: " . $category->id . ")");
                
                // Get random products for each category with radius filtering
                $products = Product::select('p.id')
                    ->from('products as p')
                    ->join('sellers as s', 'p.seller_id', '=', 's.id')
                    ->where('p.category_id', $category->id)
                    ->where('p.status', 1)
                    ->where('p.is_approved', 1)
                    ->where('s.status', 1)
                    ->whereIn('p.seller_id', $seller_ids)
                    ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                        * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                        + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                    ->inRandomOrder()
                    ->limit($products_per_category)
                    ->get();

                Log::info("Products found for category {$category->name}: " . $products->count());

                if ($products->isEmpty()) {
                    Log::info("No products found for category: " . $category->name);
                    continue;
                }

                $productArray = [];
                foreach ($products as $product) {
                    try {
                        $productDetails = CommonHelper::getProductDetails($product->id, $user_id, true, $request);
                        if ($productDetails) {
                            $productArray[] = $productDetails;
                        }
                    } catch (\Exception $e) {
                        Log::error("Error getting product details for product_id: " . $product->id . " - " . $e->getMessage());
                        Log::error("Product Details Error Trace: " . $e->getTraceAsString());
                        // Continue with next product
                        continue;
                    }
                }

                Log::info("Product details fetched for category {$category->name}: " . count($productArray));

                if (!empty($productArray)) {
                    $result[] = [
                        'category_id' => $category->id,
                        'category_name' => $category->name,
                        'category_slug' => $category->slug,
                        'category_image' => $category->image ? asset('storage/' . $category->image) : '',
                        'total_products' => count($productArray),
                        'products' => $productArray
                    ];
                }
            }

            Log::info("Final result categories: " . count($result));

            if (empty($result)) {
                return CommonHelper::responseError(__('no_products_found'));
            }

            return Response::json([
                'status' => 1,
                'message' => 'success',
                'total_categories' => count($result),
                'products_per_category' => $products_per_category,
                'data' => $result
            ]);

        } catch (\Exception $e) {
            Log::error("Random Category Products Error : " . $e->getMessage());
            Log::error("Stack Trace: " . $e->getTraceAsString());
            Log::error("Request Data: " . json_encode($request->all()));
            return CommonHelper::responseError("Something Went Wrong! Error: " . $e->getMessage());
        }
    }

    /**
     * Get products by section with daily rotation and location-based filtering
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSectionProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'section' => 'required|string',
        ], [
            'latitude.required' => 'The latitude field is required.',
            'longitude.required' => 'The longitude field is required.',
            'section.required' => 'The section field is required.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $currency = Setting::get_value('currency');
            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';
            $section = strtolower(trim($request->section));
            $productRadius = env('PRODUCT_RADIUS', 4);
            
            // Map sections to category slugs/names or search terms
            $sectionConfig = $this->getSectionConfig($section);
            
            if (!$sectionConfig) {
                return CommonHelper::responseError('Invalid section name. Available sections: top_deals, offers_for_you, top_deals_mobile, top_deals_laptops, top_deals_fashion, top_deals_home_appliance, top_deals_home_furnishing, bestsellers_kids, bestsellers_kids_electrical_vehicles');
            }

            // Generate daily seed based on current date (changes daily)
            $dateSeed = (int)date('Ymd'); // e.g., 20241225

            // Build base query with location filtering
            $products = Product::select(
                'p.*',
                'p.type as d_type',
                's.store_name as seller_name',
                's.slug as seller_slug',
                's.status as seller_status',
                'pv.price',
                'pv.discounted_price',
                DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0) as cal_discount_percentage"),
                DB::raw("ceil((pv.price - pv.discounted_price)) as cal_discount"),
                DB::raw('count(*) as order_counter'),
                'co.name as country_made_in',
                's.longitude',
                's.latitude',
                'cities.max_deliverable_distance',
                'cities.boundary_points',
                's.fssai_lic_no as seller_fssai_lic_no',
                DB::raw("GROUP_CONCAT(t.name) as tag_names"),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) AS distance")
            )
                ->from('products as p')
                ->leftJoin("countries as co", "p.made_in", "=", "co.id")
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('cities', 's.city_id', '=', 'cities.id')
                ->Join("product_variants as pv", "pv.product_id", "=", "p.id")
                ->leftJoin('product_tag as pt', 'p.id', '=', 'pt.product_id')
                ->leftJoin('tags as t', 'pt.tag_id', '=', 't.id')
                ->where('p.is_approved', 1)
                ->where('p.status', 1)
                ->where('c.status', 1)
                ->where('s.status', 1)
                ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                ->selectRaw('
                    MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
                    MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price
                ')
                ->with('ratings')
                ->groupBy("p.id");

            // Apply section-specific filters
            // Priority: category_ids > category_slugs > category_names
            if (!empty($sectionConfig['category_ids'])) {
                // Use direct category IDs (most precise)
                $categoryIds = $sectionConfig['category_ids'];
                
                // Get all child categories recursively (including subcategories)
                $allCategoryIds = [];
                foreach ($categoryIds as $catId) {
                    $childIds = $this->getCategoryAndSubcategoryIds($catId);
                    $allCategoryIds = array_merge($allCategoryIds, $childIds);
                }
                $allCategoryIds = array_unique($allCategoryIds);
                
                if (!empty($allCategoryIds)) {
                    $products = $products->whereIn('p.category_id', $allCategoryIds);
                }
            } elseif (!empty($sectionConfig['category_slugs']) || !empty($sectionConfig['category_names'])) {
                $categoryQuery = Category::where('status', 1);
                
                $categoryQuery->where(function($q) use ($sectionConfig) {
                    if (!empty($sectionConfig['category_slugs'])) {
                        $q->whereIn('slug', $sectionConfig['category_slugs']);
                    }
                    
                    if (!empty($sectionConfig['category_names'])) {
                        if (!empty($sectionConfig['category_slugs'])) {
                            $q->orWhere(function($subQ) use ($sectionConfig) {
                                foreach ($sectionConfig['category_names'] as $name) {
                                    $subQ->orWhere('name', 'LIKE', '%' . $name . '%');
                                }
                            });
                        } else {
                            foreach ($sectionConfig['category_names'] as $name) {
                                $q->orWhere('name', 'LIKE', '%' . $name . '%');
                            }
                        }
                    }
                });
                
                $categoryIds = $categoryQuery->pluck('id')->toArray();
                
                if (!empty($categoryIds)) {
                    // Get all child categories
                    $categories = Category::whereIn('id', $categoryIds)
                        ->where('status', 1)
                        ->get()
                        ->toArray();
                    $allCategoryIds = CommonHelper::getCategoryChildIds($categories);
                    if (!empty($allCategoryIds)) {
                        $products = $products->whereIn('p.category_id', $allCategoryIds);
                    }
                }
            }

            if (!empty($sectionConfig['search_terms'])) {
                $products = $products->where(function($query) use ($sectionConfig) {
                    foreach ($sectionConfig['search_terms'] as $term) {
                        $query->orWhere('p.name', 'LIKE', '%' . $term . '%')
                            ->orWhere('p.tags', 'LIKE', '%' . $term . '%')
                            ->orWhere('c.name', 'LIKE', '%' . $term . '%')
                            ->orWhere('c.slug', 'LIKE', '%' . $term . '%');
                    }
                });
            }

            // Apply sorting based on section type
            if ($sectionConfig['sort_type'] == 'discount') {
                $products = $products->orderBy('cal_discount_percentage', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'popular') {
                $products = $products->orderBy('order_counter', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'bestseller') {
                $products = $products->orderBy('order_counter', 'DESC')
                    ->orderBy('cal_discount_percentage', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'new') {
                $products = $products->orderBy('p.created_at', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'random') {
                // No specific ordering - will be randomized by dailyShuffle
                // Use a stable order for consistent query results before shuffling
                $products = $products->orderBy('p.id', 'ASC');
            } else {
                // Default: top deals (by discount percentage)
                $products = $products->orderBy('cal_discount_percentage', 'DESC');
            }

            // Performance optimization: For sections without category filters (top_deals, offers_for_you),
            // limit the initial query to avoid loading thousands of products
            $isUnfilteredSection = empty($sectionConfig['category_ids']) && 
                                   empty($sectionConfig['category_slugs']) && 
                                   empty($sectionConfig['category_names']) && 
                                   empty($sectionConfig['search_terms']);
            
            if ($isUnfilteredSection) {
                // Special handling for top_deals: prioritize grocery products first
                if ($section == 'top_deals') {
                    // Get grocery category IDs (190 and all subcategories)
                    $groceryCategoryIds = CommonHelper::getGroceryCategoryIds();
                    
                    // Find nearest grocery seller
                    $nearestGrocerySeller = CommonHelper::findNearestGrocerySeller(
                        floatval($request->latitude),
                        floatval($request->longitude),
                        $productRadius
                    );
                    
                    // First, try to get grocery products from nearest seller only
                    $groceryProductsQuery = clone $products;
                    $groceryProductsQuery = $groceryProductsQuery->whereIn('p.category_id', $groceryCategoryIds);
                    
                    // Filter grocery products by nearest seller only
                    if ($nearestGrocerySeller) {
                        $groceryProductsQuery = $groceryProductsQuery->where('p.seller_id', $nearestGrocerySeller->id);
                    }
                    
                    $groceryProductsQuery = $groceryProductsQuery
                        ->select('p.id')
                        ->limit(200)
                        ->get()
                        ->pluck('id')
                        ->toArray();
                    
                    // Shuffle grocery products
                    if (!empty($groceryProductsQuery)) {
                        $this->dailyShuffle($groceryProductsQuery, $dateSeed);
                    }
                    
                    // Take up to 21 grocery products
                    $groceryProductIds = array_slice($groceryProductsQuery, 0, 21);
                    $remainingCount = 21 - count($groceryProductIds);
                    
                    // If we need more products, get non-grocery products
                    $productIds = $groceryProductIds;
                    if ($remainingCount > 0) {
                        $nonGroceryProductsQuery = clone $products;
                        $nonGroceryProductsQuery = $nonGroceryProductsQuery->whereNotIn('p.category_id', $groceryCategoryIds)
                            ->select('p.id')
                            ->limit(200)
                            ->get()
                            ->pluck('id')
                            ->toArray();
                        
                        // Shuffle non-grocery products
                        if (!empty($nonGroceryProductsQuery)) {
                            $this->dailyShuffle($nonGroceryProductsQuery, $dateSeed);
                        }
                        
                        // Take remaining products from non-grocery
                        $nonGroceryProductIds = array_slice($nonGroceryProductsQuery, 0, $remainingCount);
                        $productIds = array_merge($productIds, $nonGroceryProductIds);
                    }
                    
                    if (empty($productIds)) {
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                } else {
                    // For other unfiltered sections (offers_for_you), use original logic
                    $productIdsQuery = clone $products;
                    $selectColumns = ['p.id'];
                    
                    // Add calculated columns based on sort type
                    if ($sectionConfig['sort_type'] == 'discount' || $sectionConfig['sort_type'] == 'bestseller') {
                        $selectColumns[] = DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0) as cal_discount_percentage");
                    }
                    if ($sectionConfig['sort_type'] == 'popular' || $sectionConfig['sort_type'] == 'bestseller') {
                        $selectColumns[] = DB::raw('count(*) as order_counter');
                    }
                    if ($sectionConfig['sort_type'] == 'new') {
                        $selectColumns[] = 'p.created_at';
                    }
                    // For 'random', we only need p.id since we're ordering by p.id ASC
                    
                    $productIdsQuery = $productIdsQuery->select($selectColumns)
                        ->limit(200)
                        ->get()
                        ->pluck('id')
                        ->toArray();
                    
                    if (empty($productIdsQuery)) {
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                    
                    // Shuffle the IDs using daily seed
                    $this->dailyShuffle($productIdsQuery, $dateSeed);
                    
                    // Take 21 product IDs
                    $productIds = array_slice($productIdsQuery, 0, 21);
                }
            } else {
                // For filtered sections, get all products (should be manageable)
                $allProducts = $products->get();
                
                // Check if any products found
                if ($allProducts->isEmpty()) {
                    return CommonHelper::responseError(__('no_products_found'));
                }
                
                // Apply daily rotation: use date-based seed for consistent daily shuffling
                $allProductsArray = $allProducts->toArray();
                
                // Custom shuffle function that uses date seed for daily rotation
                $this->dailyShuffle($allProductsArray, $dateSeed);
                
                // Take 21 products
                $selectedProducts = array_slice($allProductsArray, 0, 21);
                
                // Convert back to collection for processing
                $productIds = array_column($selectedProducts, 'id');
            }
            
            // Check if we have any product IDs after filtering
            if (empty($productIds)) {
                return CommonHelper::responseError(__('no_products_found'));
            }
            
            $products = Product::select(
                'p.*',
                'p.type as d_type',
                's.store_name as seller_name',
                's.slug as seller_slug',
                's.status as seller_status',
                'pv.price',
                'pv.discounted_price',
                DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0) as cal_discount_percentage"),
                DB::raw("ceil((pv.price - pv.discounted_price)) as cal_discount"),
                DB::raw('count(*) as order_counter'),
                'co.name as country_made_in',
                's.longitude',
                's.latitude',
                'cities.max_deliverable_distance',
                'cities.boundary_points',
                's.fssai_lic_no as seller_fssai_lic_no',
                DB::raw("GROUP_CONCAT(t.name) as tag_names"),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(s.latitude))), 2) AS distance")
            )
                ->from('products as p')
                ->leftJoin("countries as co", "p.made_in", "=", "co.id")
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('cities', 's.city_id', '=', 'cities.id')
                ->Join("product_variants as pv", "pv.product_id", "=", "p.id")
                ->leftJoin('product_tag as pt', 'p.id', '=', 'pt.product_id')
                ->leftJoin('tags as t', 'pt.tag_id', '=', 't.id')
                ->whereIn('p.id', $productIds)
                ->where('p.is_approved', 1)
                ->where('p.status', 1)
                ->where('c.status', 1)
                ->where('s.status', 1)
                ->selectRaw('
                    MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
                    MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price
                ')
                ->with('ratings')
                ->groupBy("p.id");
            
            // Only apply FIELD ordering if we have product IDs
            if (!empty($productIds)) {
                $products = $products->orderByRaw("FIELD(p.id, " . implode(',', $productIds) . ")");
            }
            
            $products = $products->get();

            // Process products to match getProducts format
            $products = $products->makeHidden([
                'row_order', 'return_status', 'cancelable_status', 'till_status',
                'description', 'status', 'is_approved', 'return_days', 'pincodes',
                'cod_allowed', 'pickup_location', 'tags', 'd_type', 'seller_slug',
                'seller_status', 'created_at', 'updated_at', 'deleted_at', 'image', 'other_images'
            ]);

            $i = 0;
            foreach ($products as $row) {
                $sql = ProductVariant::select('*',
                    DB::raw("(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name"))
                    ->from('product_variants as pv')
                    ->where('pv.product_id', '=', $row['id'])
                    ->orderBy('pv.status', 'ASC');
                $variants = $sql->get();
                $variants = $variants->makeHidden(['product_id', 'status', 'measurement_unit_id', 'stock_unit_id', 'deleted_at']);
                
                if (empty($variants)) {
                    continue;
                }

                CommonHelper::getProductDetails($row['id'], $user_id, false);
                $variantArray = array();
                $categoryId = $row['category_id'] ?? null;
                for ($k = 0; $k < count($variants); $k++) {
                    $variantData = CommonHelper::getProductVariant($variants[$k]['id'], $user_id, true, $categoryId);
                    
                    // Add color handling for each variant
                    if ($variantData) {
                        $rawColorValue = null;
                        if (is_array($variantData) && array_key_exists('color', $variantData)) {
                            $rawColorValue = $variantData['color'];
                        } elseif (is_object($variantData) && isset($variantData->color)) {
                            $rawColorValue = $variantData->color;
                        }

                        $colorMeta = $this->prepareVariantColorMetadata($rawColorValue);

                        if (is_array($variantData)) {
                            $variantData['color_id'] = $colorMeta['color_id'];
                            $variantData['color_name'] = $colorMeta['color_name'];
                            $variantData['color_codes'] = $colorMeta['color_codes'];
                            $variantData['color'] = $colorMeta['color_value'];
                        } elseif (is_object($variantData)) {
                            $variantData->color_id = $colorMeta['color_id'];
                            $variantData->color_name = $colorMeta['color_name'];
                            $variantData->color_codes = $colorMeta['color_codes'];
                            $variantData->color = $colorMeta['color_value'];
                        }
                    }
                    
                    array_push($variantArray, $variantData);
                }
                $products[$i]['variants'] = $variantArray;

                $products[$i]->rating_count = CommonHelper::productAverageRating($row['id'])['rating_count'];
                $products[$i]->average_rating = CommonHelper::productAverageRating($row['id'])['average_rating'];
                
                // Add FSSAI information
                $products[$i]->fssai_info = [
                    'product_fssai_lic_no' => $row['fssai_lic_no'] ?? '',
                    'seller_fssai_lic_no' => $row['seller_fssai_lic_no'] ?? ''
                ];

                // Add category details as array
                $products[$i]->category_details = [
                    'id' => $row['category_id'] ?? '',
                    'name' => $row['category_name'] ?? '',
                    'slug' => $row['category_slug'] ?? '',
                    'image' => !empty($row['category_image']) ? asset('storage/' . $row['category_image']) : ''
                ];

                // Get main category details
                $mainCategory = null;
                $currentCategory = Category::find($row['category_id']);
                if ($currentCategory) {
                    if ($currentCategory->parent_id == 0) {
                        $mainCategory = $currentCategory;
                    } else {
                        $mainCategory = Category::where('id', $currentCategory->parent_id)->first();
                        while ($mainCategory && $mainCategory->parent_id != 0) {
                            $mainCategory = Category::where('id', $mainCategory->parent_id)->first();
                        }
                    }
                }

                $products[$i]->main_category_details = $mainCategory ? [
                    'id' => $mainCategory->id,
                    'name' => $mainCategory->name,
                    'slug' => $mainCategory->slug,
                    'image' => !empty($mainCategory->image) ? asset('storage/' . $mainCategory->image) : ''
                ] : null;
                
                $i++;
            }

            if (!empty($products)) {
                return Response::json([
                    'status' => 1,
                    'message' => 'success',
                    'total' => count($products),
                    'section' => $section,
                    'data' => $products
                ]);
            } else {
                return CommonHelper::responseError(__('no_products_found'));
            }

        } catch (\Exception $e) {
            Log::error("Section Products Error : " . $e->getMessage());
            Log::error("Stack Trace: " . $e->getTraceAsString());
            Log::error("Request Data: " . json_encode($request->all()));
            return CommonHelper::responseError("Something Went Wrong! Error: " . $e->getMessage());
        }
    }

    /**
     * Get all sections products in a single API call with caching
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllSectionsProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ], [
            'latitude.required' => 'The latitude field is required.',
            'longitude.required' => 'The longitude field is required.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $latitude = $request->latitude;
            $longitude = $request->longitude;
            $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';
            
            // Get section name from request (optional)
            $requestedSection = $request->input('section_name', null);
            
            // Define all sections to fetch
            $allSections = [
                'top_deals',
                'offers_for_you',
                'top_deals_mobile',
                'top_deals_laptops',
                'top_deals_fashion',
                'top_deals_home_appliance',
                'top_deals_home_furnishing',
                'bestsellers_kids',
                'bestsellers_kids_electrical_vehicles'
            ];
            
            // If section_name is provided, validate and filter sections
            $sectionsToFetch = $allSections;
            if (!empty($requestedSection)) {
                // Validate if the requested section exists
                if (!in_array($requestedSection, $allSections)) {
                    return CommonHelper::responseError("Invalid section name. Available sections: " . implode(', ', $allSections));
                }
                // Only fetch the requested section
                $sectionsToFetch = [$requestedSection];
            }
            
            // Create cache key based on location, date, and section name (for daily rotation)
            $dateSeed = (int)date('Ymd');
            $sectionKey = $requestedSection ? "_" . $requestedSection : "_all";
            $cacheKey = "all_sections_products_" . md5($latitude . "_" . $longitude . "_" . $dateSeed . $sectionKey);
            
            // Cache duration: 30 minutes (1800 seconds)
            $cacheDuration = 1800;
            
            // Try to get from cache first
            $cachedData = Cache::get($cacheKey);
            if ($cachedData !== null) {
                return Response::json([
                    'status' => 1,
                    'message' => 'success',
                    'cached' => true,
                    'data' => $cachedData
                ]);
            }
            
            $sectionsData = [];
            
            // Fetch products for each section using the private method
            foreach ($sectionsToFetch as $section) {
                try {
                    $sectionProducts = $this->fetchSectionProducts($latitude, $longitude, $section, $user_id);
                    
                    if ($sectionProducts && isset($sectionProducts['products'])) {
                        $sectionsData[$section] = [
                            'section' => $section,
                            'total' => count($sectionProducts['products']),
                            'products' => $sectionProducts['products']
                        ];
                    } else {
                        $sectionsData[$section] = [
                            'section' => $section,
                            'total' => 0,
                            'products' => [],
                            'error' => $sectionProducts['error'] ?? 'No products found'
                        ];
                    }
                } catch (\Exception $e) {
                    Log::error("Error fetching section {$section}: " . $e->getMessage());
                    $sectionsData[$section] = [
                        'section' => $section,
                        'total' => 0,
                        'products' => [],
                        'error' => 'Error fetching products'
                    ];
                }
            }
            
            // Cache the results
            Cache::put($cacheKey, $sectionsData, $cacheDuration);
            
            return Response::json([
                'status' => 1,
                'message' => 'success',
                'cached' => false,
                'total_sections' => count($sectionsToFetch),
                'requested_section' => $requestedSection ?? 'all',
                'data' => $sectionsData
            ]);
            
        } catch (\Exception $e) {
            Log::error("All Sections Products Error : " . $e->getMessage());
            Log::error("Stack Trace: " . $e->getTraceAsString());
            Log::error("Request Data: " . json_encode($request->all()));
            return CommonHelper::responseError("Something Went Wrong! Error: " . $e->getMessage());
        }
    }

    /**
     * Private method to fetch products for a specific section
     * Returns array with products or error
     * 
     * @param float $latitude
     * @param float $longitude
     * @param string $section
     * @param int $user_id
     * @return array
     */
    private function fetchSectionProducts($latitude, $longitude, $section, $user_id = '')
    {
        try {
            $productRadius = env('PRODUCT_RADIUS', 4);
            $sectionConfig = $this->getSectionConfig($section);
            
            if (!$sectionConfig) {
                return ['error' => 'Invalid section name', 'products' => []];
            }
            
            $dateSeed = (int)date('Ymd');
            mt_srand($dateSeed);
            
            // Build the products query (same logic as getSectionProducts)
            $products = Product::select(
                'p.*',
                'p.type as d_type',
                's.store_name as seller_name',
                's.slug as seller_slug',
                's.status as seller_status',
                'pv.price',
                'pv.discounted_price',
                DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0) as cal_discount_percentage"),
                DB::raw("ceil((pv.price - pv.discounted_price)) as cal_discount"),
                DB::raw('count(*) as order_counter'),
                'co.name as country_made_in',
                's.longitude',
                's.latitude',
                'cities.max_deliverable_distance',
                'cities.boundary_points',
                's.fssai_lic_no as seller_fssai_lic_no',
                DB::raw("GROUP_CONCAT(t.name) as tag_names"),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $longitude . "))
                    + sin(radians(" . $latitude . ")) * sin(radians(s.latitude))), 2) AS distance")
            )
                ->from('products as p')
                ->leftJoin("countries as co", "p.made_in", "=", "co.id")
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('cities', 's.city_id', '=', 'cities.id')
                ->Join("product_variants as pv", "pv.product_id", "=", "p.id")
                ->leftJoin('product_tag as pt', 'p.id', '=', 'pt.product_id')
                ->leftJoin('tags as t', 'pt.tag_id', '=', 't.id')
                ->where('p.is_approved', 1)
                ->where('p.status', 1)
                ->where('c.status', 1)
                ->where('s.status', 1)
                ->whereRaw("ROUND(6371 * acos(cos(radians(" . $latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $longitude . "))
                    + sin(radians(" . $latitude . ")) * sin(radians(s.latitude))), 2) <= " . $productRadius)
                ->selectRaw('
                    MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
                    MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price
                ')
                ->with('ratings')
                ->groupBy("p.id");
            
            // Apply section-specific filters (same as getSectionProducts)
            if (!empty($sectionConfig['category_ids'])) {
                $categoryIds = $sectionConfig['category_ids'];
                $allCategoryIds = [];
                foreach ($categoryIds as $catId) {
                    $childIds = $this->getCategoryAndSubcategoryIds($catId);
                    $allCategoryIds = array_merge($allCategoryIds, $childIds);
                }
                $allCategoryIds = array_unique($allCategoryIds);
                if (!empty($allCategoryIds)) {
                    $products = $products->whereIn('p.category_id', $allCategoryIds);
                }
            }
            
            // Apply sorting
            if ($sectionConfig['sort_type'] == 'discount') {
                $products = $products->orderBy('cal_discount_percentage', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'popular') {
                $products = $products->orderBy('order_counter', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'bestseller') {
                $products = $products->orderBy('order_counter', 'DESC')
                    ->orderBy('cal_discount_percentage', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'new') {
                $products = $products->orderBy('p.created_at', 'DESC');
            } elseif ($sectionConfig['sort_type'] == 'random') {
                $products = $products->orderBy('p.id', 'ASC');
            }
            
            // Handle unfiltered sections optimization
            $isUnfilteredSection = empty($sectionConfig['category_ids']) && 
                                   empty($sectionConfig['category_slugs']) && 
                                   empty($sectionConfig['category_names']) && 
                                   empty($sectionConfig['search_terms']);
            
            if ($isUnfilteredSection) {
                if ($section == 'top_deals') {
                    // Special handling for top_deals: prioritize grocery
                    $groceryCategoryIds = CommonHelper::getGroceryCategoryIds();
                    
                    // Find nearest grocery seller
                    $nearestGrocerySeller = CommonHelper::findNearestGrocerySeller(
                        floatval($latitude),
                        floatval($longitude),
                        $productRadius
                    );
                    
                    // Get grocery products from nearest seller only
                    $groceryProductsQuery = clone $products;
                    $groceryProductsQuery = $groceryProductsQuery->whereIn('p.category_id', $groceryCategoryIds);
                    
                    // Filter grocery products by nearest seller only
                    if ($nearestGrocerySeller) {
                        $groceryProductsQuery = $groceryProductsQuery->where('p.seller_id', $nearestGrocerySeller->id);
                    }
                    
                    $groceryProductsQuery = $groceryProductsQuery
                        ->select('p.id')
                        ->limit(200)
                        ->get()
                        ->pluck('id')
                        ->toArray();
                    
                    if (!empty($groceryProductsQuery)) {
                        $this->dailyShuffle($groceryProductsQuery, $dateSeed);
                    }
                    
                    $groceryProductIds = array_slice($groceryProductsQuery, 0, 21);
                    $remainingCount = 21 - count($groceryProductIds);
                    
                    $productIds = $groceryProductIds;
                    if ($remainingCount > 0) {
                        $nonGroceryProductsQuery = clone $products;
                        $nonGroceryProductsQuery = $nonGroceryProductsQuery->whereNotIn('p.category_id', $groceryCategoryIds)
                            ->select('p.id')
                            ->limit(200)
                            ->get()
                            ->pluck('id')
                            ->toArray();
                        
                        if (!empty($nonGroceryProductsQuery)) {
                            $this->dailyShuffle($nonGroceryProductsQuery, $dateSeed);
                        }
                        
                        $nonGroceryProductIds = array_slice($nonGroceryProductsQuery, 0, $remainingCount);
                        $productIds = array_merge($productIds, $nonGroceryProductIds);
                    }
                } else {
                    $productIdsQuery = clone $products;
                    $selectColumns = ['p.id'];
                    
                    if ($sectionConfig['sort_type'] == 'discount' || $sectionConfig['sort_type'] == 'bestseller') {
                        $selectColumns[] = DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0) as cal_discount_percentage");
                    }
                    if ($sectionConfig['sort_type'] == 'popular' || $sectionConfig['sort_type'] == 'bestseller') {
                        $selectColumns[] = DB::raw('count(*) as order_counter');
                    }
                    if ($sectionConfig['sort_type'] == 'new') {
                        $selectColumns[] = 'p.created_at';
                    }
                    
                    $productIdsQuery = $productIdsQuery->select($selectColumns)
                        ->limit(200)
                        ->get()
                        ->pluck('id')
                        ->toArray();
                    
                    if (empty($productIdsQuery)) {
                        return ['error' => 'No products found', 'products' => []];
                    }
                    
                    $this->dailyShuffle($productIdsQuery, $dateSeed);
                    $productIds = array_slice($productIdsQuery, 0, 21);
                }
            } else {
                $allProducts = $products->get();
                if ($allProducts->isEmpty()) {
                    return ['error' => 'No products found', 'products' => []];
                }
                
                $allProductsArray = $allProducts->toArray();
                $this->dailyShuffle($allProductsArray, $dateSeed);
                $selectedProducts = array_slice($allProductsArray, 0, 21);
                $productIds = array_column($selectedProducts, 'id');
            }
            
            if (empty($productIds)) {
                return ['error' => 'No products found', 'products' => []];
            }
            
            // Fetch full product details
            $products = Product::select(
                'p.*',
                'p.type as d_type',
                's.store_name as seller_name',
                's.slug as seller_slug',
                's.status as seller_status',
                'pv.price',
                'pv.discounted_price',
                DB::raw("if(pv.discounted_price > 0, ceil(((pv.price - pv.discounted_price)/pv.price)*100), 0) as cal_discount_percentage"),
                DB::raw("ceil((pv.price - pv.discounted_price)) as cal_discount"),
                DB::raw('count(*) as order_counter'),
                'co.name as country_made_in',
                's.longitude',
                's.latitude',
                'cities.max_deliverable_distance',
                'cities.boundary_points',
                's.fssai_lic_no as seller_fssai_lic_no',
                DB::raw("GROUP_CONCAT(t.name) as tag_names"),
                DB::raw("ROUND(6371 * acos(cos(radians(" . $latitude . "))
                    * cos(radians(s.latitude)) * cos(radians(s.longitude) - radians(" . $longitude . "))
                    + sin(radians(" . $latitude . ")) * sin(radians(s.latitude))), 2) AS distance")
            )
                ->from('products as p')
                ->leftJoin("countries as co", "p.made_in", "=", "co.id")
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('cities', 's.city_id', '=', 'cities.id')
                ->Join("product_variants as pv", "pv.product_id", "=", "p.id")
                ->leftJoin('product_tag as pt', 'p.id', '=', 'pt.product_id')
                ->leftJoin('tags as t', 'pt.tag_id', '=', 't.id')
                ->whereIn('p.id', $productIds)
                ->where('p.is_approved', 1)
                ->where('p.status', 1)
                ->where('c.status', 1)
                ->where('s.status', 1)
                ->selectRaw('
                    MIN(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as min_price,
                    MAX(IF(pv.discounted_price > 0, pv.discounted_price, pv.price)) as max_price
                ')
                ->with('ratings')
                ->groupBy("p.id");
            
            if (!empty($productIds)) {
                $products = $products->orderByRaw("FIELD(p.id, " . implode(',', $productIds) . ")");
            }
            $products = $products->get();
            
            // Process products (same as getSectionProducts)
            $products = $products->makeHidden([
                'row_order', 'return_status', 'cancelable_status', 'till_status',
                'description', 'status', 'is_approved', 'return_days', 'pincodes',
                'cod_allowed', 'pickup_location', 'tags', 'd_type', 'seller_slug',
                'seller_status', 'created_at', 'updated_at', 'deleted_at', 'image', 'other_images'
            ]);
            
            $i = 0;
            foreach ($products as $row) {
                $sql = ProductVariant::select('*',
                    DB::raw("(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name"))
                    ->from('product_variants as pv')
                    ->where('pv.product_id', '=', $row['id'])
                    ->orderBy('pv.status', 'ASC');
                $variants = $sql->get();
                $variants = $variants->makeHidden(['product_id', 'status', 'measurement_unit_id', 'stock_unit_id', 'deleted_at']);
                
                if (empty($variants)) {
                    continue;
                }
                
                CommonHelper::getProductDetails($row['id'], $user_id, false);
                $variantArray = array();
                $categoryId = $row['category_id'] ?? null;
                for ($k = 0; $k < count($variants); $k++) {
                    $variantData = CommonHelper::getProductVariant($variants[$k]['id'], $user_id, true, $categoryId);
                    
                    if ($variantData) {
                        $rawColorValue = null;
                        if (is_array($variantData) && array_key_exists('color', $variantData)) {
                            $rawColorValue = $variantData['color'];
                        } elseif (is_object($variantData) && isset($variantData->color)) {
                            $rawColorValue = $variantData->color;
                        }
                        
                        $colorMeta = $this->prepareVariantColorMetadata($rawColorValue);
                        
                        if (is_array($variantData)) {
                            $variantData['color_id'] = $colorMeta['color_id'];
                            $variantData['color_name'] = $colorMeta['color_name'];
                            $variantData['color_codes'] = $colorMeta['color_codes'];
                            $variantData['color'] = $colorMeta['color_value'];
                        } elseif (is_object($variantData)) {
                            $variantData->color_id = $colorMeta['color_id'];
                            $variantData->color_name = $colorMeta['color_name'];
                            $variantData->color_codes = $colorMeta['color_codes'];
                            $variantData->color = $colorMeta['color_value'];
                        }
                    }
                    
                    array_push($variantArray, $variantData);
                }
                $products[$i]['variants'] = $variantArray;
                
                $products[$i]->rating_count = CommonHelper::productAverageRating($row['id'])['rating_count'];
                $products[$i]->average_rating = CommonHelper::productAverageRating($row['id'])['average_rating'];
                
                $products[$i]->fssai_info = [
                    'product_fssai_lic_no' => $row['fssai_lic_no'] ?? '',
                    'seller_fssai_lic_no' => $row['seller_fssai_lic_no'] ?? ''
                ];
                
                $products[$i]->category_details = [
                    'id' => $row['category_id'] ?? '',
                    'name' => $row['category_name'] ?? '',
                    'slug' => $row['category_slug'] ?? '',
                    'image' => !empty($row['category_image']) ? asset('storage/' . $row['category_image']) : ''
                ];
                
                $mainCategory = null;
                $currentCategory = Category::find($row['category_id']);
                if ($currentCategory) {
                    if ($currentCategory->parent_id == 0) {
                        $mainCategory = $currentCategory;
                    } else {
                        $mainCategory = Category::where('id', $currentCategory->parent_id)->first();
                        while ($mainCategory && $mainCategory->parent_id != 0) {
                            $mainCategory = Category::where('id', $mainCategory->parent_id)->first();
                        }
                    }
                }
                
                $products[$i]->main_category_details = $mainCategory ? [
                    'id' => $mainCategory->id,
                    'name' => $mainCategory->name,
                    'slug' => $mainCategory->slug,
                    'image' => !empty($mainCategory->image) ? asset('storage/' . $mainCategory->image) : ''
                ] : null;
                
                $i++;
            }
            
            return ['products' => $products->toArray()];
            
        } catch (\Exception $e) {
            Log::error("fetchSectionProducts Error for {$section}: " . $e->getMessage());
            return ['error' => $e->getMessage(), 'products' => []];
        }
    }

    /**
     * Get configuration for each section
     * 
     * @param string $section
     * @return array|null
     */
    private function getSectionConfig($section)
    {
        $configs = [
            'top_deals' => [
                'category_ids' => [],
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'random' // Show random products with daily rotation
            ],
            'offers_for_you' => [
                'category_ids' => [],
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'new' // Sort by newer products (created_at)
            ],
            'top_deals_mobile' => [
                'category_ids' => [723], // Mobile category only (excludes accessories)
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'discount'
            ],
            'top_deals_laptops' => [
                'category_ids' => [76], // Laptop category only (excludes accessories)
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'discount'
            ],
            'top_deals_fashion' => [
                'category_ids' => [210, 211, 20], // Men's Wear (210), Women's Wear (211), and Men's & Women's Accessories (20) with all subcategories
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'discount'
            ],
            'top_deals_home_appliance' => [
                'category_ids' => [40], // Home Appliances category with all subcategories
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'discount'
            ],
            'top_deals_home_furnishing' => [
                'category_ids' => [45], // Home Furnishing category with all subcategories
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'discount'
            ],
            'bestsellers_kids' => [
                'category_ids' => [212, 1043], // Kid's Wear (212), Toys (1043) with all subcategories
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'bestseller'
            ],
            'bestsellers_kids_electrical_vehicles' => [
                'category_ids' => [1010], // Kid's Electrical Vehicles (1010) with all subcategories
                'category_slugs' => [],
                'category_names' => [],
                'search_terms' => [],
                'sort_type' => 'bestseller'
            ]
        ];

        return $configs[$section] ?? null;
    }

    /**
     * Shuffle array using date-based seed for daily rotation
     * 
     * @param array $array
     * @param int $seed
     * @return void
     */
    private function dailyShuffle(&$array, $seed)
    {
        mt_srand($seed);
        $count = count($array);
        for ($i = $count - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            if ($i != $j) {
                $temp = $array[$i];
                $array[$i] = $array[$j];
                $array[$j] = $temp;
            }
        }
    }

}