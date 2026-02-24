<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Imports\ProductsImport;
use App\Models\Seller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImages;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\Tag;
use App\Models\Unit;
use App\Models\Role;
use App\Models\Section;
use App\Models\Color;
use App\Models\Size;
use App\Models\ProductSpecification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Response;
use Illuminate\Support\Str;


class ProductApiController extends Controller
{
    public function getProducts(Request $request){ 
        $limit = $request->input('per_page'); // Default items per page
        $offset = (($request->input('page'))-1)*$limit; // Default page
        $filter = $request->input('filter', ''); // Filter query

        if(!isset($request->type)){
            $sellers = Seller::where('status',1)->select('id', 'name', 'fssai_lic_no', 'fssai_certificate','store_name')->orderBy('id','DESC')->get()->makeHidden(['logo_url','national_identity_card_url','address_proof_url','categories_array']) ->toArray();
        }
        // Get main categories and subcategories with proper structure
        $mainCategories = Category::where('status', 1)
            ->where('parent_id', 0)
            ->select('id', 'name', 'parent_id')
            ->orderBy('name', 'ASC')
            ->get();
        
        $categories = [];
        foreach ($mainCategories as $mainCategory) {
            // Add main category
            $categories[] = [
                'id' => $mainCategory->id,
                'name' => $mainCategory->name,
                'parent_id' => $mainCategory->parent_id,
                'is_main' => true
            ];
            
            // Get subcategories for this main category
            $subCategories = Category::where('status', 1)
                ->where('parent_id', $mainCategory->id)
                ->select('id', 'name', 'parent_id')
                ->orderBy('name', 'ASC')
                ->get();
            
            foreach ($subCategories as $subCategory) {
                $categories[] = [
                    'id' => $subCategory->id,
                    'name' => $subCategory->name,
                    'parent_id' => $subCategory->parent_id,
                    'is_main' => false
                ];
            }
        }
        
       // Initialize an array to hold the where conditions
        $where = [];

        if (isset($request->is_approved) && $request->is_approved !== "") {
            $where[] = ['p.is_approved', '=', $request->is_approved];
        }

        if (isset($request->seller) && $request->seller !== "") {
            $where[] = ['p.seller_id', '=', $request->seller];
            // Get the assigned categories from the seller table
            $assignedCategories = Seller::where('id', $request->seller)->value('categories');

            // Convert the assigned categories into an array
            $categoryIds = explode(',', $assignedCategories);

            // Query the categories based on the assigned categories from the seller
            $mainCategories = Category::whereIn('id', $categoryIds)
                ->where('parent_id', 0)
                ->select('id', 'name', 'parent_id')
                ->orderBy('name', 'ASC')
                ->get();
            
            $categories = [];
            foreach ($mainCategories as $mainCategory) {
                // Add main category
                $categories[] = [
                    'id' => $mainCategory->id,
                    'name' => $mainCategory->name,
                    'parent_id' => $mainCategory->parent_id,
                    'is_main' => true
                ];
                
                // Get subcategories for this main category
                $subCategories = Category::whereIn('id', $categoryIds)
                    ->where('parent_id', $mainCategory->id)
                    ->select('id', 'name', 'parent_id')
                    ->orderBy('name', 'ASC')
                    ->get();
                
                foreach ($subCategories as $subCategory) {
                    $categories[] = [
                        'id' => $subCategory->id,
                        'name' => $subCategory->name,
                        'parent_id' => $subCategory->parent_id,
                        'is_main' => false
                    ];
                }
            }
        }

        if (isset($request->category) && $request->category !== "") {
            $where[] = ['p.category_id', '=', $request->category];
        }

        // Packet products
        if (isset($request->type) && $request->type === 'packet_products') {
            $where[] = ['p.type', '=', 'packet'];
        }

        // Loose products
        if (isset($request->type) && $request->type === 'loose_products') {
            $where[] = ['p.type', '=', 'loose'];
        }

        // Sold Out
        if (isset($request->type) && $request->type === 'sold_out') {
            $where[] = [DB::raw('(pv.stock <= 0 OR pv.status = "0")'), '=', DB::raw('0')];
            $where[] = ['p.is_unlimited_stock', '=', 0];
        }

        // Low Stock
        if (isset($request->type) && $request->type === 'low_stock') {
            $low_stock_limit = Setting::where('variable', 'low_stock_limit')->first();
            if ($low_stock_limit) {
                $where[] = ['pv.stock', '<=', $low_stock_limit['value']];
                $where[] = ['pv.status', '=', '1'];
                $where[] = ['p.is_unlimited_stock', '!=', '1'];
            }
        }

        $products  = \DB::table('products as p')->select('p.id as id','p.id as product_id', 'p.name', 'p.seller_id', 'p.status', 'p.tax_id', 'p.image', 's.name as seller_name','s.id as seller_id',
         'p.indicator', 'p.manufacturer', 'p.made_in', 'p.return_status', 'p.cancelable_status', 'p.till_status',  'pv.id as product_variant_id', 'pv.price', 'pv.discounted_price', 'pv.measurement', 'pv.status as pv_status', 'pv.stock', 'pv.stock_unit_id', 'u.short_code', \DB::raw('(select short_code from units where units.id = pv.stock_unit_id) as stock_unit'))
        ->join('sellers as s', 'p.seller_id', '=', 's.id')
        ->join('product_variants as pv', 'p.id', '=', 'pv.product_id')
        //->join('order_status_lists as osl', 'p.till_status', '=', 'osl.id')
        ->join('units as u', 'pv.stock_unit_id', '=', 'u.id');

       // Add where conditions if any
        if (!empty($where)) {
            foreach ($where as $condition) {
                $products->where($condition[0], $condition[1], $condition[2]);
            }
        }
        $products = $products->orderBy('pv.id', 'desc');

        // Apply filter to all columns in all joined tables
        if ($filter) {
            $columns = [
                'p.id', 'pv.id', 'p.name','s.name','pv.price','pv.discounted_price','pv.measurement','pv.stock',
                // Add more columns as needed
            ];
            
            $products = $products->where(function($query) use ($filter, $columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$filter}%");
                }
            });
        }
        $total = $products->count();
        if (isset($limit)) {
            $products->limit($limit)->offset($offset);
        }
        $products = $products->get();
        $data = array(
            "categories" => $categories,
            "products" => $products,
         
        );
        if(!isset($request->type)){
            $data["sellers"] = $sellers;
        }
       
        return CommonHelper::responseWithData($data, $total);
    }

    public function getProducts_sellerapp(Request $request)
    {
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
                //$sort = 'price DESC';

                $sort = 'max_price DESC';

                $price = 'MAX(if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price))';
                $price_sort = 'if(pv.discounted_price > 0 && pv.discounted_price != 0, pv.discounted_price, pv.price) DESC';
            } elseif ($sort == 'low') {
                // $sort = 'price ASC';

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


            $seller_id = auth()->user()->seller->id;
            $brand_id = $request->get('brand_id');
            $seller_slug = '';
            $where = "";

            if (isset($request['search']) && $request['search'] != '') {
                $search = $request['search'];
                $where .= " AND ( p.`name` like '%" . $search . "%' OR p.`slug` like '%" . $search . "%' OR p.`tags` like '%" . $search . "%') ";
            }

            if (isset($request->section_id) && $request->section_id != "") {
                $section_id = $request->section_id;
                $section = Section::select("*")->where("id", "=", $section_id)->first();

                $product_ids = CommonHelper::getProductIdsSection($section);
                if ($product_ids !== "") {
                    $where .= "AND p.id IN  ($product_ids)";
                }
            }

            /*if (isset($request['product_id']) && !empty($request['product_id']) && is_numeric($request['product_id'])) {
                $where .= " AND p.`id` = " . $product_id;
            }*/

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
                        $category = $seller_category['categories'];
                        $where .= " AND s.`slug` =  '$seller_slug' AND p.category_id IN (" . $category . " )";
                    }else{
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                }
            }

            if (isset($request['slug']) && !empty($request['slug'])) {
                $slug = $request['slug'];
                $where .= " AND p.`slug` =  '$slug' ";
            }

            if (isset($seller_id) && !empty($seller_id) && is_numeric($seller_id)) {
                
                if (isset($request['category_id']) && !empty($request['category_id']) && is_numeric($request['category_id'])) {
                    
                    $seller_category = Seller::where('id', $seller_id)->first(['categories']);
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
                        $category = $seller_category['categories'];
                        $where .= " AND p.`seller_id` = " . $seller_id . " AND p.category_id IN (" . $category . " )";
                    }else{
                        return CommonHelper::responseError(__('no_products_found'));
                    }
                }
            }

            if (isset($request['category_id']) && !empty($request['category_id']) && is_numeric($request['category_id'])) {
                if (!isset($seller_id) && empty($seller_id) && !isset($request['seller_slug']) && empty($request['seller_slug'])) {
                    $where .= " AND p.`category_id`=" . $category_id;
                }
            }


            if (isset($request['category_id']) && !empty($request['category_id']) && is_numeric($request['category_id'])) {
                $where .= " AND p.`category_id`=" . $category_id;
            }

            if (isset($request['brand_id']) && !empty($request['brand_id']) && is_numeric($request['brand_id'])) {
                $where .= " AND p.`brand_id`=" . $brand_id;
            }




           // $seller_ids = CommonHelper::getSellerIds($request->latitude, $request->longitude);
            $seller_id =  $seller_id;

       
          

            $products = array();
            $i = 0;
       

           
             $products = Product::select('p.*','p.type as d_type', 's.store_name as seller_name','s.slug as seller_slug','s.status as seller_status')
                ->from('products as p')
                ->leftJoin('sellers as s', 'p.seller_id', '=', 's.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                // ->where('p.is_approved',1)
                // ->where('p.status',1)
                // ->where('c.status',1)
                // /*->where('s.categories', 'like', DB::raw('CONCAT("%", p.category_id ,"%")'))*/
                ->where('s.status',1)
                ->where('p.seller_id',$seller_id)
                
             ->groupBy("p.id");
                
                 if (isset($request->min_price) && isset($request->max_price) && intval($request->max_price)) {
                $products = $products->havingRaw(" min_price > " . intval(intval($request->min_price) - 1) . " and max_price < " . intval(intval($request->max_price) + 1));
            }
            if (isset($request->search) && $request->search != '') {
                $search = $request->search;
               
                    $products = $products->where(function($query) use ($search) {
                        $query->where('p.name', 'like', '%' . $search . '%')
                              ->orWhere('p.slug', 'like', '%' . $search . '%')
                              ->orWhere('p.tags', 'like', '%' . $search . '%');
                    });
                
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
            if (isset($request->is_approved) && $request->is_approved !== "") {
                $products = $products->where('p.is_approved', $request->is_approved);
            }

            $products_total = $products->get()->count();
           
            $products = $products->orderByRaw($sort)->skip($offset)->take($limit)->get();


            $products = $products->makeHidden(['seller_id','row_order','return_status',
                'cancelable_status','till_status','description','status','return_days','pincodes',
                'cod_allowed','pickup_location','tags','d_type','seller_name','seller_slug','seller_status',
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
                for ($k = 0; $k < count($variants); $k++) {
                    array_push($variantArray,CommonHelper::getProductVariant($variants[$k]['id'],$user_id));
                }
                $products[$i]['variants'] = $variantArray;
                $i++;
            }
//$total = DB::table('products')->where('status',1)-> where('is_approved', 1)->whereIn('seller_id', $seller_ids)->count();
$productSql = Product::from('products as p')->select(
                DB::raw('COUNT(p.id) AS total'),
                DB::raw('MIN((select MIN(if(discounted_price > 0, discounted_price, price)) from product_variants where product_variants.product_id = p.id)) as min_price'),
                DB::raw('MAX((select MAX(if(discounted_price > 0, discounted_price, price)) from product_variants where product_variants.product_id = p.id)) as max_price')
            )->leftJoin('product_variants as pv', 'pv.product_id', '=', 'p.id')->where('p.seller_id', $seller_id);
            
            
            if (isset($request->min_price) && isset($request->max_price) && intval($request->max_price)) {
                $productSql = $productSql->havingRaw(" min_price > " . intval(intval($request->min_price) - 1) . " and max_price < " . intval(intval($request->max_price) + 1));
            }

            if (isset($request->brand_ids) && $request->brand_ids != "") {
                $brand_ids = explode(",", $request->brand_ids);
                $productSql = $productSql->whereIn('p.brand_id', $brand_ids);
            }
            if (isset($request->sizes) && $request->sizes != "" && isset($request->unit_ids) && $request->unit_ids != "") {
                $sizes = explode(",", $request->sizes);
                $unit_ids = explode(",", $request->unit_ids);
                $productSql = $productSql->whereIn('pv.measurement', $sizes)->whereIn('pv.stock_unit_id', $unit_ids);
            }

            if ($where != "") {
                $productSql = $productSql->whereRaw(substr($where, 4));
            }
            

            $productResult = $productSql->first();
            $total_min_price = $productResult->min_price;
            $total_max_price = $productResult->max_price;
            $total =  $productResult->total;

            if (!empty($products)) {
                $brands = CommonHelper::getBrandsHavingProducts();
                $sizes = CommonHelper::getProductVariantsSize();
                //return CommonHelper::responseWithData($products,$total);
                return Response::json(array(
                    'status' => 1,
                    'message' => 'success',
                    'total' => $products_total,

                    // 'min_price' => $min_price ?? 0,
                    // 'max_price' => $max_price ?? 0,
                    // 'total_min_price' => $total_min_price ?? 0,
                    // 'total_max_price' => $total_max_price ?? 0,

                    // 'brands' => $brands,
                    // 'sizes' => $sizes,
                    'data' => $products
                ));
            } else {
                return CommonHelper::responseError(__('no_products_found'));
            }
            //dd($products);

        } catch (\Exception $e) {
            Log::info("Products Error : " . $e->getMessage());
            throw $e;
            return CommonHelper::responseError("Something Went Wrong!"); 
        }



    }

    public function getActiveProducts(){
        if(auth()->user()->role_id == Role::$roleSeller ){
            $products = Product::where('status', 1)->where('seller_id', auth()->user()->seller->id)->orderBy('id','DESC')->get()->toArray();
        }
        else{
            $products = Product::where('status', 1)->orderBy('id','DESC')->get()->toArray();
        }
        return CommonHelper::responseWithData($products);
    }

    public function save(Request $request){
        // \Log::info('Save : ',[$request->all()]);
        $validator = Validator::make($request->all(),[
            'name' => [ 'required',
                        Rule::unique('products')->where(function($query) use ($request) {
                            $query->where('seller_id', $request->seller_id);
                        })
                ],
          //  'slug' => 'required|unique:products,slug',
            'seller_id' => 'required',
            'description' => 'required',
            'warranty_description' => 'nullable|string',
            'warranty_description' => 'nullable|string',
            'image' => 'required_without:existing_main_image',
            'type' => 'required',
            'is_unlimited_stock' => 'required',

            'packet_measurement.*' =>  ['required_if:type,packet','numeric', Rule::notIn([0]),],
            'packet_price.*' =>  ['required_if:type,packet','numeric'],
            'packet_stock.*' =>  ['required_if:type,packet','numeric',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('is_unlimited_stock') == 0 && $value == 0 && $request->input('type') == 'packet' ) {
                        $fail($attribute.' must be greater than 0 when is_unlimited_stock is 0.');
                    }
                },],
            'packet_stock_unit_id.*' =>  ['required_if:type,packet','numeric'],
            'size_id.*' =>  ['required_if:type,packet','required_if:type,loose','exists:sizes,id'],

            'loose_measurement.*' =>  ['required_if:type,loose','numeric', Rule::notIn([0]),],
            'loose_price.*' =>  ['required_if:type,loose','numeric'],
            'category_id' => 'required',
            'max_allowed_quantity' => 'nullable|numeric',
            'delivery_option' => 'required|in:pay_by_yourself,add_delivery_charge',
            'delivery_charges' => 'nullable|numeric|min:0',
            'is_approved' => 'required',
        ],[
            'name.unique' => 'The product name has already been taken.',
            'seller_id.required' => 'The seller name field is required.',
            'is_unlimited_stock.required' => 'The Stock Limit field is required.',
            'category_id.required' => 'The Category name field is required.',
            'packet_measurement.*.required_if' => 'The Packet Measurement is required when the type is "Packet".',
            'packet_measurement.*.numeric' => 'The Packet Measurement  must be a number.',
            'packet_measurement.*.not_in' => 'The Packet Measurement must not be zero.',
            'packet_stock.*.required_if' => 'The Packet Stock is required when the type is "Packet".',
            'packet_stock.*.not_in' => 'The Packet Stock must not be zero.',
            'packet_stock_unit_id.*.required_if' => 'The Packet Stock Unit is required when the type is "Packet".',
            'size_id.*.required_if' => 'The Size is required for all product variants.',
            'size_id.*.exists' => 'The selected Size is invalid.',

            'loose_measurement.*.required_if' => 'The Loose Measurement is required when the type is "Loose".',
            'loose_measurement.*.numeric' => 'The Loose Measurement  must be a number.',
            'loose_measurement.*.not_in' => 'The Loose Measurement must not be zero.',
            'max_allowed_quantity.numeric' => 'The Maximum allowed quantity must be a number.',
            'delivery_charges.numeric' => 'The Delivery charges must be a number.',
            'delivery_charges.min' => 'The Delivery charges must be at least 0.',
        ]);
        
        // Add custom validation for slug uniqueness
        $validator->after(function ($validator) use ($request) {
            if ($request->has('slug') && $request->slug) {
                $query = Product::where('slug', $request->slug);
                if ($request->has('id') && $request->id) {
                    $query->where('id', '!=', $request->id);
                }
                if ($query->exists()) {
                    $validator->errors()->add('slug', 'The slug has already been taken.');
                }
            }
        });
        
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $variations = array();
        if($request->type == "packet") {
            foreach ($request->packet_measurement as $index => $item) {
                $data = array();
                $data['measurement'] = $request->packet_measurement[$index];
                $data['price'] = $request->packet_price[$index];
                $data['discounted_price'] = isset($request->packet_discounted_price[$index]) ? $request->packet_discounted_price[$index] : 0;
                $data['status'] = $request->packet_status[$index];
                $data['stock'] = ($request->is_unlimited_stock == 0)?$request->packet_stock[$index]:0;
                
                $data['stock_unit_id'] = $request->packet_stock_unit_id[$index];
                $variations[] = $data;
            }
        }else{
            foreach ($request->loose_measurement as $index => $item) {
                $data = array();
                $data['measurement'] = $request->loose_measurement[$index];
                $data['price'] = $request->loose_price[$index];
                $data['discounted_price'] = isset($request->loose_discounted_price[$index]) ? $request->loose_discounted_price[$index] : 0;
                $variations[] = $data;
            }
        }
        // if (count($variations) !== count(array_unique($variations, SORT_REGULAR))) {
        //     return CommonHelper::responseError("Variations are duplicate!");
        // }

        if($request->max_allowed_quantity == "" || $request->max_allowed_quantity == 0 ){
            $max_allowed_quantity = Setting::get_value('max_cart_items_count');
            if($max_allowed_quantity == "" || $max_allowed_quantity == 0 ){
                return CommonHelper::responseError("Maximum items allowed in cart in empty in store settings.");
            }
        }else{
            $max_allowed_quantity = $request->max_allowed_quantity;
        }

        DB::beginTransaction();
        
        try {
            $row_order = Product::max('row_order') + 1;
            $product = new Product();
            $product->name = $request->name;
            $product->slug = isset($request->slug) ? $request->slug : Str::slug($request->name.time());
            $product->row_order = $row_order;
            $product->tax_id = $request->tax_id ?? 0;
            $product->brand_id = $request->brand_id ?? "";
            $product->seller_id = $request->seller_id;
            $product->tags = $request->tags ?? "";
            $product->type = $request->type;
            $product->category_id = $request->category_id;
            $product->indicator = $request->product_type;
            $product->manufacturer = $request->manufacturer;
            $product->made_in = $request->made_in;
            $product->tax_included_in_price = $request->tax_included_in_price;
            $product->return_status = $request->return_status;
            $product->return_days = $request->return_days;
            $product->cancelable_status = $request->cancelable_status;
            $product->till_status = $request->till_status;
            $product->cod_allowed = $request->cod_allowed_status;
            $product->total_allowed_quantity = $max_allowed_quantity;
            $product->description = $request->description;
            $product->is_unlimited_stock = $request->is_unlimited_stock;
            $product->warranty_id = $request->warranty_id ?? null;
            $product->accessories_warranty_id = $request->accessories_warranty_id ?? null;
            $product->warranty_description = $request->warranty_description ?? null;
            $product->sku = $request->sku ?? null;
            $product->hsn_code = $request->hsn_code ?? null;
            // Handle delivery option and charges
            $product->delivery_option = $request->delivery_option ?? 'pay_by_yourself';
            $product->delivery_charges = ($request->delivery_option === 'pay_by_yourself') ? 0 : ($request->delivery_charges ?? 0);
            $product->self_life = $request->self_life ?? null;
            $product->added_by = auth()->user()->id;
            $require_products_approval = Seller::where('id', $product->seller_id)->pluck('require_products_approval')->first();
            if ($require_products_approval == 1) {
                $product->is_approved = 0;
            }elseif($require_products_approval == 0){
                $product->is_approved = 1;
            }
            $product->status = 1;
            $product->brand_id = $request->brand_id;
            $product->fssai_lic_no = $request->fssai_lic_no ?? "";
            if($request->fssai_lic_no != ""){
                $pattern = '/^[0-9]{14}$/';
                if (!preg_match($pattern, $request->fssai_lic_no)) {
                    return CommonHelper::responseError("Please enter valid FSSAI no.");
                }
            }
            $image = '';
            if($request->hasFile('image')){
                $file = $request->file('image');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('products', $file, $fileName);
            }elseif($request->has('existing_main_image')){
                $image = $request->existing_main_image; //for cloning product with existing main image
            }else{
                $image = $request->image; //for clonoing product
            }
            $product->image = $image;
            $product->save();

            // Handle existing other images for clone operation
            if($request->has('existing_other_images') && is_array($request->existing_other_images)){
                foreach($request->existing_other_images as $existingImageId){
                    $existingImage = ProductImages::find($existingImageId);
                    if($existingImage){
                        // Create a copy of the existing image for the new product
                        $newProductImage = new ProductImages();
                        $newProductImage->product_id = $product->id;
                        $newProductImage->product_variant_id = 0;
                        $newProductImage->image = $existingImage->image;
                        $newProductImage->save();
                    }
                }
            }
            
            if($request->hasFile('other_images')){
                CommonHelper::uploadProductImages($request->file('other_images'),$product->id);
            }

            /*Variance*/
            if($request->type == "packet"){

                foreach ($request->packet_measurement as $index => $item){

                    $data = array();
                    $data['product_id'] = $product->id;
                    $data['type'] = $request->type;
                    $data['title'] = $request->packet_title[$index] ?? null;
                    $data['color'] = $this->resolveVariantColorValue($product->id, $request->color_id[$index] ?? null);
                    // Get size code from size_id
                    $sizeId = $request->size_id[$index] ?? null;
                    $size = Size::find($sizeId);
                    $data['size'] = $size ? $size->size_code : null;
                    $data['material'] = $request->material_id[$index] ?? null;
                    $data['measurement'] = $request->packet_measurement[$index];
                    $data['price'] = $request->packet_price[$index];
                    $data['discounted_price'] = isset($request->packet_discounted_price[$index]) ? $request->packet_discounted_price[$index] : 0;
                    $data['status'] = $request->packet_status[$index] ?? 1;
                    $data['stock'] = ($request->is_unlimited_stock == 0)?$request->packet_stock[$index]:0;
                    $data['stock_unit_id'] = isset($request->packet_stock_unit_id[$index]) ? $request->packet_stock_unit_id[$index] : 0;
                    $data['mattress_size'] = $request->mattress_size[$index] ?? null;
                    $data['pack'] = $request->pack[$index] ?? null;
                    $data['pd_type'] = $request->pd_type[$index] ?? null;
                    $data['pattern_id'] = $request->pattern_id[$index] ?? null;
                    $data['no_of_pics'] = $request->packet_no_of_pics[$index] ?? null;
                    $data['weight_in_grams'] = $request->packet_weight_in_grams[$index] ?? null;
                    $data['capacity'] = $request->packet_capacity[$index] ?? null;
                    $data['dimensions'] = $request->packet_dimensions[$index] ?? null;
                    $data['height'] = $request->packet_height[$index] ?? null;
                    $data['flavour'] = $request->packet_flavour[$index] ?? null;

                    ProductVariant::insert($data);
                    $variant_id = DB::getPdo()->lastInsertId();
                    if($request->hasFile('packet_variant_images_'.$index)){
                        CommonHelper::uploadProductImages($request->file('packet_variant_images_'.$index),$product->id, $variant_id);
                    }
                }
            }

            if($request->type == "loose"){
                foreach ($request->loose_measurement as $index => $item){

                    $data = array();
                    $data['product_id'] = $product->id;
                    $data['type'] = $request->type;
                    $data['title'] = $request->loose_title[$index] ?? null;
                    $data['stock'] = ($request->is_unlimited_stock == 0)?($request->loose_stock[$index] ?? 0):0;
                    $data['stock_unit_id'] = $request->loose_stock_unit_id[$index] ?? 0;
                    $data['status'] = $request->loose_status[$index] ?? 1;
                    $data['measurement'] = $request->loose_measurement[$index];
                    $data['price'] = $request->loose_price[$index];
                    $data['discounted_price'] = isset($request->loose_discounted_price[$index]) ? $request->loose_discounted_price[$index] : 0;
                    $data['material'] = $request->material_id[$index] ?? null;
                    $data['pattern_id'] = $request->pattern_id[$index] ?? null;
                    $data['mattress_size'] = $request->mattress_size[$index] ?? null;
                    $data['pack'] = $request->pack[$index] ?? null;
                    $data['pd_type'] = $request->pd_type[$index] ?? null;
                    $data['no_of_pics'] = $request->loose_no_of_pics[$index] ?? null;
                    $data['weight_in_grams'] = $request->loose_weight_in_grams[$index] ?? null;
                    $data['capacity'] = $request->loose_capacity[$index] ?? null;
                    $data['dimensions'] = $request->loose_dimensions[$index] ?? null;
                    $data['color'] = $this->resolveVariantColorValue($product->id, $request->color_id[$index] ?? null);
                    // Get size code from size_id
                    $sizeId = $request->size_id[$index] ?? null;
                    $size = Size::find($sizeId);
                    $data['size'] = $size ? $size->size_code : null;

                    ProductVariant::insert($data);
                    $variant_id = DB::getPdo()->lastInsertId();
                    if($request->hasFile('loose_variant_images_'.$index)){
                        CommonHelper::uploadProductImages($request->file('loose_variant_images_'.$index),$product->id, $variant_id);
                    }
                }
                
                // Set main product status based on variants - if any variant is available, product is available
                $hasAvailableVariant = false;
                foreach ($request->loose_measurement as $index => $item) {
                    $variantStatus = $request->loose_status[$index] ?? 1;
                    if ($variantStatus == 1) {
                        $hasAvailableVariant = true;
                        break;
                    }
                }
                $product->status = $hasAvailableVariant ? 1 : 0;
                $product->save();
            }
            $tagIds = array_filter(array_map('trim', explode(',', $request->tag_ids)), function($value) {
                return $value !== '';
            });
            
            $product = Product::find($product->id);
            
            if ($product) {
                $existingTagIds = [];
                $newTagNames = [];
            
                // Separate integer IDs (existing tags) from string names (new tags)
                foreach ($tagIds as $tagId) {
                    if (is_numeric($tagId)) {
                        $existingTagIds[] = (int)$tagId;
                    } else {
                        $newTagNames[] = $tagId;
                    }
                }
            
                // Create new tags and get their IDs
                $newTagIds = [];
                foreach ($newTagNames as $tagName) {
                    $newTag = Tag::firstOrCreate(['name' => $tagName]);
                    $newTagIds[] = $newTag->id;
                }
            
                // Combine existing and new tag IDs
                $allTagIds = array_merge($existingTagIds, $newTagIds);
            
                            // Sync the tags with the product
            $product->tags()->sync($allTagIds);

            // Save product specifications
            if ($request->has('product_attributes')) {
                $productAttributes = $request->product_attributes;
                
                // If it's a JSON string, decode it
                if (is_string($productAttributes)) {
                    $productAttributes = json_decode($productAttributes, true);
                }
                
                if (is_array($productAttributes)) {
                    foreach ($productAttributes as $attributeId => $value) {
                        if ($value !== null && $value !== '') {
                            // Convert array values to JSON string for multiselect
                            if (is_array($value)) {
                                $value = json_encode($value);
                            }
                            
                            ProductSpecification::updateOrCreate(
                                [
                                    'product_id' => $product->id,
                                    'attribute_id' => $attributeId
                                ],
                                [
                                    'value' => $value
                                ]
                            );
                        }
                    }
                }
            }
        }

        DB::commit();
        } catch (\Exception $e) {
            Log::info("Error : ".$e->getMessage());
            DB::rollBack();
            // throw $e;
            return CommonHelper::responseError($e->getMessage());
        }

        return CommonHelper::responseSuccess("Product Saved Successfully!");
    }

    public function edit($id){
        $product = Product::with('seller','images','variants.images', 'variants.unit','variants.pattern','category', 'tax','madeInCountry','tags','specifications.attribute')
            ->where('id',$id)->first();
        //log::info('product edit function :=> ',[$product]);
        if(!$product){
            return CommonHelper::responseError("Product Not found!");
        }

        // Add color_id to each variant by looking up the color code
        foreach ($product->variants as $variant) {
            $this->transformVariantColorForResponse($variant);

            if ($variant->size) {
                $size = Size::where('size_code', $variant->size)->first();
                $variant->size_id = $size ? $size->id : null;
            }
        }

        return CommonHelper::responseWithData($product);
    }

    public function update(Request $request){
        $validator = Validator::make($request->all(),[
            'name' =>[ 'required',
                Rule::unique('products')->where(function($query) use ($request) {
                    $query->where('seller_id', $request->seller_id)->where('id', '!=', $request->id);
                })
            ],
            //'slug' => 'required|unique:products,slug,'.$request->id,
            'seller_id' => 'required',
            'description' => 'required',

            'type' => 'required',
            'is_unlimited_stock' => 'required',

            'packet_measurement.*' =>  ['required_if:type,packet','numeric', Rule::notIn([0]),],
            'packet_price.*' =>  ['required_if:type,packet','numeric'],
            'packet_stock.*' => [
                'required_if:type,packet',
                'numeric',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('type') === 'packet' && $request->input('is_unlimited_stock') == 0 && $value == 0) {
                        $fail('The Packet Stock must be greater than 0 when Limited Stock Limit.');
                    }
                },
            ],
            'packet_stock_unit_id.*' =>  ['required_if:type,packet','numeric'],
            'size_id.*' =>  ['required_if:type,packet','required_if:type,loose','exists:sizes,id'],

            'loose_measurement.*' =>  ['required_if:type,loose','numeric', Rule::notIn([0]),],
            'loose_price.*' =>  ['required_if:type,loose','numeric'],

            'category_id' => 'required',
            'delivery_option' => 'required|in:pay_by_yourself,add_delivery_charge',
        
        ],[
            'name.unique' => 'The product name has already been taken.',
            'seller_id.required' => 'The seller name field is required.',
            'is_unlimited_stock.required' => 'The Stock Limit field is required.',
            'category_id.required' => 'The Category name field is required.',
            'packet_measurement.*.required_if' => 'The Packet Measurement is required when the type is "Packet".',
            'packet_measurement.*.numeric' => 'The Packet Measurement  must be a number.',
            'packet_measurement.*.not_in' => 'The Packet Measurement must not be zero.',
            'packet_stock.*.required_if' => 'The Packet Stock is required when the type is "Packet".',
            'packet_stock.*.not_in' => 'The Packet Stock must not be zero.',
            'packet_stock_unit_id.*.required_if' => 'The Packet Stock Unit is required when the type is "Packet".',
            'size_id.*.required_if' => 'The Size is required for all product variants.',
            'size_id.*.exists' => 'The selected Size is invalid.',

            'loose_measurement.*.required_if' => 'The Loose Measurement is required when the type is "Loose".',
            'loose_measurement.*.numeric' => 'The Loose Measurement  must be a number.',
            'loose_measurement.*.not_in' => 'The Loose Measurement must not be zero.',
        ]);
        
        // Add custom validation for slug uniqueness
        $validator->after(function ($validator) use ($request) {
            if ($request->has('slug') && $request->slug) {
                $query = Product::where('slug', $request->slug);
                if ($request->has('id') && $request->id) {
                    $query->where('id', '!=', $request->id);
                }
                if ($query->exists()) {
                    $validator->errors()->add('slug', 'The slug has already been taken.');
                }
            }
        });
        
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $variations = array();
        if($request->type == "packet") {
            foreach ($request->packet_measurement as $index => $item) {
                $data = array();
                $data['measurement'] = $request->packet_measurement[$index];
                $data['price'] = $request->packet_price[$index];
                $data['discounted_price'] = isset($request->packet_discounted_price[$index]) ? $request->packet_discounted_price[$index] : 0;
                $data['status'] = $request->packet_status[$index];
                $data['stock'] = $request->packet_stock[$index];
                $data['stock_unit_id'] = $request->packet_stock_unit_id[$index];
                $data['pattern_id'] = $request->pattern_id[$index] ?? null;
                $variations[] = $data;
            }
        }else{
            foreach ($request->loose_measurement as $index => $item) {
                $data = array();
                $data['measurement'] = $request->loose_measurement[$index];
                $data['price'] = $request->loose_price[$index];
                $data['discounted_price'] = isset($request->loose_discounted_price[$index]) ? $request->loose_discounted_price[$index] : 0;
                $data['mattress_size'] = $request->mattress_size[$index] ?? null;
                $data['pattern_id'] = $request->pattern_id[$index] ?? null;
                $variations[] = $data;
            }
        }
        // if (count($variations) !== count(array_unique($variations, SORT_REGULAR))) {
        //     return CommonHelper::responseError("Variations are duplicate!");
        // }

        if($request->max_allowed_quantity == "" || $request->max_allowed_quantity == 0 ){
            $max_allowed_quantity = Setting::get_value('max_cart_items_count');
            if($max_allowed_quantity == " " || $max_allowed_quantity == 0 ){
                return CommonHelper::responseError("Maximum items allowed in cart in empty in store settings.");
            }
        }else{
            $max_allowed_quantity = $request->max_allowed_quantity;
        }

        DB::beginTransaction();
        try {
            $product_image_ids = json_decode($request->deleteImageIds);
            if(count($product_image_ids) !==0){
                foreach ($product_image_ids as $index => $product_image_id){
                    $image = ProductImages::find($product_image_id);
                    if($image){
                        //@Storage::disk('public')->delete($image->image);
                        $image->delete();
                    }
                }
            }

            $product = Product::find($request->id);
            $row_order = Product::max('row_order') + 1;
            $product->name = $request->name;

            $product->slug = isset($request->slug) ? $request->slug : Str::slug($request->name.time());

            $product->row_order = $row_order;
            $product->tax_id = $request->tax_id ?? 0;
            $product->brand_id = $request->brand_id;
            $product->seller_id = $request->seller_id;
            //$product->tag_ids = $request->tag_ids ?? "";
            $product->type = $request->type;
            $product->category_id = $request->category_id;
            $product->indicator = $request->product_type;
            $product->manufacturer = $request->manufacturer;
            $product->warranty_id = $request->warranty_id ?? null;
            $product->accessories_warranty_id = $request->accessories_warranty_id ?? null;
            $product->warranty_description = $request->warranty_description ?? null;
            $product->made_in = $request->made_in;
            $product->tax_included_in_price = $request->tax_included_in_price;
            $product->return_status = $request->return_status;
            $product->return_days = $request->return_days;
            $product->cancelable_status = $request->cancelable_status;
            $product->till_status = $request->till_status;
            $product->cod_allowed = $request->cod_allowed_status;
            $product->total_allowed_quantity = $max_allowed_quantity;
            $product->description = $request->description;
            $product->is_unlimited_stock = $request->is_unlimited_stock;
            $product->is_approved = $request->is_approved;
            $product->sku = $request->sku ?? null;
            $product->hsn_code = $request->hsn_code ?? null;
            // Handle delivery option and charges
            $product->delivery_option = $request->delivery_option ?? 'pay_by_yourself';
            $product->delivery_charges = ($request->delivery_option === 'pay_by_yourself') ? 0 : ($request->delivery_charges ?? 0);
            $product->self_life = $request->self_life ?? null;
            $product->fssai_lic_no = $request->fssai_lic_no ? $request->fssai_lic_no : "";
            if($request->fssai_lic_no != null){
                $pattern = '/^[0-9]{14}$/';
                if (!preg_match($pattern, $request->fssai_lic_no)) {
                    return CommonHelper::responseError("Please enter valid FSSAI no.");
                }
            }

            if($request->hasFile('image')){
                $file = $request->file('image');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('products', $file, $fileName);
                $product->image = $image;
            }
            
            if($request->hasFile('other_images')){
                CommonHelper::uploadProductImages($request->file('other_images'),$request->id);
            }
            
                   
           
            // Product status for loose type will be set after variants are saved
            
            $product->save();

            //Variance
            if($request->type == "packet"){
                foreach ($request->packet_measurement as $index => $item){
                    $variant = ProductVariant::find($request->variant_id[$index]);
                    if(!$variant){
                        $variant = new ProductVariant();
                    }
                    $variant->product_id = $product->id;
                    $variant->type = $request->type;
                    $variant->title = $request->packet_title[$index] ?? null;
                    $variant->color = $this->resolveVariantColorValue($product->id, $request->color_id[$index] ?? null);
                    // Get size code from size_id
                    $sizeId = $request->size_id[$index] ?? null;
                    $size = Size::find($sizeId);
                    $variant->size = $size ? $size->size_code : null;
                    $variant->material = $request->material_id[$index] ?? null;
                    $variant->measurement = $request->packet_measurement[$index];
                    $variant->price = $request->packet_price[$index];
                    $variant->discounted_price = isset($request->packet_discounted_price[$index]) ? $request->packet_discounted_price[$index] : 0;
                    $variant->status = $request->packet_status[$index] ?? 1;
                    $variant->stock = ($request->is_unlimited_stock == 0)?$request->packet_stock[$index]:0;
                    $variant->stock_unit_id = isset($request->packet_stock_unit_id[$index]) ? $request->packet_stock_unit_id[$index] : 0;
                    $variant->mattress_size = $request->mattress_size[$index] ?? null;
                    $variant->pack = $request->pack[$index] ?? null;
                    $variant->pd_type = $request->pd_type[$index] ?? null;
                    $variant->pattern_id = $request->pattern_id[$index] ?? null;
                    $variant->no_of_pics = $request->packet_no_of_pics[$index] ?? null;
                    $variant->weight_in_grams = $request->packet_weight_in_grams[$index] ?? null;
                    $variant->capacity = $request->packet_capacity[$index] ?? null;
                    $variant->dimensions = $request->packet_dimensions[$index] ?? null;
                    $variant->height = $request->packet_height[$index] ?? null;
                    $variant->flavour = $request->packet_flavour[$index] ?? null;
                    $variant->save();
                    if($request->hasFile('packet_variant_images_'.$index)){
                        CommonHelper::uploadProductImages($request->file('packet_variant_images_'.$index),$product->id, $variant->id);
                    }
                }
            }

            if($request->type == "loose"){
                foreach ($request->loose_measurement as $index => $item){
                    $variant = ProductVariant::find($request->variant_id[$index]);
                    if(!$variant){
                        $variant = new ProductVariant();
                    }
                    $variant->product_id = $product->id;
                    $variant->type = $request->type;
                    $variant->title = $request->loose_title[$index] ?? null;
                    $variant->stock = ($request->is_unlimited_stock == 0) ? ($request->loose_stock[$index] ?? 0) : 0;
                    $variant->stock_unit_id = $request->loose_stock_unit_id[$index] ?? 0;
                    $variant->status = $request->loose_status[$index] ?? 1;
                    $variant->measurement = $request->loose_measurement[$index];
                    $variant->price = $request->loose_price[$index];
                    $variant->discounted_price = isset($request->loose_discounted_price[$index]) ? $request->loose_discounted_price[$index] : 0;
                    $variant->color = $this->resolveVariantColorValue($product->id, $request->color_id[$index] ?? null);
                    // Get size code from size_id
                    $sizeId = $request->size_id[$index] ?? null;
                    $size = Size::find($sizeId);
                    $variant->size = $size ? $size->size_code : null;
                    $variant->material = $request->material_id[$index] ?? null;
                    $variant->mattress_size = $request->mattress_size[$index] ?? null;
                    $variant->pattern_id = $request->pattern_id[$index] ?? null;
                    $variant->pack = $request->pack[$index] ?? null;
                    $variant->pd_type = $request->pd_type[$index] ?? null;
                    $variant->no_of_pics = $request->loose_no_of_pics[$index] ?? null;
                    $variant->weight_in_grams = $request->loose_weight_in_grams[$index] ?? null;
                    $variant->capacity = $request->loose_capacity[$index] ?? null;
                    $variant->dimensions = $request->loose_dimensions[$index] ?? null;
                        $variant->save();
                    if($request->hasFile('loose_variant_images_'.$index)){
                        CommonHelper::uploadProductImages($request->file('loose_variant_images_'.$index),$product->id, $variant->id);
                    }
                }
                
                // Set main product status based on variants - if any variant is available, product is available
                $hasAvailableVariant = false;
                foreach ($request->loose_measurement as $index => $item) {
                    $variantStatus = $request->loose_status[$index] ?? 1;
                    if ($variantStatus == 1) {
                        $hasAvailableVariant = true;
                        break;
                    }
                }
                $product->status = $hasAvailableVariant ? 1 : 0;
                $product->save();
            }
            $tagIds = array_filter(array_map('trim', explode(',', $request->tag_ids)), function($value) {
                return $value !== '';
            });
            
            $product = Product::find($product->id);
            
            if ($product) {
                $existingTagIds = [];
                $newTagNames = [];
            
                // Separate integer IDs (existing tags) from string names (new tags)
                foreach ($tagIds as $tagId) {
                    if (is_numeric($tagId)) {
                        $existingTagIds[] = (int)$tagId;
                    } else {
                        $newTagNames[] = $tagId;
                    }
                }
            
                // Create new tags and get their IDs
                $newTagIds = [];
                foreach ($newTagNames as $tagName) {
                    $newTag = Tag::firstOrCreate(['name' => $tagName]);
                    $newTagIds[] = $newTag->id;
                }
            
                // Combine existing and new tag IDs
                $allTagIds = array_merge($existingTagIds, $newTagIds);
            
                // Sync the tags with the product
                $product->tags()->sync($allTagIds);
            }

            // Update product specifications
            if ($request->has('product_attributes')) {
                $productAttributes = $request->product_attributes;
                
                // If it's a JSON string, decode it
                if (is_string($productAttributes)) {
                    $productAttributes = json_decode($productAttributes, true);
                }
                
                if (is_array($productAttributes)) {
                    foreach ($productAttributes as $attributeId => $value) {
                        if ($value !== null && $value !== '') {
                            // Convert array values to JSON string for multiselect
                            if (is_array($value)) {
                                $value = json_encode($value);
                            }
                            
                            ProductSpecification::updateOrCreate(
                                [
                                    'product_id' => $product->id,
                                    'attribute_id' => $attributeId
                                ],
                                [
                                    'value' => $value
                                ]
                            );
                        }
                    }
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info("Error : ".$e->getMessage());
            throw $e;
            return CommonHelper::responseError("Something Went Wrong!");
        }
        return CommonHelper::responseSuccess("Product Updated Successfully!");
    }

    public function delete(Request $request){
        if(isset($request->id)){

            $productVariant= ProductVariant::find($request->id);
           
            if($productVariant){
                $product_id = $productVariant->product_id;   

                //@Storage::disk('public')->delete($category->image);
                $variantDeleteStatus =  $productVariant->delete();
                $variants = ProductVariant::where('product_id',$product_id)->get();
                if($variantDeleteStatus == true && $variants->count() == 0){
                    $product = Product::find($product_id);
                    if($product){
                        $product->delete();
                    }
                }

                 return CommonHelper::responseSuccess("Product Deleted Successfully!");
            }else{
                return CommonHelper::responseSuccess("Product Already Deleted!");
            }
        }
    }

    public function multipleDelete(Request $request){
        if(isset($request->ids)){
            $ids = explode(',' , $request->ids);
            $productVariants = ProductVariant::with('images')->whereIn('id',$ids)->get();
            foreach($productVariants as $productVariant) {
                $product_id = $productVariant->product_id;
                foreach ($productVariant->images as $image){
                    @Storage::disk('public')->delete($image->image);
                    $image->delete();
                }
                $productVariant->delete();

                //If All variant deleted remove main product
                $product = Product::with('variants','images')->where('id',$product_id)->first();
                if($product && count($product->variants)==0){
                    foreach ($productVariant->images as $image){
                        @Storage::disk('public')->delete($image->image);
                        $image->delete();
                    }
                    @Storage::disk('public')->delete($product->image);
                    $product->delete();
                }
            }
            return CommonHelper::responseSuccess("Selected all Product Deleted Successfully!");
        }
    }

    public function changeStatus(Request $request){
        if(isset($request->id)){
            $product = Product::find($request->id);
            if($product){
                //dd($product->status);
                $product->status = ($product->status == 1)?0:1;
                $product->save();
                return CommonHelper::responseSuccess("Products Status Updated Successfully!");
            }else{
                return CommonHelper::responseSuccess("Products Record not found!");
            }

        }
    }

    public function approveProduct(Request $request){
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:products,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $product = Product::find($request->id);
        if($product){
            $product->is_approved = 1;
            $product->save();
            return CommonHelper::responseSuccess("Product Approved Successfully!");
        }else{
            return CommonHelper::responseError("Product not found!");
        }
    }

    public function rejectProduct(Request $request){
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:products,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $product = Product::find($request->id);
        if($product){
            $product->is_approved = 0;
            $product->save();
            return CommonHelper::responseSuccess("Product Rejected Successfully!");
        }else{
            return CommonHelper::responseError("Product not found!");
        }
    }

    public function getProductsOrderList(Request $request){

        $validator = Validator::make($request->all(), [
            'category_id' => 'required',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $products = Product::where('category_id',$request->category_id)->orderBy('row_order','ASC')->get();
        return CommonHelper::responseWithData($products);
    }
    public function updateProductsOrder(Request $request){
        $products = $request->all();
        foreach ($products as $key => $product){
            $data = Product::find($product["id"]);
            $data->row_order = $product["row_order"];
            $data->save();
        }
        return CommonHelper::responseSuccess("Product Order Updated Successfully!");
    }

    public function bulkUpload(Request $request){
        $validator = Validator::make($request->all(),[
            'file' => 'required'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $filename = $_FILES["file"]["tmp_name"];
        $allowed_status = array("received", "processed", "shipped");
        if ($_FILES["file"]["size"] > 0 ) {
            $file = fopen($filename, "r");
            $headers = fgetcsv($file, 10000, ",");
            if (!$headers) {
                fclose($file);
                return CommonHelper::responseError('Invalid CSV file - missing headers');
            }
            $colMap = array_flip(array_map('trim', $headers));
            $getVal = function($row, $keys) use ($colMap) {
                foreach ((array)$keys as $k) {
                    if (isset($colMap[$k]) && isset($row[$colMap[$k]])) {
                        return trim($row[$colMap[$k]] ?? '');
                    }
                }
                return '';
            };
            $count = 0;
            while (($row = fgetcsv($file, 10000, ",")) !== FALSE) {
                $count++;
                $products = $row;
                $v = fn($k) => $getVal($row, $k);
                if (empty($v('Product Name'))) continue;
                if (empty($v('Category ID'))) {
                    return CommonHelper::responseError('Category ID is empty or invalid at row - ' . ($count+1));
                }
                if (empty($v('Seller_id'))) {
                    return CommonHelper::responseError('Seller ID is empty or invalid at row - ' . ($count+1));
                }
                $seller = Seller::select('name','categories')->where('id',$v('Seller_id'))->first();
                if (empty($seller)) {
                    return CommonHelper::responseError('Seller does not exist at row - ' . ($count+1));
                }
                // Use Subcategory ID when provided, else Category ID (main category)
                $categoryId = !empty(trim($v('Subcategory ID') ?? '')) ? $v('Subcategory ID') : $v('Category ID');
                $sellerCategoryIds = array_map('strval', array_filter(array_map('trim', explode(',', $seller->categories ?? ''))));
                $category = Category::find($categoryId);
                if (empty($category)) {
                    return CommonHelper::responseError('Category ID or Subcategory ID is invalid at row - ' . ($count+1));
                }
                $categoryIdStr = (string)$categoryId;
                $isValidCategory = in_array($categoryIdStr, $sellerCategoryIds);
                if (!$isValidCategory && $category) {
                    // Allow subcategory if its parent or any ancestor is in seller's categories
                    $cat = $category;
                    while ($cat && $cat->parent_id > 0) {
                        if (in_array((string)$cat->parent_id, $sellerCategoryIds)) {
                            $isValidCategory = true;
                            break;
                        }
                        $cat = Category::find($cat->parent_id);
                    }
                }
                if (!$isValidCategory) {
                    return CommonHelper::responseError('Category ID or Subcategory ID is not assigned to seller at row - ' . ($count+1));
                }
                if (!empty($v('Is Returnable?')) && $v('Is Returnable?') != 0 && $v('Is Returnable?') != 1) {
                    return CommonHelper::responseError('Is Returnable is invalid at row - ' . ($count+1));
                }
                if (!empty($v('Is cancel-able')) && $v('Is cancel-able') != 0 && $v('Is cancel-able') != 1) {
                    return CommonHelper::responseError('Is cancel-able is invalid at row - ' . ($count+1));
                }
                if ($v('Is cancel-able') == 1 && !in_array($v('Till which status'), $allowed_status)) {
                    return CommonHelper::responseError('Till status is invalid at row - ' . ($count+1));
                }
                if (empty($v('Description'))) {
                    return CommonHelper::responseError('Description is empty at row - ' . ($count+1));
                }
                if (empty($v('image'))) {
                    return CommonHelper::responseError('Image is empty at row - ' . ($count+1));
                }
                if (!empty($v('tax_id'))) {
                    $tax = Tax::where('id',$v('tax_id'))->first();
                    if (empty($tax)) {
                        return CommonHelper::responseError('Tax ID is invalid at row - ' . ($count+1));
                    }
                }
                $variantCount = 0;
                for ($i = 1; $i <= 50; $i++) {
                    $typeVal = $v("Type $i") ?: ($i === 1 ? $v("Type") : '');
                    if (!empty($typeVal)) $variantCount++;
                }
                if ($variantCount == 0) {
                    return CommonHelper::responseError('At least one variant required at row - ' . ($count+1));
                }
                $ids = Unit::select('id')->orderBy('id','ASC')->get();
                for ($i = 1; $i <= $variantCount; $i++) {
                    $typeVal = $v("Type $i") ?: ($i === 1 ? $v("Type") : '');
                    if (empty($typeVal) || !in_array($typeVal, ['packet','loose'])) {
                        return CommonHelper::responseError("Type $i is invalid at row - " . ($count+1));
                    }
                    $meas = $v("Measurement $i") ?: ($i === 1 ? $v("Measurement") : '');
                    if (empty($meas) || !is_numeric($meas)) {
                        return CommonHelper::responseError("Measurement $i is invalid at row - " . ($count+1));
                    }
                    $measUnitId = $v("Measurement Unit ID $i") ?: ($i === 1 ? $v("Measurement Unit ID") : '');
                    if (!empty($measUnitId)) {
                        $validUnit = $ids->contains('id', $measUnitId);
                        if (!$validUnit) {
                            return CommonHelper::responseError("Measurement Unit ID $i is invalid at row - " . ($count+1));
                        }
                    }
                    $price = (float)(($v("Price $i") ?: ($i === 1 ? $v("Price") : '')) ?: 0);
                    $discPrice = (float)(($v("Discounted Price $i") ?: ($i === 1 ? $v("Discounted Price") : '')) ?: 0);
                    if ($price <= $discPrice) {
                        return CommonHelper::responseError("Price must be greater than Discounted Price for variant $i at row - " . ($count+1));
                    }
                    $statusVal = $v("Status $i") ?: $v("Serve For $i") ?: ($i === 1 ? $v("Serve For") : '') ?: '1';
                    if (!in_array($statusVal, ['Available','Sold Out','1','0'])) {
                        return CommonHelper::responseError("Status $i is invalid at row - " . ($count+1));
                    }
                    $stock = $v("Stock $i") ?: ($i === 1 ? $v("Stock") : '');
                    if ($stock === '' || !is_numeric($stock)) {
                        return CommonHelper::responseError("Stock $i is invalid at row - " . ($count+1));
                    }
                    $stockUnitId = $v("Stock Unit ID $i") ?: ($i === 1 ? $v("Stock Unit ID") : '');
                    $validStockUnit = $ids->contains('id', $stockUnitId);
                    if (empty($stockUnitId) || !$validStockUnit) {
                        return CommonHelper::responseError("Stock Unit ID $i is invalid at row - " . ($count+1));
                    }
                }
            }
            fclose($file);

            DB::beginTransaction();
            $file = fopen($filename, "r");
            $headers = fgetcsv($file, 10000, ",");
            $colMap = array_flip(array_map('trim', $headers));
            $getVal = function($row, $keys) use ($colMap) {
                foreach ((array)$keys as $k) {
                    if (isset($colMap[$k]) && isset($row[$colMap[$k]])) {
                        return trim($row[$colMap[$k]] ?? '');
                    }
                }
                return '';
            };
            $count1 = 0;
            while (($row = fgetcsv($file, 10000, ",")) !== FALSE) {
                $count1++;
                $v = fn($k) => $getVal($row, $k);
                if (empty($v('Product Name'))) continue;

                $product_name = $v('Product Name');
                // Use Subcategory ID when provided, else Category ID
                $category_id = !empty(trim($v('Subcategory ID') ?? '')) ? $v('Subcategory ID') : $v('Category ID');
                $indicator = $v('Indicator') ?: 0;
                $manufacturer = $v('Manufacturer') ?: '';
                $made_in = $v('Made in') ?: '';
                $return_status = $v('Is Returnable?') !== '' ? $v('Is Returnable?') : 0;
                $cancel_status = $v('Is cancel-able') !== '' ? $v('Is cancel-able') : 0;
                $till_status = $v('Till which status') ?: '';
                $description = $v('Description') ?: '';
                $image = str_replace(' ', '-', strtolower($v('image') ?: ''));
                $seller_id = $v('Seller_id');
                $is_approved = ($v('Is_approved?') !== '') ? $v('Is_approved?') : 0;
                $brand_id = $v('Brand_id') ?: 0;
                $return_days = $v('return_days') ?: '0';
                $tax_id = $v('tax_id') ?: '0';
                $fssai_lic_no = $v('Fssai No') ?: '';
                $type = $v('Type 1') ?: $v('Type') ?: '';
                $slug = $v('Slug') ?: CommonHelper::slugify($product_name);
                $tag_ids = $v('tag_ids') ?: '';
                $warranty_id = $v('warranty_id') ?: null;
                $accessories_warranty_id = $v('accessories_warranty_id') ?: null;
                $warranty_description = $v('warranty_description') ?: null;
                $sku = $v('sku') ?: null;
                $hsn_code = $v('hsn_code') ?: null;
                $self_life = $v('self_life') ?: null;

                $seller = Seller::select('name','categories')->where('id',$seller_id)->first();
                $is_approved = ($is_approved !== '' && $is_approved !== null) ? $is_approved : (isset($seller->require_products_approval) && $seller->require_products_approval == 0 ? 1 : 0);

                $row_order = Product::max('row_order') + 1;
                $product = new Product();
                $product->name = $product_name;
                $product->row_order = $row_order;
                $product->slug = $slug ?: CommonHelper::slugify($product_name);
                $product->tags = $tag_ids ?: $product_name;
                $product->status = 1;
                $product->cod_allowed = 1;
                $product->total_allowed_quantity = 3;
                $product->category_id = $category_id;
                $product->indicator = $indicator;
                $product->manufacturer = $manufacturer;
                $product->made_in = $made_in;
                $product->return_status = $return_status;
                $product->cancelable_status = $cancel_status;
                $product->till_status = $till_status;
                $product->description = $description;
                $product->image = $image;
                $product->seller_id = $seller_id;
                $product->is_approved = $is_approved;
                $product->brand_id = $brand_id;
                $product->return_days = $return_days;
                $product->tax_id = $tax_id;
                $product->fssai_lic_no = $fssai_lic_no;
                $product->type = $type;
                if ($warranty_id !== null && $warranty_id !== '') $product->warranty_id = $warranty_id;
                if ($accessories_warranty_id !== null && $accessories_warranty_id !== '') $product->accessories_warranty_id = $accessories_warranty_id;
                if ($warranty_description !== null && $warranty_description !== '') $product->warranty_description = $warranty_description;
                if ($sku !== null && $sku !== '') $product->sku = $sku;
                if ($hsn_code !== null && $hsn_code !== '') $product->hsn_code = $hsn_code;
                if ($self_life !== null && $self_life !== '') $product->self_life = $self_life;
                $product->save();

                if (!empty($tag_ids)) {
                    $tagIds = array_filter(array_map('intval', array_map('trim', explode(',', $tag_ids))));
                    $product->tags()->sync($tagIds);
                }

                $gv = fn($k, $n) => $v("$k $n") ?: ($n === 1 ? $v($k) : '');
                $variantNum = 1;
                while (($typeVal = $gv("Type", $variantNum)) !== '') {
                    $variant = new ProductVariant();
                    $variant->product_id = $product->id;
                    $variant->type = $typeVal;
                    $variant->measurement = $gv("Measurement", $variantNum) ?: 0;
                    $variant->price = $gv("Price", $variantNum) ?: 0;
                    $variant->discounted_price = $gv("Discounted Price", $variantNum) ?: 0;
                    $statusVal = $gv("Status", $variantNum) ?: $gv("Serve For", $variantNum) ?: '1';
                    $variant->status = in_array($statusVal, ['Available', '1']) ? 1 : 0;
                    $variant->stock = $gv("Stock", $variantNum) ?: 0;
                    $variant->stock_unit_id = $gv("Stock Unit ID", $variantNum) ?: 1;
                    $variant->title = $gv("Title", $variantNum) ?: null;
                    $variant->pack = $gv("Pack", $variantNum) ?: null;
                    $variant->pd_type = $gv("PD Type", $variantNum) ?: null;
                    $colorId = $gv("Color ID", $variantNum);
                    $variant->color = $colorId ? $this->resolveVariantColorValue($product->id, $colorId) : null;
                    $sizeId = $gv("Size ID", $variantNum);
                    $size = $sizeId ? Size::find($sizeId) : null;
                    $variant->size = $size ? $size->size_code : null;
                    $variant->material = $gv("Material ID", $variantNum) ?: null;
                    $variant->pattern_id = $gv("Pattern ID", $variantNum) ?: null;
                    $variant->no_of_pics = $gv("No of pics", $variantNum) ?: null;
                    $variant->weight_in_grams = $gv("Weight in grams", $variantNum) ?: null;
                    $variant->capacity = $gv("Capacity", $variantNum) ?: null;
                    $variant->dimensions = $gv("Dimensions", $variantNum) ?: null;
                    $variant->height = $gv("Height", $variantNum) ?: null;
                    $variant->mattress_size = $gv("Mattress Size", $variantNum) ?: null;
                    $variant->flavour = $gv("Flavour", $variantNum) ?: null;
                    $variant->save();
                    $variantNum++;
                }
            }
            fclose($file);

                DB::commit();
            // } catch (\Exception $e) {
            //     DB::rollBack();
            //     Log::info("Error : ".$e->getMessage());
            //     //throw $e;
            //     return CommonHelper::responseError("Please review the CSV file and compare it with the sample file or follow the provided instructions.");
            // }
            //Excel::import(new ProductsImport, $request->file('file')->store('temp'));
            return CommonHelper::responseSuccess("All Products Imported Successfully!");
        }
    }
    public function getProduct(Request $request){
        $validator = Validator::make($request->all(),[ 
            'product_id' => 'required',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $product_id=$request->product_id;
        $product = Product::with('seller','images','variants.images', 'variants.unit','category', 'tax','madeInCountry','brand','tags')->where('id',$product_id)->first();
        if(!$product){
            return CommonHelper::responseError("Product Not found!");
        }
        foreach ($product->variants as $variant) {
            $this->transformVariantColorForResponse($variant);
        }
        return CommonHelper::responseWithData($product);
    }

    public function downloadProductDataExcel(Request $request){
        $products = Product::with(['variants','tags'])->get();
        $requestSellerId = $request->filled('seller_id') ? (int) $request->seller_id : null;
        if (auth()->user()->role_id == Role::$roleSeller && auth()->user()->seller) {
            $allowedSellerId = auth()->user()->seller->id;
            $sellerId = ($requestSellerId !== null && $requestSellerId != $allowedSellerId) ? $allowedSellerId : ($requestSellerId ?? $allowedSellerId);
            $products = Product::with(['variants','tags'])->where('seller_id', $sellerId)->get();
        } elseif ($requestSellerId !== null) {
            $products = Product::with(['variants','tags'])->where('seller_id', $requestSellerId)->get();
        }
        $csvData = [];

        // Base header fields (aligned with add product form)
        $header =  ['ID','Slug','Product Name','Category ID','Subcategory ID','Indicator', 'Manufacturer', 'Made in','Is Returnable?','Is cancel-able','Till which status','Description','image','Seller_id','Is_approved?','Brand_id','return_days','tax_id','Fssai No','tag_ids','warranty_id','accessories_warranty_id','warranty_description','sku','hsn_code','self_life'];

        // Determine the maximum number of variants across all products (min 1 for template)
        $maxVariants = max(1, $products->map(function($product) {
            return $product->variants->count();
        })->max() ?? 0);

        // Generate dynamic headers for variants
        for ($i = 1; $i <= $maxVariants; $i++) {
            $header[] = "Product Variant ID $i";
            $header[] = "Type $i";
            $header[] = "Measurement $i";
            $header[] = "Price $i";
            $header[] = "Discounted Price $i";
            $header[] = "Status $i";
            $header[] = "Stock $i";
            $header[] = "Stock Unit ID $i";
            $header[] = "Title $i";
            $header[] = "Pack $i";
            $header[] = "PD Type $i";
            $header[] = "Color ID $i";
            $header[] = "Size ID $i";
            $header[] = "Material ID $i";
            $header[] = "Pattern ID $i";
            $header[] = "No of pics $i";
            $header[] = "Weight in grams $i";
            $header[] = "Capacity $i";
            $header[] = "Dimensions $i";
            $header[] = "Height $i";
            $header[] = "Mattress Size $i";
            $header[] = "Flavour $i";
        }

        // Add the header to CSV data
        $csvData[] = $header;

        // If no products, add sample row as template
        if ($products->isEmpty()) {
            $sampleRow = [
                '', 'sample-product', 'Sample Product', '190', '773', '0', '', '', '0', '1', 'received',
                'Sample description', 'upload/images/sample.jpg', '1', '1', '0', '0', '0', '', '', '', '', '', '', '', '', '',
            ];
            for ($i = 1; $i <= $maxVariants; $i++) {
                $sampleRow[] = $i === 1 ? '' : '';
                $sampleRow[] = 'packet';
                $sampleRow[] = $i;
                $sampleRow[] = $i === 1 ? '100' : (100 + $i * 50);
                $sampleRow[] = $i === 1 ? '90' : (90 + $i * 45);
                $sampleRow[] = '1';
                $sampleRow[] = '10';
                $sampleRow[] = '1';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
                $sampleRow[] = '';
            }
            $csvData[] = $sampleRow;
        }

        // Generate rows for each product (use tags() relationship; products.tags column is string and would shadow it)
        foreach ($products as $product) {
            $description = str_replace(["\r", "\n"], ' ', $product->description);
            $tagIdsStr = $product->relationLoaded('tags') ? $product->getRelation('tags')->pluck('id')->implode(',') : $product->tags()->pluck('id')->implode(',');
            $cat = Category::find($product->category_id);
            $mainCatId = ($cat && $cat->parent_id > 0) ? $cat->parent_id : $product->category_id;
            $subCatId = ($cat && $cat->parent_id > 0) ? $product->category_id : '';
            $row = [
                $product->id,
                $product->slug ?? '',
                $product->name,
                $mainCatId,
                $subCatId,
                $product->indicator,
                $product->manufacturer,
                $product->made_in,
                $product->return_status,
                $product->cancelable_status,
                $product->till_status,
                $description,
                $product->image,
                $product->seller_id,
                $product->is_approved,
                $product->brand_id,
                $product->return_days,
                $product->tax_id,
                $product->fssai_lic_no,
                $tagIdsStr,
                $product->warranty_id ?? '',
                $product->accessories_warranty_id ?? '',
                $product->warranty_description ?? '',
                $product->sku ?? '',
                $product->hsn_code ?? '',
                $product->self_life ?? '',
            ];

            foreach ($product->variants as $variant) {
                $sizeId = $variant->size ? \App\Models\Size::where('size_code', $variant->size)->value('id') : '';
                $row[] = $variant->id;
                $row[] = strtolower($variant->type ?? 'packet');
                $row[] = $variant->measurement;
                $row[] = $variant->price;
                $row[] = $variant->discounted_price;
                $row[] = $variant->status == 1 ? '1' : '0';
                $row[] = $variant->stock;
                $row[] = $variant->stock_unit_id;
                $row[] = $variant->title ?? '';
                $row[] = $variant->pack ?? '';
                $row[] = $variant->pd_type ?? '';
                $row[] = $variant->color ?? '';
                $row[] = $sizeId;
                $row[] = $variant->material ?? '';
                $row[] = $variant->pattern_id ?? '';
                $row[] = $variant->no_of_pics ?? '';
                $row[] = $variant->weight_in_grams ?? '';
                $row[] = $variant->capacity ?? '';
                $row[] = $variant->dimensions ?? '';
                $row[] = $variant->height ?? '';
                $row[] = $variant->mattress_size ?? '';
                $row[] = $variant->flavour ?? '';
            }

            $remainingColumns = ($maxVariants - $product->variants->count()) * 22;
            for ($i = 0; $i < $remainingColumns; $i++) {
                $row[] = '';
            }

            // Add the row to CSV data
            $csvData[] = $row;
        }

        // Set headers to prompt file download
        $filename = "products.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        // Create a callback to write the CSV data
        $callback = function() use ($csvData) {
            $output = fopen('php://output', 'w');
            foreach ($csvData as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        };

        // Return the response as a stream
        return response()->stream($callback, 200, $headers);
    }
    public function bulkUpdate(Request $request) {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt'
        ]);
    
        $path = $request->file('file')->getRealPath();
        $data = array_map('str_getcsv', file($path));
    
        // Get headers from the first row
        $headers = array_shift($data);
    
        $isSeller = (auth()->check() && auth()->user()->role_id == Role::$roleSeller);
        $sellerId = $request->filled('seller_id') ? (int) $request->seller_id : null;
        if ($sellerId === null && $isSeller && auth()->user()->seller) {
            $sellerId = auth()->user()->seller->id;
        }
        if ($isSeller && auth()->user()->seller && $sellerId !== null && (int) auth()->user()->seller->id !== $sellerId) {
            return CommonHelper::responseError('You can only bulk update your own products.');
        }
    
        // Begin a transaction
        DB::beginTransaction();
    
        try {
            foreach ($data as $row) {
                if (count($headers) !== count($row)) {
                    // If they don't match, skip this row or handle the error accordingly
                    continue;
                }
                $rowData = array_combine($headers, $row);
    
                // Update product data (support both old and new CSV format with Slug)
                $updateCategoryId = !empty(trim($rowData['Subcategory ID'] ?? '')) ? ($rowData['Subcategory ID'] ?? 0) : ($rowData['Category ID'] ?? 0);
                $updateData = [
                    'name' => $rowData['Product Name'] ?? '',
                    'category_id' => $updateCategoryId,
                    'indicator' => !empty($rowData['Indicator']) ? $rowData['Indicator'] : 0,
                    'manufacturer' => $rowData['Manufacturer'] ?? '',
                    'made_in' => $rowData['Made in'] ?? '',
                    'return_status' => $rowData['Is Returnable?'] ?? 0,
                    'cancelable_status' => $rowData['Is cancel-able'] ?? 0,
                    'till_status' => $rowData['Till which status'] ?? '',
                    'description' => $rowData['Description'] ?? '',
                    'image' => $rowData['image'] ?? '',
                    'seller_id' => $rowData['Seller_id'] ?? 0,
                    'is_approved' => $rowData['Is_approved?'] ?? 0,
                    'brand_id' => $rowData['Brand_id'] ?? 0,
                    'return_days' => $rowData['return_days'] ?? 0,
                    'tax_id' => $rowData['tax_id'] ?? 0,
                    'fssai_lic_no' => $rowData['Fssai No'] ?? '',
                ];
                if (isset($rowData['Slug']) && $rowData['Slug'] !== '') $updateData['slug'] = $rowData['Slug'];
                if (isset($rowData['warranty_id']) && $rowData['warranty_id'] !== '') $updateData['warranty_id'] = $rowData['warranty_id'];
                if (isset($rowData['accessories_warranty_id']) && $rowData['accessories_warranty_id'] !== '') $updateData['accessories_warranty_id'] = $rowData['accessories_warranty_id'];
                if (isset($rowData['warranty_description']) && $rowData['warranty_description'] !== '') $updateData['warranty_description'] = $rowData['warranty_description'];
                if (isset($rowData['sku']) && $rowData['sku'] !== '') $updateData['sku'] = $rowData['sku'];
                if (isset($rowData['hsn_code']) && $rowData['hsn_code'] !== '') $updateData['hsn_code'] = $rowData['hsn_code'];
                if (isset($rowData['self_life']) && $rowData['self_life'] !== '') $updateData['self_life'] = $rowData['self_life'];

                // When seller_id sent from frontend (or set for seller user): restrict to that seller's products
                if ($sellerId !== null) {
                    $updateData['seller_id'] = $sellerId;
                    $productId = trim($rowData['ID'] ?? '');
                    if ($productId !== '' && $productId !== '0') {
                        if (!Product::where('id', $productId)->where('seller_id', $sellerId)->exists()) {
                            continue; // skip row – not this seller's product
                        }
                    }
                }

                $product = Product::updateOrCreate(
                    ['id' => $rowData['ID']],
                    $updateData
                );
                if (isset($rowData['tag_ids']) && $rowData['tag_ids'] !== '') {
                    $tagIds = array_filter(array_map('intval', array_map('trim', explode(',', $rowData['tag_ids']))));
                    $product->tags()->sync($tagIds);
                }
     
                // Update product variants
$variantsData = [];
$variantIndex = 1;

while (isset($rowData["Product Variant ID {$variantIndex}"]) && $rowData["Product Variant ID {$variantIndex}"] !== '') {
    $id = (int)$rowData["Product Variant ID {$variantIndex}"];
    $type = $rowData["Type {$variantIndex}"] ?? '';
    $measurement = $rowData["Measurement {$variantIndex}"] ?? '';
    $price = (float)($rowData["Price {$variantIndex}"] ?? 0);
    $discounted_price = (float)($rowData["Discounted Price {$variantIndex}"] ?? 0);
    $statusVal = $rowData["Status {$variantIndex}"] ?? $rowData["Serve For {$variantIndex}"] ?? '1';
    $status = in_array($statusVal, ['1', 'Available']) ? 1 : 0;
    $stock = (int)($rowData["Stock {$variantIndex}"] ?? 0);
    $stock_unit_id = (int)($rowData["Stock Unit ID {$variantIndex}"] ?? 1);

    if ($id <= 0) {
        $variantIndex++;
        continue;
    }

    $size = ($rowData["Size ID {$variantIndex}"] ?? '') ? Size::find($rowData["Size ID {$variantIndex}"]) : null;
    $colorId = $rowData["Color ID {$variantIndex}"] ?? '';
    $colorVal = $colorId ? $this->resolveVariantColorValue($product->id, $colorId) : null;
    // Empty string to null for nullable columns to avoid SQL "Incorrect integer value" / invalid datetime
    $emptyToNull = function ($v) { return ($v === '' || $v === null) ? null : $v; };
    $emptyToInt = function ($v) { return ($v === '' || $v === null) ? null : (int) $v; };
    $variantsData[] = [
        'id' => $id,
        'product_id' => $product->id,
        'type' => $type ?: null,
        'measurement' => $measurement,
        'price' => $price,
        'discounted_price' => $discounted_price,
        'status' => $status,
        'stock' => $stock,
        'stock_unit_id' => $stock_unit_id,
        'title' => $emptyToNull($rowData["Title {$variantIndex}"] ?? null),
        'pack' => $emptyToNull($rowData["Pack {$variantIndex}"] ?? null),
        'pd_type' => $emptyToNull($rowData["PD Type {$variantIndex}"] ?? null),
        'color' => $colorVal,
        'size' => $size ? $size->size_code : null,
        'material' => $emptyToInt($rowData["Material ID {$variantIndex}"] ?? null),
        'pattern_id' => $emptyToInt($rowData["Pattern ID {$variantIndex}"] ?? null),
        'no_of_pics' => $emptyToInt($rowData["No of pics {$variantIndex}"] ?? null),
        'weight_in_grams' => $emptyToInt($rowData["Weight in grams {$variantIndex}"] ?? null),
        'capacity' => $emptyToNull($rowData["Capacity {$variantIndex}"] ?? null),
        'dimensions' => $emptyToNull($rowData["Dimensions {$variantIndex}"] ?? null),
        'height' => $emptyToNull($rowData["Height {$variantIndex}"] ?? null),
        'mattress_size' => $emptyToNull($rowData["Mattress Size {$variantIndex}"] ?? null),
        'flavour' => $emptyToNull($rowData["Flavour {$variantIndex}"] ?? null),
    ];

    $variantIndex++;
}

foreach ($variantsData as $variantData) {
    // When seller_id is set: only update variants that belong to this product
    if ($sellerId !== null) {
        $existingVariant = ProductVariant::find($variantData['id']);
        if ($existingVariant && $existingVariant->product_id != $product->id) {
            continue; // variant belongs to another product, skip
        }
    }
    ProductVariant::updateOrCreate(
        ['id' => $variantData['id']],
        $variantData
    );
}
            }
    
            // Commit transaction
            DB::commit();
            return CommonHelper::responseSuccess("Products and variants updated successfully!");
        } catch (\Exception $e) {
            // Rollback transaction on error
            DB::rollBack();
    
            return CommonHelper::responseError("Products and variants not updated! Error: " . $e->getMessage());
        }
    }
   public function getProductVariants(Request $request)
{
    // Set default values for pagination
    $limit = $request->input('per_page', 10); // Default to 10 items per page if not provided
    $page = $request->input('page', 1); // Default to the first page if not provided
    $offset = ($page - 1) * $limit; // Calculate offset

    if($request->has('limit')){
        $limit = $request->limit;
        $offset = $request->offset;
    }

    // Step 1: Query the database and retrieve the raw data
    $rawProducts = \DB::table('products as p')
        ->select(
            'p.id as id',
            'p.id as product_id', 
            'p.name', 
            'p.seller_id', 
            'p.status', 
            'p.tax_id', 
            'p.image', 
            's.name as seller_name',
            's.id as seller_id',
            'p.indicator', 
            'p.manufacturer', 
            'p.made_in',  
            'pv.id as product_variant_id', 
            'pv.type',
            'pv.price', 
            'pv.discounted_price', 
            'pv.measurement', 
            'pv.status as pv_status', 
            'pv.stock', 
            'pv.stock_unit_id', 
            'u.short_code', 
            \DB::raw('(select short_code from units where units.id = pv.stock_unit_id) as stock_unit')
        )
        ->join('sellers as s', 'p.seller_id', '=', 's.id')
        ->join('product_variants as pv', 'p.id', '=', 'pv.product_id')
        ->join('units as u', 'pv.stock_unit_id', '=', 'u.id')
        ->where('p.is_unlimited_stock', 0);

        // Apply search filter
    if ($request->has('search')) {
        $search = $request->input('search');
        $rawProducts = $rawProducts->where(function($query) use ($search) {
            $query->where('p.name', 'LIKE', "%$search%") ->orWhere('s.name', 'LIKE', "%$search%")->orWhere('pv.id', 'LIKE', "%$search%")->orWhere('pv.stock', 'LIKE', "%$search%");
        });
    }

    if (auth()->user()->role_id == Role::$roleSeller) {
        $rawProducts = $rawProducts->where('p.seller_id', auth()->user()->seller->id);
    }

    $rawProducts = $rawProducts->orderBy('id', 'DESC')
        ->get()
        ->toArray();

    // Step 2: Group the products and handle loose variants
    $groupedProducts = [];
    foreach ($rawProducts as $product) {
        // Manually append the image_url using the product model accessor
        $productModel = Product::find($product->product_id); // Fetch the product model
        $product->image_url = $productModel->image_url;

        if ($product->type == 'loose') {
            // Group loose type products into a single entry
            if (isset($groupedProducts[$product->product_id])) {
                // Concatenate fields for loose products
                $groupedProducts[$product->product_id]['measurement'] .= ', ' . $product->measurement . ' ' . $product->stock_unit;
                $groupedProducts[$product->product_id]['price'] .= ',' . $product->price;
                $groupedProducts[$product->product_id]['discounted_price'] .= ',' . $product->discounted_price;
                $groupedProducts[$product->product_id]['stock_unit_id'] .= ',' . $product->stock_unit_id;
            } else {
                // Initialize the first loose variant entry
                $groupedProducts[$product->product_id] = [
                    'id' => $product->id,
                    'product_id' => $product->product_id,
                    'name' => $product->name,
                    'seller_id' => $product->seller_id,
                    'seller_name' => $product->seller_name,
                    'status' => $product->status,
                    'tax_id' => $product->tax_id,
                    'image' => $product->image,
                    'image_url' => $product->image_url,
                    'indicator' => $product->indicator,
                    'manufacturer' => $product->manufacturer,
                    'made_in' => $product->made_in,
                    'product_variant_id' => $product->product_variant_id,
                    'type' => $product->type,
                    'price' => $product->price,
                    'discounted_price' => $product->discounted_price,
                    'measurement' => $product->measurement . ' ' . $product->stock_unit, // Proper format
                    'pv_status' => $product->pv_status,
                    'stock' => $product->stock,
                    'stock_unit_id' => $product->stock_unit_id,
                    'short_code' => $product->short_code,
                    'stock_unit' => $product->stock_unit
                ];
            }
        }
         else {
            // For non-loose variants, add them as they are
            $groupedProducts[$product->product_variant_id] = [
                'id' => $product->id,
                'product_id' => $product->product_id,
                'name' => $product->name,
                'seller_id' => $product->seller_id,
                'seller_name' => $product->seller_name,
                'status' => $product->status,
                'tax_id' => $product->tax_id,
                'image' => $product->image,
                'image_url' => $product->image_url, // Add image_url here
                'indicator' => $product->indicator,
                'manufacturer' => $product->manufacturer,
                'made_in' => $product->made_in,
                'product_variant_id' => $product->product_variant_id,
                'type' => $product->type,
                'price' => $product->price,
                'discounted_price' => $product->discounted_price,
                'measurement' => $product->measurement .' '.$product->stock_unit ,
                'pv_status' => $product->pv_status,
                'stock' => $product->stock,
                'stock_unit_id' => $product->stock_unit_id,
                'short_code' => $product->short_code,
                'stock_unit' => $product->stock_unit
            ];
        }
    }

    // Step 3: Apply limit and offset after grouping
    $groupedProducts = array_values($groupedProducts); // Ensure it's indexed
    $totalCount = count($groupedProducts); // Get the total count

    // Apply pagination (limit and offset)
    $groupedProducts = array_slice($groupedProducts, $offset, $limit);

    return CommonHelper::responseWithData($groupedProducts, $totalCount);
}

    public function updateVariantStock(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:product_variants,id',
            'stock' => 'required|integer|min:0',
        ],[
            'id.required' => 'The product variant ID is required.',
            'id.integer' => 'The product variant ID must be a valid integer.',
            'id.exists' => 'The selected product variant does not exist.',
            
            'stock.required' => 'The stock quantity must be a valid integer.',
            'stock.integer' => 'The stock quantity must be a valid integer.',
            'stock.min' => 'The stock quantity cannot be less than 0.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        //try {
            
            // Fetch the product variant by id
            $variant = ProductVariant::findOrFail($request->id);
            if ($variant->type == 'packet') {
            // Update stock value
                $variant->stock = $request->stock;
                $variant->save();

                if ($variant->stock <= 0) {
                    $variant->status = 0; // here status 0 => "Sold Out" & 1 => "Available"
                    $variant->save();
                }else{
                    $variant->status = 1; // here status 0 => "Sold Out" & 1 => "Available"
                    $variant->save();
                }
            }
            else if ($variant->type == 'loose') {
                // Update stock value
                $product_id = $variant->product_id;
                $product = Product::find($product_id); // Use find() for a single record
            
                // Check if product is found
                if ($product) {
                    // Update product status based on request stock
                    $product->status = $request->stock <= 0 ? 0 : 1; // 0 => "Sold Out", 1 => "Available"
                    $product->save(); // Save the product status
            
                    // Fetch all loose variants for the product
                    $loose_variants = ProductVariant::where('product_id', $product_id)->get();
            
                    foreach ($loose_variants as $loose_variant) {
                        // Update stock for each loose variant
                        $loose_variant->stock = $request->stock;
                        $loose_variant->status = $request->stock <= 0 ? 0 : 1; // Set status based on stock
                        $loose_variant->save(); // Save each loose variant
                    }
                }
            }
    
            // Return success response
            return CommonHelper::responseSuccess('Stock updated successfully');
            
        // } catch (\Exception $e) {
        //     // Handle any other errors (e.g., database or server-related issues)
        //     \Log::error('Stock update error: ' . $e->getMessage());
        //     return CommonHelper::responseError('Failed to update stock, please try again later');
        // }
    }
    
    public function cloneProduct(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'seller_id' => 'required|exists:sellers,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        DB::beginTransaction();
        try {
            // Get the original product with all relationships
            $originalProduct = Product::with([
                'variants',
                'images',
                'specifications',
                'category'
            ])->find($request->product_id);

            if (!$originalProduct) {
                return CommonHelper::responseError("Product not found!");
            }

            // Check if the target seller has the category assigned
            $targetSeller = Seller::find($request->seller_id);
            if (!$targetSeller) {
                return CommonHelper::responseError("Target seller not found!");
            }

            $sellerCategories = explode(',', $targetSeller->categories);
            $productCategoryId = $originalProduct->category_id;
            
            // First check if seller has the exact category
            if (in_array($productCategoryId, $sellerCategories)) {
                // Exact match found, proceed with cloning
            } else {
                // Check for parent and grandparent category compatibility
                $isCompatible = false;
                
                // Get the product's category and check its hierarchy
                $productCategory = Category::find($productCategoryId);
                if ($productCategory) {
                    // Check parent category
                    if ($productCategory->parent_id && in_array($productCategory->parent_id, $sellerCategories)) {
                        $isCompatible = true;
                    } else {
                        // Check grandparent category
                        if ($productCategory->parent_id) {
                            $parentCategory = Category::find($productCategory->parent_id);
                            if ($parentCategory && $parentCategory->parent_id && in_array($parentCategory->parent_id, $sellerCategories)) {
                                $isCompatible = true;
                            }
                        }
                    }
                }
                
                if (!$isCompatible) {
                    return CommonHelper::responseError("The target seller is not assigned to the product's category. Please assign the category to the seller first.");
                }
            }

            // Generate unique slug
            $baseSlug = Str::slug($originalProduct->name);
            $sellerName = Str::slug($targetSeller->name);
            $sellerStoreName = Str::slug($targetSeller->store_name);
            $timestamp = time();
            $newSlug = $baseSlug . '-' . $sellerStoreName . '-' . $timestamp;

            // Ensure slug uniqueness
            $counter = 1;
            while (Product::where('slug', $newSlug)->exists()) {
                $newSlug = $baseSlug . '-' . $sellerStoreName . '-' . $timestamp . '-' . $counter;
                $counter++;
            }

            // Create new product
            $newProduct = new Product();
            $newProduct->name = $originalProduct->name;
            $newProduct->slug = $newSlug;
            $newProduct->row_order = Product::max('row_order') + 1;
            $newProduct->tax_id = $originalProduct->tax_id;
            $newProduct->brand_id = $originalProduct->brand_id;
            $newProduct->seller_id = $request->seller_id;
            $newProduct->tags = $originalProduct->tags;
            $newProduct->type = $originalProduct->type;
            $newProduct->category_id = $originalProduct->category_id;
            $newProduct->indicator = $originalProduct->indicator;
            $newProduct->manufacturer = $originalProduct->manufacturer;
            $newProduct->made_in = $originalProduct->made_in;
            $newProduct->tax_included_in_price = $originalProduct->tax_included_in_price;
            $newProduct->return_status = $originalProduct->return_status;
            $newProduct->return_days = $originalProduct->return_days;
            $newProduct->cancelable_status = $originalProduct->cancelable_status;
            $newProduct->till_status = $originalProduct->till_status;
            $newProduct->cod_allowed = $originalProduct->cod_allowed;
            $newProduct->total_allowed_quantity = $originalProduct->total_allowed_quantity;
            $newProduct->description = $originalProduct->description;
            $newProduct->is_unlimited_stock = $originalProduct->is_unlimited_stock;
            $newProduct->warranty_id = $originalProduct->warranty_id;
            $newProduct->accessories_warranty_id = $originalProduct->accessories_warranty_id;
            $newProduct->warranty_description = $originalProduct->warranty_description;
            $newProduct->sku = $originalProduct->sku;
            $newProduct->hsn_code = $originalProduct->hsn_code;
            $newProduct->delivery_charges = $originalProduct->delivery_charges;
            $newProduct->self_life = $originalProduct->self_life;
            $newProduct->fssai_lic_no = $originalProduct->fssai_lic_no;
            $newProduct->added_by = auth()->user()->id;
            $newProduct->status = 0; // Set to inactive initially
            $newProduct->is_approved = 0; // Set to unapproved initially
            
            // Copy the image from original product
            $newProduct->image = $originalProduct->image;

            // Check if seller requires product approval
            $require_products_approval = $targetSeller->require_products_approval;
            if ($require_products_approval == 1) {
                $newProduct->is_approved = 0;
            } else {
                $newProduct->is_approved = 1;
            }

            // Debug: Log the product data before saving
            $newProduct->save();

            // Clone product variants
            foreach ($originalProduct->variants as $variant) {
                $newVariant = new ProductVariant();
                $newVariant->product_id = $newProduct->id;
                $newVariant->type = $variant->type;
                $newVariant->title = $variant->title;
                $newVariant->color = $variant->color;
                $newVariant->size = $variant->size;
                $newVariant->material = $variant->material;
                $newVariant->pattern_id = $variant->pattern_id;
                $newVariant->measurement = $variant->measurement;
                $newVariant->price = $variant->price;
                $newVariant->discounted_price = $variant->discounted_price;
                $newVariant->stock = $variant->stock;
                $newVariant->stock_unit_id = $variant->stock_unit_id;
                $newVariant->status = $variant->status;
                $newVariant->mattress_size = $variant->mattress_size;
                $newVariant->pack = $variant->pack;
                $newVariant->pd_type = $variant->pd_type;
                $newVariant->no_of_pics = $variant->no_of_pics;
                $newVariant->weight_in_grams = $variant->weight_in_grams;
                $newVariant->capacity = $variant->capacity;
                $newVariant->dimensions = $variant->dimensions;
                $newVariant->height = $variant->height;
                $newVariant->flavour = $variant->flavour;
                $newVariant->save();

                // Clone variant images
                foreach ($variant->images as $image) {
                    $newImage = new ProductImages();
                    $newImage->product_id = $newProduct->id;
                    $newImage->product_variant_id = $newVariant->id;
                    $newImage->image = $image->image;
                    $newImage->save();
                }
            }

            // Clone product images (main product images)
            foreach ($originalProduct->images as $image) {
                $newImage = new ProductImages();
                $newImage->product_id = $newProduct->id;
                $newImage->product_variant_id = 0;
                $newImage->image = $image->image;
                $newImage->save();
            }

            // Clone product specifications
            foreach ($originalProduct->specifications as $specification) {
                $newSpecification = new ProductSpecification();
                $newSpecification->product_id = $newProduct->id;
                $newSpecification->title = $specification->title;
                $newSpecification->value = $specification->value;
                $newSpecification->save();
            }

            DB::commit();

            return CommonHelper::responseSuccess("Product cloned successfully! The new product has been created with ID: " . $newProduct->id);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Product cloning error: " . $e->getMessage());
            return CommonHelper::responseError("Something went wrong while cloning the product!");
        }
    }

    public function getSellersWithCategories()
    {
        try {
            $sellers = Seller::where('status', 1)
                ->select('id', 'name', 'store_name', 'categories')
                ->orderBy('name', 'ASC')
                ->get();

            // Transform sellers to include category names as arrays
            $sellers->transform(function ($seller) {
                $categoryIds = [];
                $categoryNames = [];
                $categoryObjects = [];
                
                if ($seller->categories) {
                    $categoryIds = explode(',', $seller->categories);
                    $categories = \App\Models\Category::whereIn('id', $categoryIds)->get();
                    
                    // Create arrays for different formats
                    $categoryNames = $categories->pluck('name')->toArray();
                    $categoryObjects = $categories->map(function($category) {
                        return [
                            'id' => $category->id,
                            'name' => $category->name,
                            'parent_id' => $category->parent_id
                        ];
                    })->toArray();
                }
                
                // Add multiple formats for flexibility
                $seller->categories_array = $categoryNames; // Array of names
                $seller->categories_objects = $categoryObjects; // Array of objects with id, name, parent_id
                $seller->categories_ids = $categoryIds; // Array of IDs
                
                return $seller;
            });

            return CommonHelper::responseWithData($sellers);
        } catch (\Exception $e) {
            Log::error("Error getting sellers with categories: " . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    public function getProductsForCloning(Request $request)
    {
        try {
            $query = Product::with(['seller:id,name,store_name', 'category:id,name,parent_id'])
                ->select([
                    'id', 'name', 'description', 'image', 'seller_id', 'category_id', 
                    'is_approved', 'status', 'created_at'
                ]);

            // Apply filters
            if ($request->has('category_id') && $request->category_id) {
                $query->where('category_id', $request->category_id);
            }

            if ($request->has('seller_id') && $request->seller_id) {
                $query->where('seller_id', $request->seller_id);
            }

            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            // Only show approved products
            $query->where('is_approved', 1);

            // Paginate results
            $perPage = $request->get('per_page', 15);
            $products = $query->orderBy('created_at', 'desc')->paginate($perPage);

            // Transform data for frontend
            $products->getCollection()->transform(function ($product) {
                // Get full category path
                $categoryPath = $this->getCategoryPath($product->category);
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'image_url' => $product->image ? asset('storage/' . $product->image) : asset('assets/images/default-product.png'),
                    'seller_name' => $product->seller ? $product->seller->name : 'N/A',
                    'seller_store' => $product->seller ? $product->seller->store_name : 'N/A',
                    'category_name' => $product->category ? $product->category->name : 'N/A',
                    'category_path' => $categoryPath,
                    'category_id' => $product->category_id,
                    'warranty_description' => $product->warranty_description,
                    'is_approved' => $product->is_approved,
                    'status' => $product->status,
                    'created_at' => $product->created_at->format('Y-m-d H:i:s')
                ];
            });

            return CommonHelper::responseSuccessWithData('Products retrieved successfully', $products);

        } catch (\Exception $e) {
            return CommonHelper::responseError('Error retrieving products: ' . $e->getMessage());
        }
    }

    private function getCategoryPath($category)
    {
        if (!$category) {
            return 'N/A';
        }

        $path = [$category->name];
        $currentCategory = $category;

        // Traverse up the category hierarchy
        while ($currentCategory->parent_id && $currentCategory->parent_id != 0) {
            $parentCategory = \App\Models\Category::find($currentCategory->parent_id);
            if ($parentCategory) {
                array_unshift($path, $parentCategory->name);
                $currentCategory = $parentCategory;
            } else {
                break;
            }
        }

        return implode(' > ', $path);
    }

    private function resolveVariantColorValue($productId, $colorValue)
    {
        if ($colorValue === null || $colorValue === '') {
            return null;
        }

        if (is_array($colorValue)) {
            $colorValue = reset($colorValue);
        }

        if (is_numeric($colorValue)) {
            $color = Color::find($colorValue);
            return $color ? $color->id : null;
        }

        $color = $this->findColorByCode($colorValue);
        if ($color) {
            return $color->id;
        }

        return $colorValue;
    }

    private function transformVariantColorForResponse($variant)
    {
        if (!$variant) {
            return;
        }

        $rawColorValue = $variant->color;
        $variant->color_id = null;
        $variant->color_codes = null;

        if ($rawColorValue === null || $rawColorValue === '') {
            $variant->color = null;
            return;
        }

        if (is_numeric($rawColorValue)) {
            $colorModel = Color::find($rawColorValue);
            if ($colorModel) {
                $variant->color_id = $colorModel->id;
                $variant->color_codes = $this->formatColorCodesForEdit($colorModel->color_code);
                $variant->color = $this->getAllColorCodes($colorModel->color_code);
            } else {
                $variant->color = null;
            }
            return;
        }

        $colorModel = $this->findColorByCode($rawColorValue);
        if ($colorModel) {
            $variant->color_id = $colorModel->id;
        }
        $variant->color_codes = $this->formatColorCodesForEdit($rawColorValue);
    }

    private function getFirstColorCode($colorCodeData)
    {
        if (empty($colorCodeData)) {
            return null;
        }

        try {
            $decoded = json_decode($colorCodeData, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded[0]; // Return first color code from array
            }
        } catch (\Exception $e) {
            // If not JSON, return as is (for backward compatibility)
        }

        return $colorCodeData;
    }

    private function getAllColorCodes($colorCodeData)
    {
        if (empty($colorCodeData)) {
            return null;
        }

        try {
            $decoded = json_decode($colorCodeData, true);
            if (is_array($decoded) && !empty($decoded)) {
                // Return all color codes as comma-separated string
                return implode(',', $decoded);
            }
        } catch (\Exception $e) {
            // If not JSON, return as is (for backward compatibility)
        }

        return $colorCodeData;
    }

    private function findColorByCode($colorCode)
    {
        if (empty($colorCode)) {
            return null;
        }

        // First try to find by exact color_code match (for old single color codes)
        $color = Color::where('color_code', $colorCode)->first();
        if ($color) {
            return $color;
        }

        // Handle comma-separated color codes (new format)
        if (strpos($colorCode, ',') !== false) {
            $colorCodesArray = explode(',', $colorCode);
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

        // If not found, try to find colors that contain this color code in their JSON array
        $colors = Color::all();
        foreach ($colors as $color) {
            try {
                $colorCodes = json_decode($color->color_code, true);
                if (is_array($colorCodes) && in_array($colorCode, $colorCodes)) {
                    return $color;
                }
            } catch (\Exception $e) {
                // If JSON decode fails, continue to next color
                continue;
            }
        }

        return null;
    }

    private function formatColorCodesForEdit($colorCodeData)
    {
        if (empty($colorCodeData)) {
            return [];
        }

        // If it's comma-separated (new format), split it into array
        if (strpos($colorCodeData, ',') !== false) {
            return array_map('trim', explode(',', $colorCodeData));
        }

        // If it's a single color code, return as array
        return [$colorCodeData];
    }

    /**
     * Calculate seller earnings after shipping charges, commission, and TDS
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function calculateSellerEarnings(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:0',
                'seller_id' => 'required|exists:sellers,id',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $amount = $request->amount;
            $sellerId = $request->seller_id;

            // Get seller commission percentage
            $seller = Seller::find($sellerId);
            if (!$seller) {
                return CommonHelper::responseError('Seller not found');
            }

            $deliveryCharge = 0;
            $deliveryChargeData = null;

            if ($request->filled('latitude') && $request->filled('longitude')) {
                $deliveryChargeData = \App\Helpers\DeliveryChargeHelper::calculateDeliveryCharges(
                    $request->latitude,
                    $request->longitude,
                    [$sellerId],
                    $amount,
                    []
                );

                if ($deliveryChargeData['status'] == 1 && isset($deliveryChargeData['data']['total_charge'])) {
                    $deliveryCharge = $deliveryChargeData['data']['total_charge'];
                }
            }

            // Cap shipping charges at maximum 200
            $shippingCharges = min($deliveryCharge, 200);

            // Subtract shipping charges from amount
            $amountAfterShipping = $amount - $shippingCharges;

            // If commission is not set or is 0, use default 5%
            $commissionPercentage = $seller->commission ?? 5;
            if ($commissionPercentage == 0) {
                $commissionPercentage = 5;
            }

            // Calculate commission amount on amount after shipping
            $commissionAmount = ($amountAfterShipping * $commissionPercentage) / 100;

            // Amount after commission (GST removed as per request)
            $amountAfterCommission = $amountAfterShipping - $commissionAmount;

            // Calculate TDS (0.1% of amount after commission)
            $tdsAmount = ($amountAfterCommission * 0.1) / 100;

            // Final amount seller will get
            $finalAmount = $amountAfterCommission - $tdsAmount;

            return CommonHelper::responseSuccessWithData('Seller earnings calculated successfully', [
                'original_amount' => round($amount, 2),
                'delivery_charge_calculated' => round($deliveryCharge, 2),
                'shipping_charges_deducted' => round($shippingCharges, 2),
                'amount_after_shipping' => round($amountAfterShipping, 2),
                'commission_percentage' => $commissionPercentage,
                'commission_amount' => round($commissionAmount, 2),
                'amount_after_commission' => round($amountAfterCommission, 2),
                'tds_amount' => round($tdsAmount, 2),
                'final_amount_seller_gets' => round($finalAmount, 2),
                'delivery_info' => $deliveryChargeData['data'] ?? [
                    'note' => 'Delivery charges not calculated because location was not provided.'
                ]
            ]);

        } catch (\Exception $e) {
            return CommonHelper::responseError($e->getMessage());
        }
    }
}
