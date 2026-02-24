<?php

// namespace App\Http\Controllers\Api\Customer;
namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Helpers\ProductHelper;
use App\Http\Controllers\Controller;
use App\Http\Repository\CategoryRepository;
use App\Http\Repository\ProductRepository;
use App\Models\Admin;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Country;
use App\Models\City;
use App\Models\DeliveryBoy;
use App\Models\Faq;
use App\Models\Favorite;
use App\Models\Newsletter;
use App\Models\Notification;
use App\Models\Offer;
use App\Models\OrderStatusList;
use App\Models\ProductImages;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\Seller;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Slider;
use Illuminate\Support\Facades\Cache;
use App\Models\SocialMedia;
use App\Models\Tax;
use App\Models\Transaction;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use mysql_xdevapi\Exception;
use function App\Models\Setting;
use Response;


class BasicApiController extends Controller
{
    public $productRepository;
    public $categoryRepository;

    public function __construct(ProductRepository $productRepository, CategoryRepository  $categoryRepository)
    {
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
    }

    //Calculate Distance Testing for development
    public function findGoogleMapDistanceTest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitudeFrom' => 'required',
            'longitudeFrom' => 'required',
            'latitudeTo' => 'required',
            'longitudeTo' => 'required',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $latitudeFrom = $request->latitudeFrom;
        $longitudeFrom = $request->longitudeFrom;
        $latitudeTo = $request->latitudeTo;
        $longitudeTo = $request->longitudeTo;
        $data = CommonHelper::findGoogleMapDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo);
        echo json_encode($data);
    }

    public function getCategories(Request $request)
    {
        $limit = ($request->limit);
        $offset = ($request->offset);

        $category_id = $request->get('category_id',0);
        $category_slug = $request->get('slug');
        $latitude = $request->get('latitude');
        $longitude = $request->get('longitude');

        if(isset($category_slug) && !empty($category_slug)){
            $category = Category::where('status',1)->where('slug',$category_slug)->first();
                   
            $categories = Category::where('status',1)->where('parent_id',$category->id);

        }else{
            $categories = Category::where('status',1)->where('parent_id',$category_id);
        }

        // Apply radius-based filtering for grocery categories if latitude/longitude provided
        // if ($latitude && $longitude) {
        //     $groceryRadius = env('GROCERY_RADIUS', 3); // Default 3km if not set
            
        //     // Get grocery category IDs (190 and all its subcategories)
        //     $groceryCategoryIds = $this->getCategoryAndSubcategoryIds(190);
            
        //     // Filter categories that have products within radius for grocery categories
        //     $categories = $categories->whereHas('products', function($query) use ($groceryCategoryIds, $groceryRadius, $latitude, $longitude) {
        //         $query->where('status', 1)
        //               ->where('is_approved', 1)
        //               ->whereHas('seller', function($sellerQuery) use ($groceryCategoryIds, $groceryRadius, $latitude, $longitude) {
        //                   $sellerQuery->where('status', 1)
        //                              ->where(function($radiusQuery) use ($groceryCategoryIds, $groceryRadius, $latitude, $longitude) {
        //                                  $radiusQuery->whereNotIn('products.category_id', $groceryCategoryIds) // Non-grocery products (no radius limit)
        //                                             ->orWhere(function($groceryQuery) use ($groceryCategoryIds, $groceryRadius, $latitude, $longitude) {
        //                                                 $groceryQuery->whereIn('products.category_id', $groceryCategoryIds) // Grocery products
        //                                                              ->whereRaw("ROUND(6371 * acos(cos(radians(" . $latitude . "))
        //                                                                  * cos(radians(sellers.latitude)) * cos(radians(sellers.longitude) - radians(" . $longitude . "))
        //                                                                  + sin(radians(" . $latitude . ")) * sin(radians(sellers.latitude))), 2) <= " . $groceryRadius);
        //                                             });
        //                              });
        //               });
        //     });
        // }

        $total = $categories->count();
        if(isset($limit) &&  $limit>0 ){
        $categories= $categories->orderBy('row_order', 'ASC')->offset($offset)->limit($limit)->get(['id','name','subtitle','slug','image','banner']);
        }else{
            $categories= $categories->orderBy('row_order', 'ASC')->get(['id','name','subtitle','slug','image','banner']);
        }
        $categories = $categories->makeHidden(['image']);

        // // Filter categories that have either child categories or products
        // $categories = $categories->filter(function($category){
        //     // Check if category has child categories
        //     $has_children = Category::where('status', 1)->where('parent_id', $category->id)->count() > 0;
            
        //     // Check if category has products
        //     $has_products = Product::where('category_id', $category->id)->where('status', 1)->count() > 0;
            
        //     // Return true only if category has either children or products
        //     return $has_children || $has_products;
        // });
        if(count($categories)>0){
            return CommonHelper::responseWithData($categories,$total);
        }else{
            return CommonHelper::responseError(__('no_category_found'));
        }
    }

    public function getCategoryBySlug(Request $request){
        $category = Category::where('status',1)->where('slug',$request->slug)->first();
        if($category){
            return CommonHelper::responseWithData($category);
        }else{
            return CommonHelper::responseError(__('no_category_found'));
        }
    }

    public function getUserTransactions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user_id = auth()->user()->id;
        $type = $request->type;

        $limit = $request->get('limit', 10);
        $offset = $request->get('offset', 0);
        $total = Transaction::where('user_id', $user_id)->get();

        if ($type == "transactions") {
            $transactions = Transaction::where('user_id', $user_id)
                ->where('type', '!=', 'delivery_boy_cash_collection')
                ->orderBy('created_at', 'DESC');
            $total = $transactions->count();
            $transactions = $transactions->offset($offset)->limit($limit)->get();
            $transactions = $transactions->makeHidden(['user_id','order_id','payu_txn_id','updated_at','transaction_date']);
            /*$res = array();
            $res['last_updated'] = isset($transactions[0]['last_updated']) ? $transactions[0]['last_updated'] : '';
            $res['order_item_id'] = isset($transactions[0]['order_item_id']) ? $transactions[0]['order_item_id'] : '';
            $res['payu_txn_id'] = isset($transactions[0]['payu_txn_id']) ? $transactions[0]['payu_txn_id'] : '';*/
            return CommonHelper::responseWithData($transactions, $total);
        } elseif ($type == "wallet"){ 
        $wallet_transactions = WalletTransaction::where('user_id', $user_id)
                //->where('type', '!=', 'delivery_boy_cash_collection')
                ->orderBy('created_at', 'DESC');
                $total = $wallet_transactions->count();
                $wallet_transactions = $wallet_transactions->offset($offset)->limit($limit)->get();  
            for ($i = 0; $i < count($wallet_transactions); $i++) {
                $wallet_transactions[$i]['last_updated'] = (isset($wallet_transactions[$i]['last_updated']) == null) ? "" : $wallet_transactions[$i]['last_updated'];
                $wallet_transactions[$i]['status'] = $wallet_transactions[$i]['type'];
                $wallet_transactions[$i]['message'] = $wallet_transactions[$i]['message'] == 'Used against Order Placement' ? 'Order Successfully Placed' : $wallet_transactions[$i]['message'];
            }
            return CommonHelper::responseWithData($wallet_transactions, $total);
        }
    }



    public function getUserTransactions111(Request $request)
    {
        $user_id = auth()->user()->id;
        $limit = ($request->limit)??10;
        $offset = ($request->offset)??0;
        $total = Transaction::where('user_id', $user_id)->count();
        $transactions = Transaction::where('user_id', $user_id)
            ->orderBy('created_at', 'DESC')
            ->offset($offset)
            ->limit($limit)
            ->get();
        $transactions = $transactions->makeHidden(['user_id','order_id','payu_txn_id','updated_at','transaction_date']);
        return CommonHelper::responseWithData($transactions, $total);
    }


   
    public function addWalletBalance(Request $request){
        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'amount' => 'required',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $message = $request->get('message','Transaction by user');
        $amount = $request->amount;
        $type = $request->type;
        $order_id = $request->get('order_id',0);
        $order_item_id = $request->order_item_id;

        $user = auth()->user();

        $balance = $user->balance;
        $newBalance = ($type == 'credit') ? $balance + $amount : $balance - $amount;

        User::where('id',$user->id)->update(['balance' => $newBalance]);

        WalletTransaction::insert([
            'order_id' => $order_id,
            'order_item_id' => $order_item_id,
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'message' => $message,
            'status' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now()
        ]);

        $walletTransaction = WalletTransaction::where('user_id',$user->id)->orderBy('updated_at','DESC')->first();

        $data = array();
        $data['new_balance'] = $newBalance;
        $data['message'] = __('wallet_recharged_successfully');
        return CommonHelper::responseWithData($data);
    }

    // Favorites
    public function getFavorites(Request $request){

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


        $user_id = auth()->user()->id;
        $limit = ($request->limit)??10;
        $offset = ($request->offset)??0;
        //$total = Favorite::select(DB::raw('COUNT(id) AS total'))->where('user_id','=',$user_id)->first();
        $total = Favorite::select(DB::raw('COUNT(favorites.id) AS total'))->from('favorites')->Join('products', 'favorites.product_id', '=', 'products.id')->where('favorites.user_id','=',$user_id)->first();
        //$product = Favorite::with('products.images','products.variants.images')

        try {
        $products = Favorite::select('favorites.id','favorites.user_id','favorites.product_id','products.tax_id','products.row_order','products.name',
            'products.slug','products.category_id','products.indicator','products.manufacturer',
            'products.made_in','products.return_status','products.cancelable_status','products.till_status','products.image','products.seller_id',
            'taxes.percentage as tax_percentage','taxes.title as tax_title', 'products.description','products.status', 'products.created_at', 'cities.boundary_points',
            'co.name as country_made_in'
        )
            ->Join('products', 'favorites.product_id', '=', 'products.id')
            ->leftJoin("countries as co", "products.made_in", "=", "co.id")
            ->leftJoin('sellers', 'products.seller_id', '=', 'sellers.id')
            ->leftJoin('cities', 'sellers.city_id', '=', 'cities.id')
            ->leftJoin('taxes', 'products.tax_id', '=', 'taxes.id')
            ->where('favorites.user_id','=',$user_id )
            ->orderBy('favorites.created_at','DESC')
            ->skip($offset)->take($limit)->get();

        } catch (\Exception $e) {
            Log::info("Favorites Error : ".$e->getMessage());
            throw $e;
            return CommonHelper::responseError("Something Went Wrong!");
        }
        $productArray = array();
        foreach ($products as $key => $row){
            array_push($productArray,CommonHelper::getProductDetails($row->product_id,$user_id,true,$request));
            /*$row['made_in'] = $row['country_made_in'] ?? "";
            $row->tax_percentage = $row->tax_percentage??"";
            $row->tax_title = $row->tax_title??"";

            if(isset($row->boundary_points) && $row->boundary_points != "") {


                $vertices_x = $row->boundary_points ? array_column(json_decode($row->boundary_points, true), "lng") : [];    // lng x-coordinates of the vertices of the polygon
                $vertices_y = $row->boundary_points ? array_column(json_decode($row->boundary_points, true), "lat") : [];    // lat y-coordinates of the vertices of the polygon


                $points_polygon = count($vertices_x);  // number vertices - zero-based array
                if (CommonHelper::isInPolygon($points_polygon, $vertices_x, $vertices_y, $request->longitude, $request->latitude)) {
                    $row['is_deliverable'] = 1;
                } else {
                    $row['is_deliverable'] = 0;
                }
            }else{
                $row['is_deliverable'] = 0;
            }

            $sql = ProductVariant::select('*',
                DB::raw("(SELECT short_code FROM units u WHERE u.id=pv.stock_unit_id) as stock_unit_name"))
                ->from('product_variants as pv')
                ->where('pv.product_id','=',$row->product_id)
                ->orderBy('pv.status','ASC');

            $variants = $sql->get();
            $variants = $variants->makeHidden(['product_id','status','measurement_unit_id','stock_unit_id','deleted_at']);

            if (empty($variants)) {
                continue;
            }
            unset($row['type']);

            $products[$key] = $row;
            for ($k = 0; $k < count($variants); $k++) {

                if ($variants[$k]['stock'] <= 0) {
                    $variants[$k]['status'] = 0;
                } else {
                    $variants[$k]['status'] = $variants[$k]['status'];
                }
                if($user_id) {
                    $cart = Cart::where('product_variant_id', $variants[$k]['id'])
                        ->where('user_id', $user_id)->first();
                    if ($cart) {
                        $variants[$k]['cart_count'] = $cart['qty'];
                    } else {
                        $variants[$k]['cart_count'] = 0;
                    }
                }else{
                    $variants[$k]['cart_count'] = 0;
                }
                $variants[$k]['price'] = CommonHelper::doubleNumber($variants[$k]['price']);
                $variants[$k]['discounted_price'] = CommonHelper::doubleNumber($variants[$k]['discounted_price']);
                $taxed = ProductHelper::getTaxableAmount($variants[$k]['id']);
                $variants[$k]['taxable_amount'] = CommonHelper::doubleNumber($taxed->taxable_amount);
                $variants[$k]['stock_unit_name'] = $variants[$k]['stock_unit_name']??'';*/
            //}
            //$products[$key]['is_favorite'] = true;
            //$products[$key]['variants'] = $variants;
        }

        if (!empty($productArray)) {
            return CommonHelper::responseWithData($productArray, $total->total);
        }else{
            return  CommonHelper::responseError(__('no_items_found'));
        }

    }

    public function addToFavorite(Request $request){
        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $favorite = Favorite::where('user_id',auth()->user()->id)->where('product_id',$request->product_id)->first();
        if($favorite){
            return CommonHelper::responseError(__('product_already_added_as_favorite'));
        }else{
            $product = Product::where('id',$request->product_id)->first();
            if(!empty($product)){
                $favorite = new Favorite();
                $favorite->user_id = auth()->user()->id;
                $favorite->product_id = $request->product_id;
                $favorite->save();
                return CommonHelper::responseSuccess(__('item_added_in_users_favorite_list_successfully'));
            }else{
                return CommonHelper::responseError(__('no_products_found'));
            }

        }
    }
    public function removeFromFavorite(Request $request){
        $favorite = Favorite::where('user_id',auth()->user()->id);
        if(isset($request->product_id)){
            $favorite->where('product_id',$request->product_id)->first();
            if($favorite) {
                $favorite->delete();
                return CommonHelper::responseSuccess(__('item_removed_from_users_favorite_list_successfully'));
            }else{
                return CommonHelper::responseError(__('no_product_found'));
            }
        }else{
            $favorite->get();
            if(count($favorite)>0){
                $favorite->delete();
                return CommonHelper::responseSuccess(__('all_items_removed_from_users_favorite_list_successfully'));
            }else{
                return CommonHelper::responseError(__('no_product_found'));
            }
        }
    }

    // Faqs
    public function getFaqs(Request $request){
        $limit = ($request->limit)??10;
        $offset = ($request->offset)??0;
        $total = Faq::count();
        $faqs = Faq::orderBy('id','DESC')->offset($offset)->limit($limit)->get();
        if($faqs->count()>0){
            return CommonHelper::responseWithData($faqs,$total);
        }else{
            return CommonHelper::responseError(__('no_faq_found'));
        }
    }
    // Newsletter
    public function getNewsletter(){
        $newsletter = Newsletter::orderBy('id','DESC')->get();
        if(count($newsletter)>0) {
            return CommonHelper::responseWithData($newsletter);
        }else{
            return  CommonHelper::responseError(__('no_newsletter_found'));
        }
    }

    // Offer images
    public  function addOffers(Request $request){
        $validator = Validator::make($request->all(),[
            'image' => 'required|mimes:jpeg,jpg,png,gif',
            'position' => 'required',
            'section_id' => ($request->position === 'below_section')?'required':""
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $offer = new Offer();
        $image = '';
        if($request->hasFile('image')){
            $file = $request->file('image');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $image = Storage::disk('public')->putFileAs('offers', $file, $fileName);
        }
        $offer->image = $image;
        $offer->position = $request->position;
        $offer->section_position = $request->section_id;
        $offer->save();
        return CommonHelper::responseSuccess(__('offer_saved_successfully'));
    }

    public function getOffers(Request $request){
        $limit = $request->limit??10;
        $offset = $request->offset??0;
        $total = Offer::count();
        $offers = Offer::orderBy('id','DESC')->skip($offset)->take($limit)->get(['id','position','section_position','image']);
        $offers->makeHidden(['image']);
        if(count($offers)){
            return CommonHelper::responseWithData($offers,$total);
        }else{
            return CommonHelper::responseError(__('no_offer_found'));
        }

    }
    public function removeOffers($id){
        $offer = Offer::find($id);
        if($offer){
            @Storage::disk('public')->delete($offer->image);
            $offer->delete();
            return CommonHelper::responseSuccess(__('offer_deleted_successfully'));
        }else{
            return CommonHelper::responseSuccess(__('no_offer_found'));
        }
    }

    // slider
    public function addSliders(Request $request){
        $validator = Validator::make($request->all(),[
            'type' => 'required',
            'image' => 'required|mimes:jpeg,jpg,png,gif'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $slider = new Slider();
        $slider->type = $request->type;
        $slider->type_id = $request->type_id ?? 0;
        $image = '';
        if($request->hasFile('image')){
            $file = $request->file('image');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $image = Storage::disk('public')->putFileAs('sliders', $file, $fileName);
        }
        $slider->image = $image;
        $slider->slider_url = $request->slider_url;
        $slider->save();
        return CommonHelper::responseSuccess(__('slider_images_saved_successfully'));
    }

    public function getSliders(Request $request){
        $limit = $request->limit??10;
        $offset = $request->offset??0;

        $query = Slider::where('status',1);
        $total = $query->count();
        $slider = $query->orderBy('id','DESC')->skip($offset)->take($limit)->get(['type','type_id','image']);

        $slider = $slider->makeHidden(['product','category','image']);
        if(count($slider)>0){
            return CommonHelper::responseWithData($slider,$total);
        }else{
            return CommonHelper::responseError(__('no_slider_found'));
        }
    }

    public function removeSliders($id){
        $slider = Slider::find($id);
        if($slider){
            @Storage::disk('public')->delete($slider->image);
            $slider->delete();
            return CommonHelper::responseSuccess(__('slider_deleted_successfully'));
        }else{
            return CommonHelper::responseSuccess(__('no_slider_found'));
        }
    }

    // Promo Code
    public function validatePromoCode(Request $request){

        $validator = Validator::make($request->all(), [
            'promo_code' => 'required',
            'total' => 'required'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user_id = auth()->user()->id;
        $promo_code = $request->promo_code;
        $total = $request->total;
        $response = CommonHelper::validatePromoCode($user_id, $promo_code, $total);
        if($response['is_applicable'] == 0){
            return CommonHelper::responseError($response['message']);
        } else  {
            // Store applied promo for this user so cart API can use it when promocode_id is not sent (TTL 30 min)
            if (isset($response['promo_code_id'])) {
                Cache::put('user_applied_promo_' . $user_id, [
                    'promo_code_id' => $response['promo_code_id'],
                    'promo_code' => $response['promo_code'] ?? $promo_code,
                ], now()->addMinutes(10));
            }
            // free_delivery_until is set only when user places order with this promo (see OrderApiController)
            return CommonHelper::responseWithData($response);
        }
    }
    public function getPromoCode(Request $request){
        $user_id = auth()->user()->id;
        $limit = ($request->limit)??10;
        $offset = ($request->offset)??0;
        $sort = ($request->sort)??'id';
        $order = ($request->order)??'DESC';
        if(!isset($request->amount) || empty($request->amount)){
            return CommonHelper::responseError("Please Pass User id and amount");
        }
        $amount = $request->amount;

        /*$total = PromoCode::select(DB::raw('COUNT(id) AS total'))
            ->where('status','=',1)
            ->whereRaw('CURDATE() between start_date and end_date')->get();*/

        $codes = PromoCode::select('id','message','promo_code','image')
                        ->where('status','=',1)
                        ->whereRaw('CURDATE() between start_date and end_date');
        $total = $codes->count();
        $codes = $codes->orderBy($sort,$order)->skip($offset)->take($limit)->get()->toArray();
        if (!empty($codes)) {
            foreach ($codes as $key => $code){
                for ($k = 0; $k < 1; $k++) {
                    $promo_code = $code["promo_code"];
                    $codes[$key] = CommonHelper::validatePromoCode($user_id, $promo_code, $amount);
                    $codes[$key]['id'] = !empty($codes[$key]['id']) ? $codes[$key]['id'] : $code["id"];
                    $codes[$key]['promo_code'] = !empty($codes[$key]['promo_code']) ? $codes[$key]['promo_code'] : $code["promo_code"];
                    $codes[$key]['image_url'] = !empty($codes[$key]['image_url']) ? $codes[$key]['image_url'] : $code["image_url"];
                    $codes[$key]['promo_code_message'] = !empty($codes[$key]['promo_code_message']) ? $codes[$key]['promo_code_message'] : $code["message"];
                    $codes[$key]['total'] = (isset($codes[$key]['total']) && $codes[$key]['total'] > 0) ? $codes[$key]['total'] : 0;
                    $codes[$key]['discount'] = (isset($codes[$key]['discount']) && $codes[$key]['discount'] > 0) ? $codes[$key]['discount'] : 0;
                    $codes[$key]['discounted_amount'] = (isset($codes[$key]['discounted_amount']) &&  $codes[$key]['discounted_amount'] > 0) ? $codes[$key]['discounted_amount'] : 0;
                }
            }
            return CommonHelper::responseWithData($codes, $total);
        }else{
            return CommonHelper::responseError("Data not Found!");
        }
    }

    public function  getSocialMedia(){
        $socialMedia = SocialMedia::orderBy('id','DESC')->get();
        if(count($socialMedia)){
            return CommonHelper::responseWithData($socialMedia);
        }else{
            return CommonHelper::responseError("No Offer Found!");
        }
    }
    public function getCities(Request $request){
        $limit = $request->limit??10;
        $offset = $request->offset??0;

        if (isset($request->search) && $request->search != '') {
            $search = $request->search;
            $where = " `id` like '%" . $search . "%' OR `name` like '%";
        }
        $total = City::count();
        $sql = City::select("*");
        if (isset($where) && $where != ""){
            $sql = $sql->whereRaw($where);
        }
        $city = $sql->orderBy("id","DESC")->skip($offset)->take($limit)->get();
        $city = $city->makeHidden(['range_wise_charges','geolocation_type','radius','boundary_points']);
        if(count($city)){
            return CommonHelper::responseWithData($city,$total);
        }else{
            return CommonHelper::responseError(__('no_city_found'));
        }
    }

    public function getCity(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required',
            'longitude' => 'required',
        ], [
            'required' => 'The city :attribute field is required.'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $city = CommonHelper::getDeliverableCity($request->latitude, $request->longitude);


        if (empty($city) && isDemoMode()) {
            $city = CommonHelper::getDefaultCity();
        }


        if (empty($city)) {
            return CommonHelper::responseError(__('we_doesnt_delivery_at_selected_city'));
        }
        //$city = $city->makeHidden(['range_wise_charges','geolocation_type','radius','boundary_points']);
        return CommonHelper::responseWithData($city);
    }

    public function getSeller(Request $request){

        if(!isset($request->product_id) && !isset($request->seller_id)){
            return CommonHelper::responseError(__('something_is_missing'));
        }

        if(isset($request->product_id) && !empty(isset($request->product_id)) &&
            $request->product_id !== 0 ){
            $product = Product::where("id",$request->product_id)->first();
            if($product){
                $seller_id = $product->seller_id;
            }else{
                return CommonHelper::responseError(__('seller_not_found'));
            }
        }else{
            $seller_id = $request->seller_id;
        }
        $seller = Seller::select('id','name','store_name','email','mobile','store_url','logo')->where("id", $seller_id)->first();
        $seller = $seller->makeHidden(['logo']);
        if($seller){
            return CommonHelper::responseWithData($seller);
        }else{
            return CommonHelper::responseError(__('seller_not_found'));
        }
    }

    public function getSellers(Request $request){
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

        $limit = $request->get('limit', 10);
        $offset = $request->get('offset', 0);

        // Get product radius from environment variable (default 4 km)
        $productRadius = env('PRODUCT_RADIUS', 4);

        // search
        $search = $request->get('search', '');
        $query = Seller::select(
            'sellers.id', 
            'sellers.name', 
            'sellers.store_name', 
            'sellers.logo',
            DB::raw('(SELECT COUNT(*) FROM products WHERE seller_id = sellers.id AND is_approved = 1 AND status = 1) as total_products '),
            DB::raw('(SELECT COALESCE(AVG(rate), 0) FROM product_ratings pr 
                    INNER JOIN products p ON p.id = pr.product_id 
                    WHERE p.seller_id = sellers.id) as rating'),
            DB::raw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(sellers.latitude)) * cos(radians(sellers.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" .$request->latitude. ")) * sin(radians(sellers.latitude))), 2) AS distance"), 
            'cities.max_deliverable_distance'
        )
            ->leftJoin("cities", "sellers.city_id", "cities.id")
            ->where('status', Seller::$statusActive)
            ->whereNotNull('sellers.latitude')
            ->whereNotNull('sellers.longitude')
            // Filter sellers within 4 km radius
            ->whereRaw("ROUND(6371 * acos(cos(radians(" . $request->latitude . "))
                    * cos(radians(sellers.latitude)) * cos(radians(sellers.longitude) - radians(" . $request->longitude . "))
                    + sin(radians(" . $request->latitude . ")) * sin(radians(sellers.latitude))), 2) <= " . $productRadius);

        if($search != '') {
            $query->where(function($q) use ($search) {
                $q->where('sellers.name', 'LIKE', '%' . $search . '%')
                  ->orWhere('sellers.store_name', 'LIKE', '%' . $search . '%');
            });
        }

        $sellers = $query->orderBy('distance','asc')
            ->skip($offset)
            ->take($limit)
            ->get();

        $total = $query->count();

        $sellers = $sellers->makeHidden(['national_identity_card_url','address_proof_url','logo','fssai_certificate_url','pan_card_url','profile_image_url']);
        
        if(count($sellers) > 0 ){
            return CommonHelper::responseWithData($sellers, $total);
        }else{
            return CommonHelper::responseError(__('seller_not_found'));
        }
    }

    public function getSellerById($id, Request $request){
        $limit = $request->get('limit', 12);
        $offset = $request->get('offset', 0);

        $seller = Seller::select(
            'sellers.id',
            'sellers.name',
            'sellers.store_name',
            'sellers.logo',
            'sellers.store_description',
            'sellers.formatted_address',
            'sellers.place_name',
            'sellers.latitude',
            'sellers.longitude',
            DB::raw('(SELECT COUNT(*) FROM products WHERE seller_id = sellers.id) as total_products'),
            DB::raw('(SELECT COALESCE(AVG(rate), 0) FROM product_ratings pr 
                    INNER JOIN products p ON p.id = pr.product_id 
                    WHERE p.seller_id = sellers.id) as rating')
        )
        ->where('id', $id)
        ->where('status',1)
        ->first();

        if(!$seller) {
            return CommonHelper::responseError(__('seller_not_found'));
        }

        // Check if seller is within 4 km radius if latitude/longitude provided
        if ($request->has('latitude') && $request->has('longitude') && $seller->latitude && $seller->longitude) {
            $productRadius = env('PRODUCT_RADIUS', 4);
            $distance = \App\Services\LocationService::calculateDistanceHaversine(
                floatval($request->latitude),
                floatval($request->longitude),
                floatval($seller->latitude),
                floatval($seller->longitude)
            );
            
            if ($distance > $productRadius) {
                return CommonHelper::responseError(
                    "Seller is " . number_format($distance, 2) . " km away. " .
                    "We only show sellers within " . $productRadius . " km radius."
                );
            }
        }

        // Get latest products with pagination
        $products = Product::where('seller_id', $id)
            ->where('status', 1)
            ->where('is_approved', 1)
            // ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        $total_products = Product::where('seller_id', $id)
            ->where('is_approved', 1)
            ->where('status', 1)
            ->count();

        // Get product details for each product
        $productArray = array();
        foreach ($products as $product) {
            array_push($productArray, CommonHelper::getProductDetails($product->id, auth()->id(), true, $request));
        }

        $seller = $seller->makeHidden([
            'national_identity_card_url',
            'address_proof_url',
            'logo',
            'fssai_certificate_url',
            'pan_card_url',
            'profile_image_url'
        ]);

        $data = [
            'seller' => $seller,
            'products' => $productArray,
            'total_products' => $total_products
        ];

        return CommonHelper::responseWithData($data);
    }
    
    public function searchSellerProducts(Request $request){
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|integer',
            'search' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $seller_id = $request->seller_id;
        $search = $request->search;
        $limit = $request->get('limit', 12);
        $offset = $request->get('offset', 0);
        $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';
        $latitude = $request->latitude;
        $longitude = $request->longitude;

        // Check if seller exists and is active
        $seller = Seller::select(
            'sellers.id',
            'sellers.name',
            'sellers.store_name',
            'sellers.logo',
            'sellers.store_description',
            'sellers.formatted_address',
            'sellers.place_name',
            'sellers.latitude',
            'sellers.longitude',
            DB::raw('(SELECT COUNT(*) FROM products WHERE seller_id = sellers.id) as total_products'),
            DB::raw('(SELECT COALESCE(AVG(rate), 0) FROM product_ratings pr 
                    INNER JOIN products p ON p.id = pr.product_id 
                    WHERE p.seller_id = sellers.id) as rating')
        )
        ->where('id', $seller_id)
        ->where('status', 1)
        ->first();

        if(!$seller) {
            return CommonHelper::responseError(__('seller_not_found'));
        }

        // Check if seller is within 4 km radius
        if ($seller->latitude && $seller->longitude) {
            $productRadius = env('PRODUCT_RADIUS', 4);
            $distance = \App\Services\LocationService::calculateDistanceHaversine(
                floatval($latitude),
                floatval($longitude),
                floatval($seller->latitude),
                floatval($seller->longitude)
            );
            
            if ($distance > $productRadius) {
                return CommonHelper::responseError(
                    "Seller is " . number_format($distance, 2) . " km away. " .
                    "We only show products within " . $productRadius . " km radius."
                );
            }
        }

        // Search products with pagination
        $search = str_replace(' ', '%', $search);
        
        $products = Product::where('seller_id', $seller_id)
            ->where('status', 1)
            ->where('is_approved', 1)
            ->where(function($query) use ($search) {
                $query->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
                      ->orWhere('slug', 'LIKE', "%{$search}%")
                      ->orWhere('tags', 'LIKE', "%{$search}%");
            })
            ->orderBy('id', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        $total_products = Product::where('seller_id', $seller_id)
            ->where('status', 1)
            ->where('is_approved', 1)
            ->where(function($query) use ($search) {
                $query->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
                      ->orWhere('slug', 'LIKE', "%{$search}%")
                      ->orWhere('tags', 'LIKE', "%{$search}%");
            })
            ->count();

        // Get product details for each product
        $productArray = array();
        foreach ($products as $product) {
            array_push($productArray, CommonHelper::getProductDetails($product->id, $user_id, true, $request));
        }

        $seller = $seller->makeHidden([
            'national_identity_card_url',
            'address_proof_url',
            'logo',
            'fssai_certificate_url',
            'pan_card_url',
            'profile_image_url'
        ]);

        $data = [
            'seller' => $seller,
            'products' => $productArray,
            'total_products' => $total_products,
            'search_query' => $request->search
        ];

        return CommonHelper::responseWithData($data);
    }


    public function getNotifications(Request $request){
        $limit = ($request->limit)??10;
        $offset = ($request->offset)??0;
        $sort = ($request->sort)??'id';
        $order = ($request->sort)??'DESC';
        $where = '';
        if (isset($request->search) && $request->search != '') {
            $search = $request->search;
            $where = " `id` like '%" . $search . "%' OR `title` like '%" . $search . "%' OR `message` like '%" . $search . "%' OR `image` like '%" . $search . "%' OR `date_sent` like '%" . $search . "%' ";
        }

        /* $totalSql = Notification::select(DB::raw(" COUNT(`id`) as total"))->where('type','user')->where('type_id',auth()->user()->id);
        if ($where != ""){
            $totalSql = $totalSql->whereRaw($where);
        }
        $totalSql = $totalSql->first();
        $total = $totalSql->total; */

        $user_id = $request->user('api-customers') ? $request->user('api-customers')->id : '';
        if(isset($user_id)){
            $sql = Notification::where('type_id',$user_id)->orWhere(function($query) {
                    $query->where('type','!=','user');
                });
        } else {
            $sql = Notification::where('type','!=','user');
        }
        if ($where != ""){
            $sql = $sql->whereRaw($where);
        }
        $total = $sql->count();
        $notifications = $sql->orderBy($sort,$order)->skip($offset)->take($limit)->get();

        if(!empty($notifications)){
            $rows = array();
            foreach ($notifications as $row) {
                $tempRow = array();
                $tempRow['id'] = $row->id;
                $tempRow['title'] = $row->title;
                $tempRow['message'] = $row->message;
                $tempRow['type'] = $row->type;
                $tempRow['type_id'] = $row->type_id;
                $tempRow['image_url'] = CommonHelper::getImage($row->image);
                $tempRow['link_url'] = $row->type_link;
                $tempRow['date_sent'] = $row->date_sent;
                $rows[] = $tempRow;
            }
            return CommonHelper::responseWithData($rows,$total);
        } else {
            return CommonHelper::responseError(__('no_notification_found'));
        }

    }

    public function getBrands(Request $request){
        $offset = $request->get('offset', 0);
        $limit = $request->get('limit', 10);
        $brands = Brand::orderBy('id','ASC')->where('status',1)->whereExists(function($query) {
            $query->select(DB::raw(1))
                ->from('products')
                ->whereColumn('products.brand_id', 'brands.id');
        });
        $total = $brands->count();
        $brands = $brands->offset($offset)->limit($limit)->get();
        // $brands = $brands->makeHidden(['created_at','updated_at','image','status']);
        if(!empty($brands)){
            return CommonHelper::responseWithData($brands,$total);
        }else{
            return CommonHelper::responseError(__('no_brands_found'));
        }
    }
    
     public function searchBrands(Request $request){
        $validator = Validator::make($request->all(), [
            'search' => 'required|string|min:1'
        ], [
            'search.required' => 'The search field is required.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $offset = $request->get('offset', 0);
        $limit = $request->get('limit', 10);
        $search = $request->search;

        // Replace spaces with % for better matching
        $search = str_replace(' ', '%', $search);

        $brands = Brand::orderBy('name','ASC')
            ->where('status', 1)
            ->where('name', 'LIKE', "%{$search}%")
            ->whereExists(function($query) {
                $query->select(DB::raw(1))
                    ->from('products')
                    ->whereColumn('products.brand_id', 'brands.id')
                    ->where('products.status', 1)
                    ->where('products.is_approved', 1);
            });
        
        $total = $brands->count();
        $brands = $brands->offset($offset)->limit($limit)->get();
        $brands = $brands->makeHidden(['created_at','updated_at','image','status']);
        
        if(!empty($brands) && $brands->count() > 0){
            return Response::json([
                'status' => 1,
                'message' => 'success',
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
                'search_query' => $request->search,
                'data' => $brands
            ]);
        }else{
            return CommonHelper::responseError(__('no_brands_found'));
        }
    }
    
    public function getCountries(Request $request){
        $offset = $request->get('offset', 0);
        $limit = $request->get('limit', 10);
        $countries = Country::orderBy('id','ASC')->where('status',1)->whereExists(function($query) {
            $query->select(DB::raw(1))
                ->from('products')
                ->whereColumn('products.made_in', 'countries.id');
        });
        $total = $countries->count();
        $countries = $countries->offset($offset)->limit($limit)->get();
        $countries = $countries->makeHidden(['created_at','updated_at','status']);
        if(!empty($countries)){
            return CommonHelper::responseWithData($countries,$total);
        }else{
            return CommonHelper::responseError(__('no_countries_found'));
        }
    }

    public function getOrderStatusLists(){
        $statuses = OrderStatusList::orderBy('id','ASC')->get();
        $total = $statuses->count();
        if(!empty($statuses)){
            return CommonHelper::responseWithData($statuses,$total);
        }else{
            return CommonHelper::responseError('Status not found.');
        }
    }

    public function getMailSetting()
    {
        $user_id = auth()->user()->id;
        $user_type = 0;
        $setting = CommonHelper::getMailSetting($user_type,$user_id);
        $setting = $setting->makeHidden(['user_id','user_type','created_at','updated_at']);
        return CommonHelper::responseWithData($setting);
    }
    public function saveMailSetting(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'status_ids' => 'required',
            'mail_statuses' => 'required',
            'mobile_statuses' => 'required'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $user_id = auth()->user()->id;
        $user_type = 0;
        $status_ids = is_array($request->status_ids) ? $request->status_ids: explode(",", $request->status_ids);
        $mail_statuses = is_array($request->mail_statuses) ? $request->mail_statuses : explode(",", $request->mail_statuses);
        $mobile_statuses = is_array($request->mobile_statuses) ? $request->mobile_statuses : explode(",", $request->mobile_statuses);

        $order_status_ids = OrderStatusList::get()->pluck('id')->toArray();
        if (array_intersect($status_ids, $order_status_ids) != $status_ids) {
            return CommonHelper:: responseError("Status ids is not belongs to order status list id.");
        }

        CommonHelper::saveMailSetting($user_id,$user_type,$status_ids,$mail_statuses,$mobile_statuses,[0,0,0,0,0,0,0,0]);
        return CommonHelper::responseSuccess("Mail Settings Saved Successfully!");
    }

    public function stripeTest(){

        /*sk_test_your_key*/

        //$stripe_secret_key = Setting::get_value('stripe_secret_key');
        $stripe_secret_key = "sk_test_51MKxDESEKxefYE6MpiYMvsrqu6QmFok5V3AFaYcGzv8ti5knjt0CaGAZa4CBFZe5kRowikzily3InXOqyrjrLeNh00XQbBhiNA";
        try {
            $stripe = new \Stripe\StripeClient(
                $stripe_secret_key
            );

            $tran = $stripe->paymentIntents->retrieve(
                "pi_3MMPKcSEKxefYE6M00PuXMt4",
                []
            );

            // "status" => "succeeded"



            dd($tran->status);
        } catch (\Exception $e) {
            Log::error("Installer -> Database Error : ",[$e]);
            return CommonHelper::responseError($e->getMessage());
        }


    }
    public function deleteSellerAccount(Request $request){
        try{
            $seller_admin_id = auth()->user()->id;
            $seller = Seller::where('admin_id', $seller_admin_id)->first();
            
            if($seller->email == 'seller@gmail.com' && isDemoMode()){
               return CommonHelper::responseError("This function is not available in demo mode!");
            }
            $admin = Admin::where('id', $seller_admin_id)->first();
            $admin->delete();
            $seller->delete();
            return CommonHelper::responseSuccess("Your seller account deleted successfully!");
        }catch ( \Exception $e){
            Log::error('Login : '.$e->getMessage());
            return CommonHelper::responseError($e->getMessage());
        }
    }

    public function deleteDeliveryBoyAccount(Request $request){
        try{
            $delivery_boy_admin_id = auth()->user()->id;
            $delivery_boy = DeliveryBoy::where('admin_id', $delivery_boy_admin_id)->first();
            
            if($delivery_boy->email == 'delivery@gmail.com' && isDemoMode()){
               return CommonHelper::responseError("This function is not available in demo mode!");
            }
            $admin = Admin::where('id', $delivery_boy_admin_id)->first();
            $admin->delete();
            $delivery_boy->delete();
            return CommonHelper::responseSuccess("Your delivery boy account deleted successfully!");
        }catch ( \Exception $e){
            Log::error('Login : '.$e->getMessage());
            return CommonHelper::responseError($e->getMessage());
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

    public function checkVariantInWishlist(Request $request){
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
        
        // Get the product_id from the product variant
        $productVariant = ProductVariant::find($product_variant_id);
        if (!$productVariant) {
            return CommonHelper::responseError(__('product_variant_not_found'));
        }
        
        $product_id = $productVariant->product_id;
        
        // Check if the product exists in user's wishlist
        $favoriteItem = Favorite::where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->first();

        $isInWishlist = !is_null($favoriteItem);
        
        $response = [
            'is_in_wishlist' => $isInWishlist,
            'product_variant_id' => $product_variant_id,
            'product_id' => $product_id
        ];

        if ($isInWishlist) {
            $response['favorite_item'] = [
                'id' => $favoriteItem->id,
                'product_id' => $favoriteItem->product_id
            ];
        }

        return CommonHelper::responseWithData($response);
    }

    public function submitFranchiseApplication(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'mobile_number' => 'required|string|max:20',
            'franchise_types' => 'required|array',
            'investment_budget' => 'required|string',
            'has_warehouse' => 'required|in:Yes,No',
            'warehouse_size' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'pincode' => 'required|string|max:10',
            'address' => 'required|string',
            'planning_to_start' => 'required|string',
            'questions_comments' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            // Prepare application data
            $applicationData = [
                'name' => $request->name,
                'email' => $request->email,
                'mobile_number' => $request->mobile_number,
                'franchise_types' => $request->franchise_types,
                'investment_budget' => $request->investment_budget,
                'has_warehouse' => $request->has_warehouse,
                'warehouse_size' => $request->warehouse_size,
                'state' => $request->state,
                'city' => $request->city,
                'pincode' => $request->pincode,
                'address' => $request->address,
                'planning_to_start' => $request->planning_to_start,
                'questions_comments' => $request->questions_comments,
                'submitted_at' => now()->format('Y-m-d H:i:s'),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ];

            // Save to JSON file
            $jsonFile = storage_path('franchise_applications.json');
            $applications = [];
            
            if (file_exists($jsonFile)) {
                $applications = json_decode(file_get_contents($jsonFile), true) ?? [];
            }
            
            $applications[] = $applicationData;
            file_put_contents($jsonFile, json_encode($applications, JSON_PRETTY_PRINT));

            // Send email to admin
            $this->sendFranchiseApplicationEmail($applicationData);

            return CommonHelper::responseSuccess("Franchise application submitted successfully! We will contact you soon.");

        } catch (\Exception $e) {
            Log::error('Franchise Application Error: ' . $e->getMessage());
            return CommonHelper::responseError("Something went wrong. Please try again.");
        }
    }

    private function sendFranchiseApplicationEmail($applicationData)
    {
        try {
            $app_name = Setting::get_value('app_name') ?? 'Bringmart';
            $subject = "New Warehouse Franchise Application - " . $app_name;
            
            $data = [
                'type' => 'franchise_application',
                'application' => $applicationData,
                'app_name' => $app_name
            ];

            CommonHelper::sendMail('anandshree0909@gmail.com', $subject, $data);

        } catch (\Exception $e) {
            Log::error('Franchise Application Email Error: ' . $e->getMessage());
        }
    }

    /**
     * Get seller store status (online/offline)
     * GET /seller/store-status?seller_id=123
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSellerStoreStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|integer|exists:sellers,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $seller = Seller::select('id', 'name', 'store_name', 'status')
            ->where('id', $request->seller_id)
            ->first();

        if (!$seller) {
            return CommonHelper::responseError("Seller not found!");
        }

        // Status: 1 = online, 10 = offline
        $isOnline = (int)$seller->status === 1;
        $statusText = $isOnline ? 'online' : 'offline';

        return CommonHelper::responseSuccessWithData("Store status retrieved successfully.", [
            'seller_id' => $seller->id,
            'seller_name' => $seller->name,
            'store_name' => $seller->store_name,
            'store_status' => $statusText,
            'is_online' => $isOnline,
            'status_code' => (int)$seller->status
        ]);
    }

}
