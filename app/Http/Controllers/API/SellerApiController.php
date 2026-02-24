<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Services\CacheService;
use App\Models\Admin;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Role;
use App\Models\Seller;
use App\Models\SellerCommission;
use App\Models\Setting;
use App\Models\Tax;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SellerApiController extends Controller
{
    public function getSellers(Request $request)
    {
        // Check if caching is enabled
        if (!CacheService::isEnabled()) {
            return $this->getSellersFromDatabase($request);
        }

        // Generate cache key
        $cacheKey = CacheService::getSellersCacheKey($request);

        // Get cache duration
        $cacheDuration = CacheService::getCacheDuration('sellers');

        // Try to get from cache, otherwise fetch from database
        $result = CacheService::remember($cacheKey, $cacheDuration, function () use ($request) {
            return $this->getSellersFromDatabase($request);
        });

        return $result;
    }

    /**
     * Get sellers from database
     */
    private function getSellersFromDatabase(Request $request)
    {
        $filterStatus = $request->filterStatus ?? "";
        $search = $request->search ?? "";
        $sortBy = $request->sortBy ?? 'id';
        $sortOrder = $request->sortOrder ?? 'desc';

        // if request dont have page and perPage then set than return all data
        if (!isset($request->page) && !isset($request->perPage) && !isset($request->filterStatus)) {
            $sellers = Seller::with('city', 'categories')->get();
            return CommonHelper::responseWithData($sellers);
        }

        $page = $request->page ?? 1;
        $perPage = $request->perPage ?? 10;

        $sellers = Seller::with('city', 'categories');

        // Filter by status
        if (isset($filterStatus) && $filterStatus != "") {
            $sellers = $sellers->where("status", $filterStatus);
        }

        // Search functionality
        if (!empty($search)) {
            $sellers = $sellers->where(function ($query) use ($search) {
                $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('store_name', 'LIKE', "%{$search}%")
                    ->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        // Get total count before pagination
        $total = $sellers->count();

        // Sorting
        $sellers = $sellers->orderBy($sortBy, $sortOrder);

        // Pagination
        $sellers = $sellers->skip(($page - 1) * $perPage)->take($perPage)->get();

        foreach ($sellers as $seller) {
            $seller['verified_gst_details'] = json_decode($seller['verified_gst_details']);
            // Ensure status is integer to avoid type comparison issues
            $seller['status'] = (int)$seller['status'];
        }

        return response()->json([
            'status' => 1,
            'message' => 'Sellers retrieved successfully',
            'data' => $sellers,
            'total' => $total,
            'current_page' => (int)$page,
            'per_page' => (int)$perPage,
            'last_page' => ceil($total / $perPage)
        ]);
    }

    public function save(Request $request)
    {
        //\Log::info('Save : ',[$request->all()]);

        //dd($request->password,$request->confirm_password);

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'email|required|unique:admins',
            'mobile' => 'required',
            'password' => 'min:6|required_with:confirm_password|same:confirm_password',
            'store_name' => 'required',
            'categories_ids' => 'required',
            'pan_number' => 'required',
            'national_id_card' => 'required|mimes:jpeg,jpg,png,gif,pdf',
            'address_proof' => 'required|mimes:jpeg,jpg,png,gif,pdf',
            'store_logo' => 'required|mimes:jpeg,jpg,png,gif',
            'city_id' => 'required',
            'latitude' => 'required',
            'longitude' => 'required',
            'bank_name' => 'required',
            'account_number' => 'required',
            'ifsc_code' => 'required',
            'account_name' => 'required',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        DB::beginTransaction();
        try {
            $data = array();
            $data['username'] = $request->name;
            $data['email'] = $request->email;
            $data['password'] = bcrypt($request->password);
            $data['role_id'] = Role::$roleSeller;
            $data['created_by'] = 0;
            $admin = Admin::create($data);

            $record = new Seller();
            $record->admin_id = $admin->id;
            $record->name = $request->name;
            $record->email = $request->email;
            $record->mobile = $request->mobile;
            $record->store_url = $request->store_url;
            //$record->password = $request->password;
            $record->store_name = $request->store_name;
            $record->street = $request->street;
            $record->pincode_id = ($request->pincode_id) ?? 0;
            $record->city_id = $request->city_id;
            $record->categories = $request->categories_ids;
            $record->state = $request->state;
            $record->account_number = $request->account_number;
            $record->bank_ifsc_code = $request->ifsc_code;
            $record->bank_name = $request->bank_name;
            $record->account_name = $request->account_name;
            // Calculate commission based on location instead of using request value
            $calculatedCommission = $this->calculateCommissionBasedOnLocation($request->latitude, $request->longitude);
            $record->commission = $calculatedCommission;
            $record->tax_name = $request->tax_name;
            $record->tax_number = $request->tax_number;
            $record->pan_number = $request->pan_number;
            $record->fssai_lic_no = $request->fssai_lic_no ?? "";
            $record->latitude = $request->latitude;
            $record->longitude = $request->longitude;
            $record->place_name = $request->place_name;
            $record->formatted_address = $request->formatted_address;

            $record->store_description = $request->store_description;
            $record->require_products_approval = $request->require_products_approval;
            $record->customer_privacy = $request->customer_privacy;
            $record->view_order_otp = $request->view_order_otp;
            $record->assign_delivery_boy = $request->assign_delivery_boy;
            $record->change_order_status_delivered = $request->change_order_status_delivered;
            $record->status = Seller::$statusActive;
            $record->slug = Str::slug($request->name);
            $record->seller_type = $request->seller_type ?? null;
            $record->store_opening_days = $request->store_opening_days ? (is_array($request->store_opening_days) ? $request->store_opening_days : json_decode($request->store_opening_days, true)) : null;
            $record->store_opening_time = $request->store_opening_time ?: null;
            $record->store_closing_time = $request->store_closing_time ?: null;

            if ($request->hasFile('store_logo')) {
                $file = $request->file('store_logo');
                $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                $record->logo = $image;
            }

            if ($request->hasFile('national_id_card')) {
                $file = $request->file('national_id_card');
                $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                $record->national_identity_card = $image;
            }

            if ($request->hasFile('address_proof')) {
                $file = $request->file('address_proof');
                $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                $record->address_proof = $image;
            }

            if ($request->hasFile('trademark_file')) {
                $file = $request->file('trademark_file');
                $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                $record->trademark_file = $image;
            }
            $record->save();

            $categories_ids = explode(',', $request->categories_ids);
            foreach ($categories_ids as $key => $category_id) {
                $commission = new SellerCommission();
                $commission->seller_id = $record->id;
                $commission->category_id = $category_id;
                $commission->save();
            }

            DB::commit();
        } catch (\Exception $e) {
            Log::info("Error : " . $e->getMessage());
            DB::rollBack();
            // throw $e;
            return CommonHelper::responseError("Something Went Wrong!");
        }


        try {
            CommonHelper::sendMailAdminStatus("seller", $record, $record->status, $request->email);
        } catch (\Exception $e) {
            Log::error("Add Seller status send mail error", [$e->getMessage()]);
        }

        // Clear sellers cache after adding new seller
        CacheService::clearAllCache();

        return CommonHelper::responseSuccess("Seller Saved Successfully!");
    }
    public function edit($id)
    {
        $seller = Seller::with('admin')->where('id', $id)->first();

        if (!$seller) {
            return CommonHelper::responseError("Seller Not found!");
        }
        return CommonHelper::responseWithData($seller);
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'email|required|unique:admins,email,' . $request->admin_id,
            'mobile' => 'required',
            'confirm_password' => 'same:password',
            'store_name' => 'required',
            'categories_ids' => 'required',
            'pan_number' => 'required',
            'city_id' => 'required',
            'latitude' => 'required',
            'longitude' => 'required',

        ]);
        /*'bank_name' => 'required',
            'account_number' => 'required',
            'ifsc_code' => 'required',
            'account_name' => 'required',*/
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        if (isset($request->id)) {
            $record = Seller::find($request->id);

            if ($record) {

                $oldStatus = $record->status;
                DB::beginTransaction();
                //try {

                // Get the authenticated user to check role
                $authUser = auth()->user();
                $isRestrictedRole = in_array($authUser->role_id, [3]); // Role IDs that have restricted access

                $data = array();
                $data['username'] = $request->name;
                $data['email'] = $request->email;
                if (isset($request->password) && $request->password != "") {
                    $data['password'] = bcrypt($request->password);
                }
                Admin::where('id', $request->admin_id)->update($data);

                // Only update basic info for restricted roles
                if (!$isRestrictedRole) {
                    $record->name = $request->name;
                    $record->email = $request->email;
                    $record->mobile = $request->mobile;
                    $record->store_name = $request->store_name;
                    $record->store_url = $request->store_url;
                    $record->street = $request->street;
                    $record->pincode_id = ($request->pincode_id) ?? 0;
                    $record->city_id = $request->city_id;
                    $record->categories = $request->categories_ids;
                    $record->state = $request->state;
                    $record->account_number = $request->account_number;
                    $record->bank_ifsc_code = $request->ifsc_code;
                    $record->bank_name = $request->bank_name;
                    $record->account_name = $request->account_name;
                    $record->tax_name = $request->tax_name;
                    $record->tax_number = $request->tax_number;
                    $record->pan_number = $request->pan_number;
                    $record->fssai_lic_no = $request->fssai_lic_no ?? "";
                    $record->latitude = $request->latitude;
                    $record->longitude = $request->longitude;
                    $record->place_name = $request->place_name;
                    $record->formatted_address = $request->formatted_address;
                    $record->store_description = $request->store_description;
                    $record->require_products_approval = $request->require_products_approval;
                    $record->customer_privacy = $request->customer_privacy;
                    $record->status = $request->status;
                    $record->remark = $request->remark;
                    $record->slug = Str::slug($request->name);
                    $record->seller_type = $request->seller_type ?? $record->seller_type;
                    $record->store_opening_days = $request->store_opening_days ? (is_array($request->store_opening_days) ? $request->store_opening_days : json_decode($request->store_opening_days, true)) : null;
                    $record->store_opening_time = $request->store_opening_time ?: null;
                    $record->store_closing_time = $request->store_closing_time ?: null;
                } else {
                    // For restricted roles, only allow updating store logo and profile image

                    $record->latitude = $request->latitude;
                    $record->longitude = $request->longitude;
                    $record->place_name = $request->place_name;
                    $record->formatted_address = $request->formatted_address;
                    $record->store_description = $request->store_description;
                    $record->store_name = $request->store_name;
                    $record->store_url = $request->store_url;
                    $record->street = $request->street;
                    $record->pincode_id = ($request->pincode_id) ?? 0;
                    $record->city_id = $request->city_id;
                    $record->categories = $request->categories_ids;
                    $record->state = $request->state;
                    $record->account_number = $request->account_number;
                    $record->bank_ifsc_code = $request->ifsc_code;
                    $record->bank_name = $request->bank_name;
                    $record->account_name = $request->account_name;
                    $record->store_opening_days = $request->store_opening_days ? (is_array($request->store_opening_days) ? $request->store_opening_days : json_decode($request->store_opening_days, true)) : null;
                    $record->store_opening_time = $request->store_opening_time ?: null;
                    $record->store_closing_time = $request->store_closing_time ?: null;
                }

                // Calculate commission based on location for all roles
                $calculatedCommission = $this->calculateCommissionBasedOnLocation($request->latitude, $request->longitude);
                $record->commission = $calculatedCommission;

                if ($request->hasFile('store_logo')) {
                    $file = $request->file('store_logo');
                    $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                    $image = Storage::disk('public')
                        ->putFileAs('sellers', $file, $fileName);
                    $record->logo = $image;
                }
                if ($request->hasFile('national_id_card')) {
                    $file = $request->file('national_id_card');
                    $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                    $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                    $record->national_identity_card = $image;
                }
                if ($request->hasFile('address_proof')) {
                    $file = $request->file('address_proof');
                    $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                    $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                    $record->address_proof = $image;
                }
                // profile image
                if ($request->hasFile('profile_image')) {
                    $file = $request->file('profile_image');
                    $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                    $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                    $record->profile_image = $image;
                }
                // pan card
                if ($request->hasFile('pan_card')) {
                    $file = $request->file('pan_card');
                    $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                    $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                    $record->pan_card = $image;
                }
                // fssai certificate
                if ($request->hasFile('fssai_certificate')) {
                    $file = $request->file('fssai_certificate');
                    $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                    $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                    $record->fssai_certificate = $image;
                }
                // trademark file
                if ($request->hasFile('trademark_file')) {
                    $file = $request->file('trademark_file');
                    $fileName = time() . '_' . rand(1111, 99999) . '.' . $file->getClientOriginalExtension();
                    $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                    $record->trademark_file = $image;
                }
                $record->save();
                $categories_ids = explode(',', $request->categories_ids);
                foreach ($categories_ids as $key => $category_id) {
                    // Check if an entry already exists with the given seller_id and category_id
                    $existingCommission = SellerCommission::where('seller_id', $record->id)
                        ->where('category_id', $category_id)
                        ->first();

                    if (!$existingCommission) {
                        // If no existing entry found, create a new one
                        $commission = new SellerCommission();
                        $commission->seller_id = $record->id;
                        $commission->category_id = $category_id;
                        $commission->save();
                    }
                }

                DB::commit();
                // } catch (\Exception $e) {
                //     Log::info("Error : ".$e->getMessage());
                //     DB::rollBack();
                //     // throw $e;
                //     return CommonHelper::responseError("Please fill all required details.");
                // }
                if ($oldStatus !== $record->status) {
                    try {
                        CommonHelper::sendMailAdminStatus("seller", $record, $record->status, $request->email);
                    } catch (\Exception $e) {
                        Log::error("Seller Update status send mail error", [$e->getMessage()]);
                    }
                }

                // Clear sellers cache after updating seller
                CacheService::clearAllCache();
            } else {
                return CommonHelper::responseSuccess("Seller Not Found!");
            }
        }
        return CommonHelper::responseSuccess("Seller Updated Successfully!");
    }

    /**
     * Calculate commission based on distance from Jamshedpur
     * @param float $latitude
     * @param float $longitude
     * @return int
     */
    private function calculateCommissionBasedOnLocation($latitude, $longitude)
    {
        // Jamshedpur coordinates (approximate center)
        $jamshedpurLat = 22.8046;
        $jamshedpurLng = 86.2029;

        // Cast latitude and longitude to float to ensure proper arithmetic operations
        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        // Calculate distance from Jamshedpur
        $distance = $this->calculateDistance($latitude, $longitude, $jamshedpurLat, $jamshedpurLng);

        // Return commission based on distance
        if ($distance <= 30) {
            return 2; // 2% commission for locations within 30km of Jamshedpur
        } else {
            return 5; // 5% commission for locations outside 30km radius
        }
    }

    /**
     * Calculate distance between two points using Haversine formula
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @return float
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $distanceResult = \App\Services\LocationService::calculateDistance($lat1, $lon1, $lat2, $lon2);
        return is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
    }

    /**
     * Convert degrees to radians
     * @param float $deg
     * @return float
     */
    private function deg2rad($deg)
    {
        return $deg * (M_PI / 180);
    }

    public function delete(Request $request)
    {
        if (isset($request->id)) {
            $seller = Seller::find($request->id);
            if ($seller) {
                // Soft delete - records are marked as deleted but not removed from database
                $seller->delete();

                // Clear sellers cache after soft deleting seller
                CacheService::clearCacheByType('sellers');

                return CommonHelper::responseSuccess("Seller Deleted Successfully!");
            } else {
                return CommonHelper::responseSuccess("Seller Not Found!");
            }
        }
    }

    public function updateStatus(Request $request)
    {
        if (isset($request->id)) {
            $seller = Seller::find($request->id);
            if ($seller) {
                $seller->status = $request->status;
                $seller->remark = $request->remark ?? "";
                $seller->save();

                if (isset($request->status) && $request->status === Seller::$statusActive) {
                    $status_name = Seller::$Active;
                } else {
                    $status_name = Seller::$Rejected;
                }
                /*$app_name = Setting::get_value('app_name');
                if(isset($request->status) && $request->status === 1){
                    $status = Seller::$Active;
                    $subject = "Your Account is ".$status."d";
                }else{
                    $status = Seller::$Rejected;
                    $subject = "Your Account is ".$status." by ".$app_name." Administrator!";
                }

                $data['type'] = "seller_status";
                $data['status_name'] = $status;
                $data['status'] = $seller->status;
                $data['subject'] = $subject;
                $data['seller'] = $seller;
                CommonHelper::sendMail($seller->email, $subject ,$data);*/
                $user = Admin::where('id', $seller->admin_id)->first();



                try {
                    CommonHelper::sendMailAdminStatus("seller", $seller, $seller->status, $user->email);
                } catch (\Exception $e) {
                    Log::error("Approve Seller status send mail error", [$e->getMessage()]);
                }

                // Clear sellers cache after status update
                CacheService::clearAllCache();

                return CommonHelper::responseSuccess("Seller " . $status_name . " Successfully!");
            } else {
                return CommonHelper::responseSuccess("Seller Not Found!");
            }
        }
    }

    public function updateCommission()
    {
        $date = date('Y-m-d');
        $result = OrderItem::select(
            'categories.id as category_id',
            'order_items.id',
            DB::raw('date(order_items.created_at) as order_date'),
            'order_items.order_id',
            'order_items.product_variant_id',
            'order_items.seller_id',
            'order_items.sub_total',
            'products.return_days'
        )
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('order_items.active_status', '=', 'delivered')
            ->where('order_items.is_credited', '=', 0)
            ->where(DB::raw('DATE_ADD(DATE_FORMAT(order_items.created_at, "%Y-%m-%d"), INTERVAL products.return_days DAY)'), '<', $date)
            ->orderBy('order_items.id', 'DESC')
            ->get();
        //print_r($result);
        if (!empty($result) && $result->count() !== 0) {
            foreach ($result as $row) {
                $seller_info = Seller::select('commission', 'email', 'name')->where('id', $row['seller_id'])->first();
                $commission = SellerCommission::select('commission')->where('seller_id', $row['seller_id'])->where('category_id', $row['category_id'])->first();

                $commission_perct = isset($commission['commission']) && $commission['commission'] > 0 ? $commission['commission'] : $seller_info['commission'];
                $commission_amt = $row['sub_total'] / 100 * $commission_perct;
                $transfer_amt = $row['sub_total'] - $commission_amt;

                /* get seller balance */
                $balance = Seller::select('balance')->where('id', $row['seller_id'])->first();
                $user_wallet_balance = $balance["$balance"];
                $amt = ($transfer_amt + $user_wallet_balance);

                /* update seller commission */
                DB::beginTransaction();
                try {
                    $seller = Seller::find($row['seller_id']);
                    $seller->balance = $seller->balance + $amt;
                    $seller->save();

                    $order_item = OrderItem::find($row['id']);
                    $order_item->is_credited = 1;
                    $order_item->save();

                    $sellerWalletTransactions = new SellerWalletTransaction();
                    $sellerWalletTransactions->seller_id = $row['seller_id'];
                    $sellerWalletTransactions->type = 'credit';
                    $sellerWalletTransactions->amount = $transfer_amt;
                    $sellerWalletTransactions->message = 'Commission';
                    $sellerWalletTransactions->status = 1;
                    $sellerWalletTransactions->save();

                    /* send notification  */
                    $message = "Dear, " . ucwords($seller_info['name']) . " Commission for  order item  ID : #" . $row['id'] . " was transfered. Please take note of it.";
                    //$fn->send_notification_to_seller($row['seller_id'], "Commission Transfered", $message, 'order', $row['id'], $ignore_method = 1);

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::info("Error : " . $e->getMessage());
                    throw $e;
                    return CommonHelper::responseError("Something Went Wrong!");
                }

                // Clear sellers cache after commission update
                CacheService::clearAllCache();

                return CommonHelper::responseSuccess("Seller(s) commission updated successfully");
            }
        } else {
            return CommonHelper::responseError("Seller(s) commission already updated");
        }
    }
    public function getSellerCommission()
    {
        $settings = Setting::where('variable', 'seller_commission')->first();
        if (!empty($settings) && $settings->count() !== 0) {
            return CommonHelper::responseWithData($settings);
        } else {
            return CommonHelper::responseError("Seller(s) commission not available");
        }
    }

    /**
     * Toggle store status for a seller (Admin Panel)
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleStoreStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|integer|exists:sellers,id',
            'status' => 'required|integer|in:1,10',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $seller = Seller::find($request->seller_id);
        if (!$seller) {
            return CommonHelper::responseError("Seller not found!");
        }

        try {
            // Update status field
            // Status: 1 = online, 10 = offline
            $seller->status = $request->status;
            $seller->save();


            $statusText = $request->status == 1 ? 'online' : 'offline';
            // Clear sellers cache after adding new seller
            CacheService::clearAllCache();
            return CommonHelper::responseSuccess("Store set to {$statusText} successfully!");
        } catch (\Exception $e) {
            Log::error("Error toggling store status: " . $e->getMessage());
            return CommonHelper::responseError("Error updating store status: " . $e->getMessage());
        }
    }

    /**
     * Update seller location coordinates only
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:sellers,id',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ], [
            'id.required' => 'Seller ID is required.',
            'id.exists' => 'Seller not found.',
            'latitude.required' => 'Latitude is required.',
            'latitude.numeric' => 'Latitude must be a number.',
            'longitude.required' => 'Longitude is required.',
            'longitude.numeric' => 'Longitude must be a number.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $seller = Seller::find($request->id);

            if (!$seller) {
                return CommonHelper::responseError("Seller not found!");
            }

            // Update only location coordinates
            $seller->latitude = $request->latitude;
            $seller->longitude = $request->longitude;
            $seller->save();

            // Clear sellers cache after location update
            CacheService::clearAllCache();

            return CommonHelper::responseSuccess("Seller location coordinates updated successfully!");
        } catch (\Exception $e) {
            Log::error("Error updating seller location: " . $e->getMessage());
            return CommonHelper::responseError("Error updating seller location: " . $e->getMessage());
        }
    }

    public function updateBankDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:sellers,id',
            'bank_name' => 'required',
            'account_number' => 'required',
            'ifsc_code' => 'required',
            'account_name' => 'required',
            'is_bank_verified'=> "nullable|in:0,1",
            'bank_verification_details' => 'nullable'
        ], [
            'id.required' => 'Seller ID is required.',
            'id.exists' => 'Seller not found.',
            'bank_name.required' => 'Bank name is required.',
            'account_number.required' => 'Account number is required.',
            'ifsc_code.required' => 'IFSC code is required.',
            'account_name.required' => 'Account name is required.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $seller = Seller::find($request->id);

            if (!$seller) {
                return CommonHelper::responseError("Seller not found!");
            }

            // Update bank details
            $seller->bank_name = $request->bank_name;
            $seller->account_number = $request->account_number;
            $seller->bank_ifsc_code = $request->ifsc_code;
            $seller->account_name = $request->account_name;
            $seller->is_bank_verified = $request->is_bank_verified ?? 0;
            $seller->bank_verification_details = $request->bank_verification_details ?? null;
            $seller->save();

            // Clear sellers cache after bank details update
            CacheService::clearAllCache();

            return CommonHelper::responseSuccess("Seller bank details updated successfully!");
        } catch (\Exception $e) {
            Log::error("Error updating seller bank details: " . $e->getMessage());
            return CommonHelper::responseError("Error updating seller bank details: " . $e->getMessage());
        }
    }

    public function updateStoreTimings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:sellers,id',
            "store_opening_days" => "nullable|array",
            'store_opening_time' => 'required|date_format:H:i',
            'store_closing_time' => 'required|date_format:H:i|after:store_opening_time',
        ], [
            'id.required' => 'Seller ID is required.',
            'id.exists' => 'Seller not found.',
            'store_opening_time.required' => 'Store opening time is required.',
            'store_opening_time.date_format' => 'Store opening time must be in H:i format.',
            'store_closing_time.required' => 'Store closing time is required.',
            'store_closing_time.date_format' => 'Store closing time must be in H:i format.',
            'store_closing_time.after' => 'Store closing time must be after opening time.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $seller = Seller::find($request->id);

            if (!$seller) {
                return CommonHelper::responseError("Seller not found!");
            }

            // Update store timings
            $seller->store_opening_days = $request->store_opening_days ? (is_array($request->store_opening_days) ? $request->store_opening_days : json_decode($request->store_opening_days, true)) : null;
            $seller->store_opening_time = $request->store_opening_time ?: null;
            $seller->store_closing_time = $request->store_closing_time ?: null;

            $seller->save();

            // Clear sellers cache after store timings update
            CacheService::clearAllCache();

            return CommonHelper::responseSuccess("Seller store timings updated successfully!");
        } catch (\Exception $e) {
            Log::error("Error updating seller store timings: " . $e->getMessage());
            return CommonHelper::responseError("Error updating seller store timings: " . $e->getMessage());
        }
    }
}
