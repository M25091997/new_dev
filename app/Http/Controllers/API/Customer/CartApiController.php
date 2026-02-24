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
use App\Models\Category;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\ProductImages;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\Transaction;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\User;
use function App\Models\Setting;
use App\Helpers\HandlingFeeHelper;

use Response;

class CartApiController extends Controller
{
    public function getUserCart(Request $request){
        /*$request->city_id = 1;
        $request->latitude = 23.2419997;
        $request->longitude = 69.6669324;*/

        $validator = Validator::make($request->all(), [
            'latitude' => 'required',
            'longitude' => 'required',
        ],[
            'latitude.required' => 'The latitude field is required.',
            'longitude.required' => 'The longitude field is required.'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        /*$limit = ($request->limit)??10;
        $offset = ($request->offset)??0;*/

        $type = $request->get('type','');
        $user_id = ($request->user('api-customers') ? $request->user('api-customers')->id : null) ?? auth('api-customers')->id() ?? auth()->id() ?? '';

        $variant_ids = explode(",",$request->variant_ids);

        if(ProductHelper::isItemAvailableInUserCart($user_id)){

            $res = Cart::select('carts.*','products.slug','products.cod_allowed','products.image', 'products.is_unlimited_stock', 'products.seller_id', 'products.category_id',
                'sellers.longitude',  'sellers.latitude', 'sellers.city_id')
                ->Join('products', 'carts.product_id', '=', 'products.id')
                ->Join('product_variants', 'carts.product_variant_id', '=', 'product_variants.id')
                ->leftJoin('sellers', 'products.seller_id', '=', 'sellers.id')
                ->where('carts.save_for_later','=',0)
                ->where('user_id','=',$user_id);
            if($request->variant_ids && $request->variant_ids !== ""){
                $res = $res->whereIn('carts.product_variant_id', $variant_ids);
            }
            $res = $res->orderBy('created_at','DESC')
                //->skip($offset)->take($limit)
                ->get();

            $seller_ids = array_values(array_unique( array_column($res->toArray(),'seller_id')));

            $res = $res->makeHidden(['user_id','id','save_for_later','type','stock_unit_name','image','images','created_at','updated_at','seller_id']);

            foreach ($res as $key => $row) {

                /*$vertices_x = $row->boundary_points ? array_column(json_decode($row->boundary_points, true), "lng") : [];    // lng x-coordinates of the vertices of the polygon
                $vertices_y = $row->boundary_points ? array_column(json_decode($row->boundary_points, true), "lat") : [];    // lat y-coordinates of the vertices of the polygonn
                $points_polygon = count($vertices_x);  // number vertices - zero-based array
                if (CommonHelper::isInPolygon($points_polygon, $vertices_x, $vertices_y, $request->longitude, $request->latitude)) {
                    $row['is_deliverable'] = 1;
                } else {
                    $row['is_deliverable'] = 0;
                }*/

                // if(isset($row->max_deliverable_distance) && $row->max_deliverable_distance != 0 && $row->max_deliverable_distance != ""){
                //     if(CommonHelper::isDeliverable($row->max_deliverable_distance, $row->longitude, $row->latitude, $request->longitude, $request->latitude)){
                //         $row['is_deliverable'] = 1;
                //     }else{
                //         $row['is_deliverable'] = 0;
                //     }
                // }else{
                //     $row['is_deliverable'] = 0;
                // }

                if(isset($row->city_id) && $row->city_id != 0 && $row->city_id != ""){
                    if(CommonHelper::isDeliverable($row->city_id, $request->latitude, $request->longitude )){
                        $row['is_deliverable'] = 1;
                    }else{
                        $row['is_deliverable'] = 0;
                    }
                }else{
                    $row['is_deliverable'] = 0;
                }


                $item = ProductVariant::select('product_variants.*','products.cod_allowed','products.seller_id as seller_id','products.name',
                        'products.type as d_type','products.cod_allowed','products.slug','products.image','products.category_id',
                        'products.total_allowed_quantity', 'product_variants.measurement',
                        DB::raw('(select short_code from units where units.id = product_variants.stock_unit_id) AS stock_unit_name')
                    )
                    ->Join('products', 'product_variants.product_id', '=', 'products.id')
                    ->where('product_variants.id',$row->product_variant_id )
                    ->groupBy('product_variants.id')
                    ->orderBy('created_at','DESC')
                    ->first();
                
                $item = $item->makeHidden(['image','created_at','updated_at']);



                //$res[$key]->image = CommonHelper::getImages($res->product_id);
                //$res[$key]->item = $item;

                $res[$key]->type = $item->type;
                $res[$key]->measurement = $item->measurement;

                // $taxed = ProductHelper::getTaxableAmount($item->id);
                /*$res[$key]->discounted_price = ($item->discounted_price != 0 && $item->discounted_price != "") ? $taxed->taxable_amount : $item->discounted_price;
                $res[$key]->price = ($item->discounted_price == 0 || $item->discounted_price == "") ? $taxed->taxable_amount : $item->price;
                $res[$key]->taxable_amount = $taxed->taxable_amount;*/

                // Apply price hike for customer-facing views
                $originalDiscountedPrice = floatval($item->discounted_price ?? 0);
                $mainPrice = floatval($item->price ?? 0);
                $categoryId = $item->category_id ?? null;
                
                // Get category_id from product if not available
                if ($categoryId === null && isset($row->product_id)) {
                    $product = \App\Models\Product::select('category_id')->where('id', $row->product_id)->first();
                    $categoryId = $product->category_id ?? null;
                }
                
                if ($originalDiscountedPrice > 0) {
                    $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $categoryId);
                    $res[$key]->discounted_price = CommonHelper::doubleNumber($hikedPrice);
                } else {
                    $res[$key]->discounted_price = CommonHelper::doubleNumber($originalDiscountedPrice);
                }
                
                $res[$key]->price = CommonHelper::doubleNumber($mainPrice);
                $res[$key]->taxable_amount = CommonHelper::doubleNumber($res[$key]->discounted_price ?? 0);

                $res[$key]->stock = $item->stock;
                
                // Check if variant has its own images, if not use product images
                $variantImages = CommonHelper::getImages($row->product_id, $row->product_variant_id);
                $productImages = CommonHelper::getImages($row->product_id, 0); // 0 means main product images
                $res[$key]->images = (!empty($variantImages) && count($variantImages) > 0) ? $variantImages : $productImages;
                
                $res[$key]->total_allowed_quantity = $item->total_allowed_quantity;
                
                // Check if variant has its own title, if not use product name
                $res[$key]->name = (!empty($item->title) && trim($item->title) !== '') ? $item->title : $item->name;
                
                $res[$key]->unit_code = $item->unit->short_code??'';
                $res[$key]->stock_unit_name = $item->stock_unit_name;
                $res[$key]->status = $item->status;
                $res[$key]->category_id = $item->category_id;
            }

            /*Save for Later*/
            if($request->is_checkout != 1) {
                $result = Cart::with('images')->select('carts.*','products.cod_allowed', 'products.image', 'products.is_unlimited_stock',
                    'sellers.longitude',  'sellers.latitude')
                    ->Join('products', 'carts.product_id', '=', 'products.id')
                    ->Join('product_variants', 'carts.product_variant_id', '=', 'product_variants.id')
                    ->leftJoin('sellers', 'products.seller_id', '=', 'sellers.id')
                    ->where('carts.save_for_later', 1)
                    ->where('user_id', '=', $user_id)
                    ->orderBy('created_at', 'DESC')
                    ->get();
                  
                $result = $result->makeHidden(['user_id', 'id', 'save_for_later', 'type', 'stock_unit_name', 'image', 'images', 'created_at', 'updated_at', 'boundary_points']);
                foreach ($result as $key => $rows) {

                    /*$vertices_x = $rows->boundary_points ? array_column(json_decode($rows->boundary_points, true), "lng") : [];    // lng x-coordinates of the vertices of the polygon
                    $vertices_y = $rows->boundary_points ? array_column(json_decode($rows->boundary_points, true), "lat") : [];    // lat y-coordinates of the vertices of the polygon
                    $points_polygon = count($vertices_x);  // number vertices - zero-based array
                    if (CommonHelper::isInPolygon($points_polygon, $vertices_x, $vertices_y, $request->longitude, $request->latitude)) {
                        $rows['is_deliverable'] = 1;
                    } else {
                        $rows['is_deliverable'] = 0;
                    }*/

                    if(isset($rows->max_deliverable_distance) && $rows->max_deliverable_distance != 0 && $rows->max_deliverable_distance != ""){
                        if(CommonHelper::isDeliverable($rows->max_deliverable_distance, $rows->longitude, $rows->latitude, $request->longitude, $request->latitude)){
                            $rows['is_deliverable'] = 1;
                        }else{
                            $rows['is_deliverable'] = 0;
                        }
                    }else{
                        $rows['is_deliverable'] = 0;
                    }

                    $item = ProductVariant::select('product_variants.*', 'products.cod_allowed', 'products.seller_id as seller_id', 'products.name',
                        'products.type as d_type', 'products.cod_allowed', 'products.slug', 'products.image',
                        'products.total_allowed_quantity', 'product_variants.measurement',
                        DB::raw('(select short_code from units where units.id = product_variants.stock_unit_id) AS stock_unit_name')
                    )
                        ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
                        ->where('product_variants.id', '=', $rows->product_variant_id)
                        ->groupBy('product_variants.id')
                        ->orderBy('created_at', 'DESC')
                        ->first();
                    $item = $item->makeHidden(['image', 'created_at', 'updated_at']);
                    //$result[$key]->image = CommonHelper::getImages($request->product_id);
                    //$result[$key]->item = $item;

                    $result[$key]->type = $item->type;
                    $result[$key]->measurement = $item->measurement;


                    // $taxed = ProductHelper::getTaxableAmount($item->id);

                    /*$result[$key]->discounted_price = $item->discounted_price;
                    $result[$key]->price = $item->price;
                    $result[$key]->taxable_amount = $taxed->taxable_amount;*/

                    /*$result[$key]->discounted_price = ($item->discounted_price != 0 && $item->discounted_price != "") ? $taxed->taxable_amount : $item->discounted_price;
                    $result[$key]->price = ($item->discounted_price == 0 || $item->discounted_price == "") ? $taxed->taxable_amount : $item->price;
                    $result[$key]->taxable_amount = $taxed->taxable_amount;*/

                    // Apply price hike for customer-facing views
                    $originalDiscountedPrice = floatval($item->discounted_price ?? 0);
                    $mainPrice = floatval($item->price ?? 0);
                    // Get category_id from product
                    $productForCategory = \App\Models\Product::select('category_id')->where('id', $item->product_id ?? null)->first();
                    $categoryId = $productForCategory->category_id ?? null;
                    
                    if ($originalDiscountedPrice > 0) {
                        $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $categoryId);
                        $result[$key]->discounted_price = CommonHelper::doubleNumber($hikedPrice);
                    } else {
                        $result[$key]->discounted_price = CommonHelper::doubleNumber($originalDiscountedPrice);
                    }
                    $result[$key]->price = CommonHelper::doubleNumber($mainPrice);
                    $result[$key]->taxable_amount = CommonHelper::doubleNumber($result[$key]->discounted_price ?? 0);

                    $result[$key]->stock = $item->stock;
                    
                    // Check if variant has its own images, if not use product images
                    $variantImages = CommonHelper::getImages($rows->product_id, $rows->product_variant_id);
                    $productImages = CommonHelper::getImages($rows->product_id, 0); // 0 means main product images
                    $result[$key]->images = (!empty($variantImages) && count($variantImages) > 0) ? $variantImages : $productImages;
                    
                    $result[$key]->total_allowed_quantity = $item->total_allowed_quantity;
                    
                    // Check if variant has its own title, if not use product name
                    $result[$key]->name = (!empty($item->title) && trim($item->title) !== '') ? $item->title : $item->name;
                    
                    $result[$key]->unit = $item->unit->short_code ?? '';
                    $result[$key]->stock_unit_name = $item->stock_unit_name;
                    $result[$key]->status = $item->status;
                }
            }

            if (!empty($res) || !empty($result)) {

                $total = CommonHelper::getCartCount($user_id);
                $sub_total = $total->total_amount;

                $saved_amount =  $total->save_price -  $total->total_amount;
                $saved_amount = ($saved_amount <= 0) ? 0 : $saved_amount;

                // Always calculate delivery charges regardless of checkout status
                $deliveryChargeData = \App\Helpers\DeliveryChargeHelper::calculateDeliveryCharges(
                    $request->latitude, 
                    $request->longitude, 
                    $seller_ids, 
                    $sub_total,
                    [
                        'time' => now()->format('H:i'),
                        'weather' => null, // Can be integrated with weather API
                        'express_delivery' => $request->express_delivery ?? false
                    ]
                );

                if($deliveryChargeData['status'] == 0){
                    return CommonHelper::responseError(__('sorry_we_are_not_delivering_on_selected_address'));
                }else{
                    $delivery_charge = $deliveryChargeData['data']['total_charge'];
                    
                    // Check if all products are grocery and total >= 499, then make delivery free
                    // Get all cart items with product details to check categories
                    $cartItemsWithProducts = Cart::select('carts.*', 'products.category_id', 'product_variants.price', 'product_variants.discounted_price')
                        ->join('products', 'carts.product_id', '=', 'products.id')
                        ->join('product_variants', 'carts.product_variant_id', '=', 'product_variants.id')
                        ->where('carts.save_for_later', 0)
                        ->where('carts.user_id', $user_id)
                        ->get();
                    
                    // Use central helper function to check grocery products and calculate total
                    if (CommonHelper::isGroceryFreeDelivery($cartItemsWithProducts)) {
                        $delivery_charge = 0;
                        // Update delivery charge data
                        $deliveryChargeData['data']['total_charge'] = 0;
                        if (isset($deliveryChargeData['data']['base_charge'])) {
                            $deliveryChargeData['data']['base_charge'] = 0;
                        }
                        if (isset($deliveryChargeData['data']['charges']) && is_array($deliveryChargeData['data']['charges'])) {
                            foreach ($deliveryChargeData['data']['charges'] as &$charge) {
                                if (isset($charge['amount'])) {
                                    $charge['amount'] = 0;
                                }
                            }
                        }
                    }
                    
                    // If user applied free-delivery promo once: free delivery for next 15 days on all orders
                    // if ($user_id && \Illuminate\Support\Facades\Schema::hasColumn('users', 'free_delivery_until')) {
                    //     $user = User::find($user_id);
                    //     if ($user && $user->free_delivery_until && \Carbon\Carbon::parse($user->free_delivery_until)->isFuture()) {
                    //         $delivery_charge = 0;
                    //         $deliveryChargeData['data']['total_charge'] = 0;
                    //         $deliveryChargeData['data']['is_free_delivery'] = true;
                    //         $deliveryChargeData['data']['base_charge'] = 0;
                    //         $deliveryChargeData['data']['distance_charge'] = 0;
                    //         $deliveryChargeData['data']['peak_hour_charge'] = 0;
                    //         $deliveryChargeData['data']['weather_surge'] = 0;
                    //         $deliveryChargeData['data']['express_charge'] = 0;
                    //         if (isset($deliveryChargeData['data']['breakdown']) && is_array($deliveryChargeData['data']['breakdown'])) {
                    //             $deliveryChargeData['data']['breakdown']['base_fare'] = 0;
                    //             $deliveryChargeData['data']['breakdown']['peak_hour'] = 0;
                    //             $deliveryChargeData['data']['breakdown']['weather_surge'] = 0;
                    //             $deliveryChargeData['data']['breakdown']['express'] = 0;
                    //             $deliveryChargeData['data']['breakdown']['total'] = 0;
                    //         }
                    //         if (isset($deliveryChargeData['data']['charges']) && is_array($deliveryChargeData['data']['charges'])) {
                    //             foreach ($deliveryChargeData['data']['charges'] as &$charge) {
                    //                 if (isset($charge['amount'])) $charge['amount'] = 0;
                    //             }
                    //         }
                    //         if (isset($deliveryChargeData['data']['sellers_info']) && is_array($deliveryChargeData['data']['sellers_info'])) {
                    //             foreach ($deliveryChargeData['data']['sellers_info'] as &$sinfo) {
                    //                 if (isset($sinfo['delivery_charge'])) $sinfo['delivery_charge'] = 0;
                    //             }
                    //         }
                    //         $response['free_delivery_enabled'] = 1;
                    //         $response['free_delivery_15_days'] = true;
                    //     }
                    // }
                    
                    // Apply promo code and free delivery: from request (promocode_id/promo_code) or from cache (last applied via validate API)
                    $promo_discount_for_cart = 0;
                    $promocode_id_param = $request->promocode_id ?? $request->promo_code_id ?? null;
                    $promo_code_string = $request->promo_code ?? null;
                    
                    if ($promocode_id_param && $promocode_id_param != "") {
                        $promocode_details = CommonHelper::getValidatedPromoCode($promocode_id_param, $sub_total, $user_id);
                    } elseif ($promo_code_string && trim($promo_code_string) != "") {
                        $codeModel = PromoCode::where('promo_code', trim($promo_code_string))->first();
                        $promocode_id_to_validate = $codeModel ? $codeModel->id : null;
                        $promocode_details = $promocode_id_to_validate ? CommonHelper::getValidatedPromoCode($promocode_id_to_validate, $sub_total, $user_id) : null;
                    } elseif ($user_id && $user_id !== '') {
                        // No promo in request: use last applied promo from validate API (stored in cache for 30 min)
                        $cachedPromo = Cache::get('user_applied_promo_' . $user_id);
                        if (!empty($cachedPromo) && isset($cachedPromo['promo_code_id'])) {
                            $promocode_details = CommonHelper::getValidatedPromoCode($cachedPromo['promo_code_id'], $sub_total, $user_id);
                        } else {
                            $promocode_details = null;
                        }
                    } else {
                        $promocode_details = null;
                    }
                    
                    if (!empty($promocode_details) && is_array($promocode_details)) {
                        $response['promocode_details'] = $promocode_details;
                        if (isset($promocode_details['is_applicable']) && $promocode_details['is_applicable'] == 1) {
                            $promo_discount_for_cart = floatval($promocode_details['discount'] ?? 0);
                            $allow_free = $promocode_details['allow_free_delivery'] ?? 0;
                            if ($allow_free == 1 || $allow_free === '1') {
                                $delivery_charge = 0;
                                $deliveryChargeData['data']['total_charge'] = 0;
                                $deliveryChargeData['data']['is_free_delivery'] = true;
                                $deliveryChargeData['data']['base_charge'] = 0;
                                $deliveryChargeData['data']['distance_charge'] = 0;
                                $deliveryChargeData['data']['peak_hour_charge'] = 0;
                                $deliveryChargeData['data']['weather_surge'] = 0;
                                $deliveryChargeData['data']['express_charge'] = 0;
                                if (isset($deliveryChargeData['data']['breakdown']) && is_array($deliveryChargeData['data']['breakdown'])) {
                                    $deliveryChargeData['data']['breakdown']['base_fare'] = 0;
                                    $deliveryChargeData['data']['breakdown']['peak_hour'] = 0;
                                    $deliveryChargeData['data']['breakdown']['weather_surge'] = 0;
                                    $deliveryChargeData['data']['breakdown']['express'] = 0;
                                    $deliveryChargeData['data']['breakdown']['total'] = 0;
                                }
                                if (isset($deliveryChargeData['data']['charges']) && is_array($deliveryChargeData['data']['charges'])) {
                                    foreach ($deliveryChargeData['data']['charges'] as &$charge) {
                                        if (isset($charge['amount'])) $charge['amount'] = 0;
                                    }
                                }
                                if (isset($deliveryChargeData['data']['sellers_info']) && is_array($deliveryChargeData['data']['sellers_info'])) {
                                    foreach ($deliveryChargeData['data']['sellers_info'] as &$sinfo) {
                                        if (isset($sinfo['delivery_charge'])) $sinfo['delivery_charge'] = 0;
                                    }
                                }
                                $response['free_delivery_enabled'] = 1;
                            }
                        }
                    }
                    
                    // Use centralized calculation method (with promo discount and updated delivery_charge)
                    $calculatedTotals = CommonHelper::calculateFinalTotal($sub_total, $delivery_charge, $promo_discount_for_cart);
                    
                    $response['handling_fee'] = $calculatedTotals['handling_fee'];
                    $response['handling_fee_gst'] = $calculatedTotals['handling_fee_gst'];
                    $response['total_handling_fee'] = $calculatedTotals['total_handling_fee'];
                    $response['small_cart_charge'] = $calculatedTotals['small_cart_charge'];
                    $response['delivery_charge'] = $deliveryChargeData['data'];
                    $response['total_amount'] = $calculatedTotals['final_total'];
                }

                if( isset($request->is_checkout) && $request->is_checkout == 1){

                    $cod_payment_method = Setting::get_value('cod_payment_method');
                    if($cod_payment_method == 1){
                        $cod_mode = Setting::get_value('cod_mode');
                        if($cod_mode == Setting::$codModeGlobal){
                            $response['cod_allowed'] = 1;
                        }else{
                            $codArray = array_values(array_unique(array_column($res->toArray(),'cod_allowed')));
                            $cod_allowed = implode(',',$codArray);
                            if($cod_allowed == 1){
                                $response['cod_allowed'] = intval($cod_allowed);
                            }else{
                                $response['cod_allowed'] = 0;
                            }
                        }
                    }else{
                        $response['cod_allowed'] = 0;
                    }

                    $response['product_variant_id'] = $total->product_variant_id;
                    $response['quantity'] = $total->quantity;
                    // Promo code and free delivery already applied in main block when promocode_id/promo_code is sent
                }
                $user_balance = CommonHelper::getUserWalletBalance($user_id);
            
                $response['user_balance'] = $user_balance;
                $response['sub_total'] = $sub_total;
                $response['saved_amount'] = $saved_amount;
                // Note: handling_fee, handling_fee_gst, total_handling_fee, and small_cart_charge are already set above
                $response['cart'] = $res;
                if($request->is_checkout != 1){
                    $response['save_for_later'] = $result;
                }

                return CommonHelper::responseWithData($response, $total->cart_items_count);
            } else {
                return CommonHelper::responseError(__('no_items_found_in_users_cart'));
            }
        }else{
            return CommonHelper::responseError(__('no_items_found_in_users_cart'));
        }
    }

    public function addToCart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
            'product_variant_id' => 'required',
            'qty' => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $product_id = $request->product_id;
        $variant_id = $request->product_variant_id;
        $qty = $request->get('qty', '');
        $user = auth()->user();
        $one_seller_cart_exist =  (int)Setting::where('variable','one_seller_cart')->exists();
        //$one_seller_cart =  (int)Setting::where('variable','one_seller_cart')->first();
        $one_seller_cart = ($one_seller_cart_exist = Setting::where('variable', 'one_seller_cart')->exists()) ? (int) Setting::where('variable', 'one_seller_cart')->value('value') : 0;

        

        if ($one_seller_cart == 1) {
            $cart = Cart::select('carts.*', 'products.seller_id')
                ->join('products', 'carts.product_id', '=', 'products.id')
                ->leftJoin('sellers', 'products.seller_id', '=', 'sellers.id')
                ->where('carts.save_for_later', '=', 0)
                ->where('user_id', '=', $user->id)
                ->get();
        
            $product = Product::find($product_id);
        
            if (!$product) {
                // Handle the case where the product with the specified product_id is not found
                return CommonHelper::responseError(__('product_not_found'));
            }
        
            $seller_id = $product->seller_id;
        
            if (!$cart->isEmpty()) {
                $firstSeller = $cart->first()->seller_id;
        
                // Check if all sellers are the same
                $allSameSeller = $cart->every(function ($item) use ($firstSeller) {
                    return $item->seller_id === $firstSeller;
                });
        
                if ($allSameSeller) {
                    $commonSellerId = $firstSeller;
        
                    // Now $commonSellerId contains the common seller ID for all items in the cart
                    $commonSeller = Seller::find($commonSellerId);
        
                    // You can access properties of the common seller, e.g., $commonSeller->name
        
                    // Check if $seller_id matches the common seller ID
                    if ($seller_id === $commonSellerId) {
                        // $seller_id matches the common seller ID
                        // Proceed with your logic here
                    } else {
                        // $seller_id does not match the common seller ID
                        $data['one_seller_error_code']=1;
                        return CommonHelper::responseErrorWithData(__('seller_id_does_not_match'),$data);
                    }
                } else {
                    $data['one_seller_error_code']=1;
                    return CommonHelper::responseErrorWithData(__('all_cart_products_have_not_same_seller'),$data);
                }
            } 
        }
        

        if (ProductHelper::isItemAvailable($product_id, $variant_id)) {
            

            $variant = ProductVariant::select('*', DB::raw("(SELECT is_unlimited_stock FROM products as p WHERE p.id = pv.product_id) as is_unlimited_stock"))
                ->from('product_variants as pv')->where('id',$variant_id)->first();

            if ($variant) {

                if (($variant->is_unlimited_stock == 1 || $variant->stock > 0) && $variant->status == 1) {

                    if (ProductHelper::isItemAvailableInUserCart($user->id, $variant_id)) {
                        $cart = Cart::where('user_id', $user->id)
                            ->where('product_variant_id', $variant_id)->first();

                        /* if item found in user's cart update it */
                            /*if ($cart) {
                                $cart->qty = $qty;
                                $cart->save();
                                return CommonHelper::responseSuccess('Item updated successfully.');
                            }*/


                        // check for total allowed quantity
                        $total_quantity = Cart::where('user_id', $user->id)
                            ->where('product_id', $product_id)
                            ->where('save_for_later', 0)
                            ->sum('qty');

                        if ($total_quantity) {
                            $total_allowed_quantity = Product::where('id', $product_id)->pluck('total_allowed_quantity')->first();

                            $temp = Cart::where('user_id', $user->id)->where('product_variant_id', $variant_id)->pluck('qty')->first();

                            $total_quantity = $total_quantity - $temp;
                            $total_quantity = $total_quantity + $qty;

                            if ($total_quantity > $total_allowed_quantity) {
                                return CommonHelper::responseError(__('total_allowed_quantity_for_this_product_is'). $total_allowed_quantity);
                            }
                        }

                        if ($cart) {

                            $cart->qty = $qty;
                            $cart->save_for_later = 0;
                            $cart->save();

                            $total = CommonHelper::getCartCount($user->id);
                            $sub_total = $total->total_amount;
                            $saved_amount =  $total->save_price -  $total->total_amount;
                            $saved_amount = ($saved_amount <= 0) ? 0 : $saved_amount;
                            return Response::json(array('status' => 1, 'message' => __('item_updated_in_users_cart_successfully'), 'cart_items_count' => $total->cart_items_count, 'cart_total_qty' => $total->cart_total_qty, 'sub_total' => $sub_total, 'saved_amount' => $saved_amount));

                            //return CommonHelper::responseSuccess(__('item_updated_in_users_cart_successfully'));

                        } else {

                            return CommonHelper::responseError(__('item_not_found'));
                        }

                    } else {

                        if ($user->status == 1) {

                            $total_allowed_quantity = Product::where('id', $product_id)->first()->pluck('total_allowed_quantity');
                            if ($total_allowed_quantity && $qty > $total_allowed_quantity) {
                                return CommonHelper::responseError(__('total_allowed_quantity_for_this_product_is') . $total_allowed_quantity . '!');
                            }

                            /* if item not found in user's cart add it */
                            $data = array(
                                'user_id' => $user->id,
                                'product_id' => $product_id,
                                'product_variant_id' => $variant_id,
                                'qty' => $qty,
                                'created_at' => date('Y-m-d H:i:s')
                            );
                            $insert = Cart::insert($data);
                            if ($insert) {
                                $total = CommonHelper::getCartCount($user->id);
                                $sub_total = $total->total_amount;
                                $saved_amount =  $total->save_price -  $total->total_amount;
                                $saved_amount = ($saved_amount <= 0) ? 0 : $saved_amount;
                                return Response::json(array('status' => 1, 'message' => __('item_added_to_users_cart_successfully'), 'cart_items_count' => $total->cart_items_count, 'cart_total_qty' => $total->cart_total_qty, 'sub_total' => $sub_total, 'saved_amount' => $saved_amount));
                                //return CommonHelper::responseSuccess(__('item_added_to_users_cart_successfully'));
                            } else {
                                return CommonHelper::responseError(__('something_went_wrong'));
                            }
                        } else {
                            return CommonHelper::responseError(__('not_allowed_to_add_to_cart_as_your_account_is_de_activated'));
                        }
                    }

                } else {
                    return CommonHelper::responseError(__('opps_stock_is_not_available'));
                }
            } else {
                return CommonHelper::responseError(__('no_such_item_available'));
            }
        }else{
            return CommonHelper::responseError(__('no_such_item_available'));
        }
    }

    

    public function removeFromCart(Request $request){
        $user_id = auth()->user()->id;
        $variant_id = $request->get('product_variant_id','');
        if(ProductHelper::isItemAvailableInUserCart($user_id,$variant_id)){
            $cart = Cart::where('user_id',$user_id)->where('save_for_later',0);

            if(!empty($variant_id)){
                $cart->where('product_variant_id',$variant_id);
                $cart = $cart->delete();
                if($cart){

                    $total = CommonHelper::getCartCount($user_id);
                    $sub_total = $total->total_amount;
                    $saved_amount =  $total->save_price -  $total->total_amount;
                    $saved_amount = ($saved_amount <= 0) ? 0 : $saved_amount;

                    return Response::json(array('status' => 1, 'message' => __('item_removed_from_users_cart_successfully'), 'cart_items_count' => $total->cart_items_count, 'cart_total_qty' => $total->cart_total_qty, 'sub_total' => $sub_total, 'saved_amount' => $saved_amount));
                    //return CommonHelper::responseSuccess(__('item_removed_from_users_cart_successfully'));
                } else {
                    return CommonHelper::responseError(__('no_product_found'));
                }
            }else if(isset($request->is_remove_all) && $request->is_remove_all == 1){
                $cart = $cart->delete();
                if($cart){
                    return CommonHelper::responseSuccess(__('all_items_removed_from_users_cart_successfully'));
                } else {
                    return CommonHelper::responseError(__('no_product_found'));
                }
            }else{
                return CommonHelper::responseError(__('no_items_found_in_users_cart'));
            }
        }else{
            return CommonHelper::responseError(__('no_items_found_in_users_cart'));
        }

    }

    public function addToSaveForLater(Request $request){

        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
            'product_variant_id' => 'required',
            'qty' => 'required|numeric|min:1',
            'save_for_later' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }


        $user_id = auth()->user()->id;
        $product_id = $request->product_id;
        $variant_id = $request->product_variant_id;

        $save_for_later = $request->save_for_later;

        $qty = $request->get('qty', '');

        $save_for_later = $request->save_for_later;

        if (!empty($user_id) && !empty($product_id)) {
            if (!empty($variant_id)) {
                if(ProductHelper::isItemAvailable($product_id,$variant_id)){

                    if(ProductHelper::isItemAvailableInUserCart($user_id,$variant_id)){
                        $cart = Cart::where('user_id',$user_id)->where('product_variant_id',$variant_id);
                        if (empty($qty) || $qty == 0) {
                            $cart = $cart->delete();
                            if($cart){
                                return CommonHelper::responseSuccess(__('item_removed_users_cart_due_to_0_quantity'));
                            } else {
                                return CommonHelper::responseError(__('something_went_wrong'));
                            }
                        }
                        /* if item found in user's cart update it */
                        $data = array(
                            'qty' => $qty,
                            'save_for_later' => $save_for_later
                        );
                        $cart = $cart->first();

                        $cart->save_for_later = $save_for_later;
                        $cart->qty = $qty;
                        $cart->save();
                    }else{
                        /* if item not found in user's cart add it */
                        $data = array(
                            'user_id' => $user_id,
                            'product_id' => $product_id,
                            'product_variant_id' => $variant_id,
                            'qty' => $qty,
                            'save_for_later' => $save_for_later
                        );
                        $cart = new Cart();
                        $cart->user_id = $user_id;
                        $cart->product_id = $product_id;
                        $cart->product_variant_id = $variant_id;
                        $cart->qty = $qty;
                        $cart->save_for_later = $save_for_later;
                        $cart->save();
                    }

                    if($cart) {
                        $x = 0;
                        $total_amount = 0;
                        $result = Cart::with('images')->select('carts.*','products.image')
                            ->Join('products', 'carts.product_id', '=', 'products.id')
                            ->where('save_for_later', $save_for_later)->where('user_id', $user_id)->where('product_variant_id', $variant_id)->get();
                        $result = $result->makeHidden(['image','created_at','updated_at','deleted_at']);


                        $res1 = Cart::select('qty', 'product_variant_id')->where('save_for_later', $save_for_later)->where('user_id', $user_id)->get();
                        foreach ($res1 as $row1) {
                            $result1 = ProductVariant::select('price', 'discounted_price')->where('id', $row1->product_variant_id)->get();
                            $price = 0;
                            foreach ($result1 as $result2) {
                                $price = $result2->discounted_price == 0 ? $result2->price * $row1->qty : $result2->discounted_price * $row1->qty;
                            }
                            $total_amount += $price;
                        }

                        foreach ($result as $key => $rows) {
                            $item = ProductVariant::with('images')
                                ->select('product_variants.*', 'products.seller_id as seller_id', 'products.name', 'products.type as d_type', 'products.cod_allowed', 'products.slug', 'products.image',
                                    'products.total_allowed_quantity',
                                    DB::raw('(CASE WHEN taxes.percentage != "0" THEN taxes.percentage ELSE "0" END) AS tax_percentage'),
                                    DB::raw('(CASE WHEN taxes.title != "" THEN taxes.title ELSE "" END) AS tax_title'), 'product_variants.measurement',
                                    DB::raw('(select short_code from units where units.id = product_variants.stock_unit_id) AS stock_unit_name')
                                )
                                ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
                                ->leftJoin('taxes', 'products.tax_id', '=', 'taxes.id')
                                ->where('product_variants.id', '=', $rows->product_variant_id)
                                ->groupBy('product_variants.id')
                                ->orderBy('created_at', 'DESC')
                                ->first();
                            $item = $item->makeHidden(['image','created_at','updated_at','deleted_at']);
                            //$result[$x]->item = $item;
                            $result[$key]->type = $item->type;
                            $result[$key]->measurement = $item->measurement;


                            // $taxed = ProductHelper::getTaxableAmount($item->id);

                                                $result[$key]->discounted_price = CommonHelper::doubleNumber($item->discounted_price ?? 0);
                    $result[$key]->price = CommonHelper::doubleNumber($item->price ?? 0);
                    $result[$key]->taxable_amount = CommonHelper::doubleNumber($item->discounted_price ?? 0);
                    
                    // Add tax percentage to save for later item
                    $result[$key]->tax_percentage = CommonHelper::doubleNumber($item->tax_percentage ?? 0);
                    $result[$key]->tax_title = $item->tax_title ?? '';

                    $result[$key]->stock = $item->stock;
                            $result[$key]->images = CommonHelper::getImages($rows->id,$rows->product_variant_id);
                            $result[$key]->total_allowed_quantity = $item->total_allowed_quantity;
                            $result[$key]->unit = $item->unit->short_code??'';

                            $x++;
                        }

                        $total = CommonHelper::getCartCount($user_id);
                        $sub_total = $total->total_amount;
                        $saved_amount =  $total->save_price -  $total->total_amount;
                        $saved_amount = ($saved_amount <= 0) ? 0 : $saved_amount;

                        if($save_for_later == 1){
                            return Response::json(array('status' => 1, 'message' => __('item_added_to_save_for_later_successfully'), 'cart_items_count' => $total->cart_items_count, 'cart_total_qty' => $total->cart_total_qty, 'sub_total' => $sub_total, 'saved_amount' => $saved_amount, 'data' => $result));
                            //return CommonHelper::responseSuccessWithData(__('item_added_to_save_for_later_successfully'), $result);
                        }else{
                            return Response::json(array('status' => 1, 'message' => __('item_remove_from_save_for_later_successfully'), 'cart_items_count' => $total->cart_items_count, 'cart_total_qty' => $total->cart_total_qty, 'sub_total' => $sub_total, 'saved_amount' => $saved_amount, 'data' => $result));
                            //return CommonHelper::responseSuccessWithData(__('item_remove_from_save_for_later_successfully'), $result);
                        }

                    } else {
                        return CommonHelper::responseError(__('something_went_wrong'));
                    }
                }else{
                    return CommonHelper::responseError(__('no_such_item_available'));
                }
            } else {
                return CommonHelper::responseError(__('please_choose_at_least_one_item'));
            }
        } else {
            return CommonHelper::responseError(__('please_pass_all_the_fields'));
        }
    }
    public function getGuestCart(Request $request){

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
        
        $variant_id = explode(",", $request->variant_ids);
        $quantity = explode(",", $request->quantities);
        if (count($variant_id) === count($quantity)) {
        $res = ProductVariant::select(
            'product_variants.*', 
            'products.slug', 
            'products.name', 
            'products.cod_allowed', 
            'products.image', 
            'products.is_unlimited_stock', 
            'products.seller_id',
            'products.category_id',
            'products.total_allowed_quantity',
            'sellers.longitude',  
            'sellers.latitude', 
            'cities.max_deliverable_distance', 
            'cities.boundary_points',
            DB::raw('(CASE WHEN taxes.percentage != "0" THEN taxes.percentage ELSE "0" END) AS tax_percentage'),
            DB::raw('(CASE WHEN taxes.title != "" THEN taxes.title ELSE "" END) AS tax_title')
        )
        ->join('products', 'product_variants.product_id', '=', 'products.id')
        ->leftJoin('sellers', 'products.seller_id', '=', 'sellers.id')
        ->leftJoin('cities', 'sellers.city_id', '=', 'cities.id')
        ->leftJoin('taxes', 'products.tax_id', '=', 'taxes.id')
        ->whereIn('product_variants.id', $variant_id)
       // ->orderBy('product_variants.created_at', 'DESC')
        ->get();
       
        $res = $res->makeHidden(['created_at', 'updated_at', 'boundary_points']);
        
        foreach ($res as $key => $row) {
            if (isset($row->max_deliverable_distance) && $row->max_deliverable_distance != 0 && $row->max_deliverable_distance != "") {
                if (CommonHelper::isDeliverable($row->max_deliverable_distance, $row->longitude, $row->latitude, $request->longitude, $request->latitude)) {
                    $row['is_deliverable'] = 1;
                } else {
                    $row['is_deliverable'] = 0;
                }
            } else {
                $row['is_deliverable'] = 0;
            }
            $row['image_url'] = asset('storage/'.$row['image']);
            // $taxed = ProductHelper::getTaxableAmount($row->id);
            
            // Apply price hike for customer-facing views
            $originalDiscountedPrice = floatval($row->discounted_price ?? 0);
            $mainPrice = floatval($row->price ?? 0);
            $categoryId = $row->category_id ?? null;
            
            if ($originalDiscountedPrice > 0) {
                $hikedPrice = CommonHelper::applyPriceHike($originalDiscountedPrice, $mainPrice, $categoryId);
                $row->discounted_price = CommonHelper::doubleNumber($hikedPrice);
            } else {
                $row->discounted_price = CommonHelper::doubleNumber($originalDiscountedPrice);
            }
            
            $row->price = CommonHelper::doubleNumber($mainPrice);
            $row->taxable_amount = CommonHelper::doubleNumber($row->discounted_price ?? 0);
        
            // Check if variant has its own images, if not use product images
            $variantImages = CommonHelper::getImages($row->product_id, $row->id);
            $productImages = CommonHelper::getImages($row->product_id, 0); // 0 means main product images
            $row->images = (!empty($variantImages) && count($variantImages) > 0) ? $variantImages : $productImages;
           
            // Check if variant has its own title, if not use product name
            $row->name = (!empty($row->title) && trim($row->title) !== '') ? $row->title : $row->name;
            
            $row['unit_code'] = $row->unit->short_code ?? '';
            
            // Map the quantity to the variant
            $variantIndex = array_search($row->id, $variant_id);
            $row->qty = $quantity[$variantIndex] ?? 0;  // Default to 0 if quantity not found
            $row->product_variant_id = $row->id;  // Default to 0 if quantity not found

        }


            if (!empty($res)) {

                $total = CommonHelper::getGuestCartCount($variant_id, $quantity);
                $sub_total = $total['total_amount'];

                $saved_amount =  $total['save_price'] -  $total['total_amount'];
                $saved_amount = ($saved_amount <= 0) ? 0 : $saved_amount;

                 // Tax removed from price calculation everywhere
                 $gst_total = 0;
                 $handlingFeeData = HandlingFeeHelper::calculateHandlingFee($sub_total);
                 $handling_fee = $handlingFeeData['baseFee'];

                 $response['handling_fee'] = $handling_fee;
                 $response['handling_fee_gst'] = 0;
                 $response['handling_fee_total'] = $handling_fee;
                 $response['gst_total'] = 0;
                 $response['gst_breakdown'] = [];
                 
                 foreach ($res as $item) {
                     $item_total = ($item->discounted_price != 0) ? $item->discounted_price * $item->qty : $item->price * $item->qty;
                     $response['gst_breakdown'][] = [
                         'product_variant_id' => $item->product_variant_id,
                         'product_name' => $item->name,
                         'tax_percentage' => 0,
                         'item_total' => $item_total,
                         'gst_amount' => 0
                     ];
                 }
               
                $response['sub_total'] = $sub_total;
                $response['saved_amount'] = $saved_amount;

                if($request->is_checkout != 1){
                    $response['cart'] = $res;
                    //$response['save_for_later'] = $result;
                }

                return CommonHelper::responseWithData($response, $total['cart_items_count']);
            } else {
                return CommonHelper::responseError(__('no_items_found_in_users_cart'));
            }
        }else{
            return CommonHelper::responseError(__('variant_and_quantity_does_not_match'));
        }
        
    }
    public function BulkAddToCartItems(Request $request)
    {
    // $validator = Validator::make($request->all(), [
    //     'variant_ids' => 'required|array',
    //     'variant_ids.*' => 'required|numeric|exists:product_variants,id',
    //     'quantities' => 'required|array',
    //     'quantities.*' => 'required|numeric|min:1',
    // ]);

    // if ($validator->fails()) {
    //     return CommonHelper::responseError($validator->errors()->first());
    // }

    $variant_ids = explode(",", $request->variant_ids);
    $quantities = explode(",", $request->quantities);
    $user = auth()->user();
    $one_seller_cart = Setting::where('variable', 'one_seller_cart')->exists() ? (int) Setting::where('variable', 'one_seller_cart')->value('value') : 0;

    if (count($variant_ids) !== count($quantities)) {
        return CommonHelper::responseError(__('mismatched_variants_and_quantities'));
    }

    $cartItems = Cart::select('carts.*', 'products.seller_id')
        ->join('products', 'carts.product_id', '=', 'products.id')
        ->leftJoin('sellers', 'products.seller_id', '=', 'sellers.id')
        ->where('carts.save_for_later', '=', 0)
        ->where('user_id', '=', $user->id)
        ->get();

    if ($one_seller_cart == 1 && !$cartItems->isEmpty()) {
        $firstSeller = $cartItems->first()->seller_id;
        $allSameSeller = $cartItems->every(function ($item) use ($firstSeller) {
            return $item->seller_id === $firstSeller;
        });

        if (!$allSameSeller) {
            $data['one_seller_error_code'] = 1;
            return CommonHelper::responseErrorWithData(__('all_cart_products_have_not_same_seller'), $data);
        }
    }

    foreach ($variant_ids as $index => $variant_id) {
        $qty = $quantities[$index];
        $variant = ProductVariant::select('*', DB::raw("(SELECT is_unlimited_stock FROM products as p WHERE p.id = pv.product_id) as is_unlimited_stock"))
            ->from('product_variants as pv')->where('id', $variant_id)->first();

        if (!$variant || ($variant->is_unlimited_stock != 1 && $variant->stock <= 0) || $variant->status != 1) {
            return CommonHelper::responseError(__('no_such_item_available'));
        }

        $product_id = $variant->product_id;
        $product = Product::find($product_id);

        if (!$product) {
            return CommonHelper::responseError(__('product_not_found'));
        }

        if ($one_seller_cart == 1 && !$cartItems->isEmpty()) {
            $commonSellerId = $cartItems->first()->seller_id;
            if ($product->seller_id !== $commonSellerId) {
                $data['one_seller_error_code'] = 1;
                return CommonHelper::responseErrorWithData(__('seller_id_does_not_match'), $data);
            }
        }

        if (ProductHelper::isItemAvailable($product_id, $variant_id)) {
            if (ProductHelper::isItemAvailableInUserCart($user->id, $variant_id)) {
                $cart = Cart::where('user_id', $user->id)
                    ->where('product_variant_id', $variant_id)->first();

                if ($cart) {
                    $total_quantity = Cart::where('user_id', $user->id)
                        ->where('product_id', $product_id)
                        ->where('save_for_later', 0)
                        ->sum('qty');

                    $total_allowed_quantity = Product::where('id', $product_id)->pluck('total_allowed_quantity')->first();
                    $current_quantity = Cart::where('user_id', $user->id)->where('product_variant_id', $variant_id)->pluck('qty')->first();
                    $total_quantity = $total_quantity - $current_quantity + $qty;

                    if ($total_quantity > $total_allowed_quantity) {
                        return CommonHelper::responseError(__('total_allowed_quantity_for_this_product_is') . $total_allowed_quantity);
                    }

                    $cart->qty = $qty;
                    $cart->save_for_later = 0;
                    $cart->save();
                } else {
                    return CommonHelper::responseError(__('item_not_found'));
                }
            } else {
                if ($user->status == 1) {
                    $total_allowed_quantity = Product::where('id', $product_id)->pluck('total_allowed_quantity')->first();
                    if ($total_allowed_quantity && $qty > $total_allowed_quantity) {
                        return CommonHelper::responseError(__('total_allowed_quantity_for_this_product_is') . $total_allowed_quantity . '!');
                    }

                    $data = [
                        'user_id' => $user->id,
                        'product_id' => $product_id,
                        'product_variant_id' => $variant_id,
                        'qty' => $qty
                    ];

                    Cart::insert($data);
                } else {
                    return CommonHelper::responseError(__('not_allowed_to_add_to_cart_as_your_account_is_de_activated'));
                }
            }
        } else {
            return CommonHelper::responseError(__('no_such_item_available'));
        }
    }

    $total = CommonHelper::getCartCount($user->id);
    $sub_total = $total->total_amount;
    $saved_amount = $total->save_price - $total->total_amount;
    $saved_amount = ($saved_amount <= 0) ? 0 : $saved_amount;
    return Response::json([
        'status' => 1,
        'message' => __('items_added_to_users_cart_successfully'),
        'cart_items_count' => $total->cart_items_count,
        'cart_total_qty' => $total->cart_total_qty,
        'sub_total' => $sub_total,
        'saved_amount' => $saved_amount
    ]);
}
    public function getCartCount(){
        $userId = auth()->id(); // Example for logged-in user
        $cartCount = Cart::where('user_id', $userId)->count();
        return Response::json([
            'cart_count' => $cartCount,
        ]);
    }

    public function checkVariantInCart(Request $request){
        $validator = Validator::make($request->all(), [
            'product_variant_id' => 'required|integer|exists:product_variants,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';
        
        if (!$user_id) {
            return CommonHelper::responseError(__('unauthorized'));
        }

        $product_variant_id = $request->product_variant_id;
        
        // Check if the product variant exists in user's cart
        $cartItem = Cart::where('user_id', $user_id)
            ->where('product_variant_id', $product_variant_id)
            ->where('save_for_later', 0)
            ->first();

        $isInCart = !is_null($cartItem);
        
        $response = [
            'is_in_cart' => $isInCart,
            'product_variant_id' => $product_variant_id
        ];

        if ($isInCart) {
            $response['cart_item'] = [
                'id' => $cartItem->id,
                'qty' => $cartItem->qty,
                'product_id' => $cartItem->product_id
            ];
        }

        return CommonHelper::responseWithData($response);
    }


}
