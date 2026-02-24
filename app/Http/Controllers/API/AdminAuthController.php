<?php

// namespace App\Http\Controllers\Api;
namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\DeliveryBoy;
use App\Models\Role;
use App\Models\Seller;
use App\Models\SellerCommission;
use App\Models\Setting;
use App\Models\UserToken;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Validation\Rule;


class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData,[
            'email' => 'email|required',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        if($request->type==3){
             $user = Admin::with('seller')->where('email', request()->email)->first();
                
            if(!$user || !$user->seller){
                return CommonHelper::responseError('User is not register with this email address!');
            }
        }elseif($request->type==4){
            $user = Admin::with('deliveryBoy')->where('email', request()->email)->first();
            if(!$user || !$user->deliveryBoy){
                return CommonHelper::responseError('User is not register with this email address!');
            }
        }else{
            $user = Admin::where('email', request()->email)->first(); 
            if(!$user){
                return CommonHelper::responseError('User is not register with this email address!');
            }
        }
       
        if (!Hash::check(request()->password, $user->password)) {
            return CommonHelper::responseError('Email/Password is wrong!');
        }

        //$otherRoleIds = array(3,4);
        $otherRoleIds = array(Role::$roleSeller, Role::$roleDeliveryBoy);
        if(in_array($user->role_id,$otherRoleIds) && \App\Models\Setting::get_value('purchase_code')==''){
            return CommonHelper::responseError('System is not activated yet, Please Contact to Administrator!');
        }

        //If Seller
        if($user->role_id == Role::$roleSeller && isset($user->seller) && $user->seller->status == Seller::$statusRegistered){
            return CommonHelper::responseError("Your request under review, you will get notification after get approval!");
        }

        if($user->role_id == Role::$roleSeller && isset($user->seller) && $user->seller->status == Seller::$statusRejected){
            $data["status"] = $user->seller->status;
            $data["remark"] = $user->seller->remark ?? "";
            return CommonHelper::responseErrorWithData("Your request rejected, Please Contact to Administrator for approval!", $data);
        }

        if($user->role_id == Role::$roleSeller && isset($user->seller) && $user->seller->status == Seller::$statusDeactivated){
            $data["status"] = $user->seller->status;
            $data["remark"] = $user->seller->remark ?? "";
            return CommonHelper::responseErrorWithData("Your Account is Deactivated, Please Contact to Administrator for activate!", $data);
        }

        //If delivery boy
        if($user->role_id == Role::$roleDeliveryBoy && isset($user->deliveryBoy) && $user->deliveryBoy->status == DeliveryBoy::$statusRegistered){
            return CommonHelper::responseError("Your request under review, you will get notification after get approval!");
        }

        if($user->role_id == Role::$roleDeliveryBoy && isset($user->deliveryBoy) && $user->deliveryBoy->status == DeliveryBoy::$statusRejected){
            $data["status"] = $user->deliveryBoy->status;
            $data["remark"] = $user->deliveryBoy->remark ?? "";
            return CommonHelper::responseErrorWithData("Your request rejected, Please Contact to Administrator for approval!", $data);
        }

        if($user->role_id == Role::$roleDeliveryBoy && isset($user->deliveryBoy) && $user->deliveryBoy->status == DeliveryBoy::$statusDeactivated){
            $data["status"] = $user->deliveryBoy->status;
            $data["remark"] = $user->deliveryBoy->remark ?? "";
            return CommonHelper::responseErrorWithData("Your Account is Deactivated, Please Contact to Administrator for activate!", $data);
        }


        //Auth::login($user,true);
        Auth::login($user,false);

        if(isset($request->fcm_token)) {
            $type = "";
            $user_id = 0;
            if($user->role_id == Role::$roleSeller){
                $type = Role::$roleNameSeller;
                $user_id = auth()->user()->seller->id;
            }elseif($user->role_id == Role::$roleDeliveryBoy){
                $type = Role::$roleNameDeliveryBoy;
                $user_id = auth()->user()->deliveryBoy->id;
            }
            UserToken::firstOrCreate([
                'user_id' => $user_id,
                'type' => $type,
                'fcm_token' => $request->fcm_token,
                'platform' => $request->platform
            ]);
        }


        $accessToken = $user->createToken('authToken', [], now()->addMinutes(5))->accessToken;

        $res = ['user' => $user, 'access_token' => $accessToken];
        return CommonHelper::responseWithData($res);
    }

    public function logout (Request $request)
    {
        // Get authenticated user
        $user = $request->user();
        
        // Remove FCM token if provided
        if(isset($request->fcm_token)){
            $type = "";
            $user_id = 0;
            
            if($user->role_id == Role::$roleSeller){
                $type = 'seller';
                $user_id = $user->seller->id ?? 0;
            } elseif($user->role_id == Role::$roleDeliveryBoy){
                $type = 'delivery_boy';
                $user_id = $user->deliveryBoy->id ?? 0;
            }
            
            if($user_id > 0){
                $userToken = UserToken::where('type', $type)
                    ->where('user_id', $user_id)
                    ->where('fcm_token', $request->fcm_token)
                    ->first();
                    
                if($userToken){
                    $userToken->delete();
                }
            }
        }
        
        // Revoke the access token
        $token = $user->token();
        $token->revoke();
        
        $response = ['message' => 'You have been successfully logged out!'];
        return response($response, 200);
    }

    public function forgetPassword(Request $request){

        $requestData = $request->all();
        $validator = Validator::make($requestData,[
            'email' => 'required|email|exists:admins',
        ],[
            'email.exists' => "This Email is not registered, Please enter valid Email Address"
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $token = time().Str::random(30);

        DB::table('password_resets')->insert([
            'email' => $request->email,
            'token' => $token,
            'created_at' => Carbon::now()
        ]);

        /*Mail::send('forgetPassword', ['token' => $token], function($message) use($request){
            $message->to($request->email);
            $message->subject('Reset Password');
        });*/

        $data = array();
        $data['type'] = "forgot_password";
        $data['token'] = $token;
        CommonHelper::sendMail($request->email,"Reset Password",$data);

        return CommonHelper::responseSuccess("We have e-mailed your password reset link!");
    }

    public function resetPassword(Request $request){

        $requestData = $request->all();
        $validator = Validator::make($requestData,[
            'password' => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $updatePassword = DB::table('password_resets')
            ->where(['token' => $request->token])
            ->first();

        if(!$updatePassword){
            return CommonHelper::responseError("Invalid token!");
        }

        $admin = Admin::where('email', $updatePassword->email)
            ->update(['password' => bcrypt($request->password)]);

        DB::table('password_resets')->where(['email'=> $updatePassword->email])->delete();

        return CommonHelper::responseSuccess("Password updated successfully!");
    }

    /*public function submitResetPasswordForm(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users',
            'password' => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required'
        ]);

        $updatePassword = DB::table('password_resets')
            ->where([
                'email' => $request->email,
                'token' => $request->token
            ])
            ->first();

        if(!$updatePassword){
            return back()->withInput()->with('error', 'Invalid token!');
        }

        $user = User::where('email', $request->email)
            ->update(['password' => Hash::make($request->password)]);

        DB::table('password_resets')->where(['email'=> $request->email])->delete();

        return redirect('/login')->with('message', 'Your password has been changed!');
    }*/

    /*Seller*/

    // ALTER TABLE `sellers` ADD `gst_type` VARCHAR(255) NULL AFTER `tax_number`, ADD `gstin` VARCHAR(255) NULL AFTER `gst_type`, ADD `enrollment_number` VARCHAR(255) NULL AFTER `gstin`, ADD `aadhar_number` VARCHAR(255) NULL AFTER `enrollment_number`, ADD `profile_image` VARCHAR(255) NULL AFTER `aadhar_number`;
    
    
    
 public function sellerRegister(Request $request){
        $requestData = $request->all();
        // Convert isBankVerified to proper boolean for validation
        if ($request->has('isBankVerified')) {
            $requestData['isBankVerified'] = filter_var($request->input('isBankVerified'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        $validator = Validator::make($requestData,[
            'name' => 'required',
            'email' => 'email|required|unique:admins',
            'mobile' => 'required',
            'password' => 'min:6|required_with:confirm_password|same:confirm_password',
            'categories_ids' => 'required',
            'store_name' => 'required',
            'pan_number' => 'required',
            'latitude' => 'required',
            'longitude' => 'required',
            'national_id_card' => 'required|mimes:jpeg,jpg,png,gif,pdf',
            'address_proof' => 'required|mimes:jpeg,jpg,png,gif,pdf',
            'pan_card' => 'required|mimes:jpeg,jpg,png,gif,pdf',
            'profile_image' => 'required|mimes:jpeg,jpg,png',
            'store_logo' => 'mimes:jpeg,jpg,png,gif,pdf',
            'store_description' => 'required',
            'aadharNumber' => 'required|digits:12|numeric',
            'gsttype' => 'required|in:gst,non-gst',
            'gstin' => 'required_if:gsttype,gst',
            'enrollmentNumber' => 'required_if:gsttype,non-gst',
            //'seller_type' => 'nullable|in:retailer,distributor,manufacturer',
            'seller_type' => 'nullable',
            //'trademark_file' => 'required_if:seller_type,manufacturer|mimes:pdf,jpeg,jpg,png',
            'trademark_file' => 'nullable',
            // Bank Information
            'bank_name' => 'required',
            'bank_account_no' => 'required|string|min:9|max:18',
            'bank_ifsc_code' => 'required|string|size:11|regex:/^[A-Z]{4}0[A-Z0-9]{6}$/',
            'bank_account_name' => 'required',
            'isBankVerified' => 'required|boolean',
            // 'aadharVerificationDetails' => 'required',
        ],[
            'email.unique' => 'The :attribute has already been taken.',
            'aadharNumber.required' => 'Aadhar number is required.',
            'aadharNumber.digits' => 'Aadhar number must be exactly 12 digits.',
            'aadharNumber.numeric' => 'Aadhar number must contain only numbers.',
            'gstin.required_if' => 'GSTIN is required for GST registered sellers.',
            'enrollmentNumber.required_if' => 'Enrollment Number / UIN is required for Non-GST sellers.',
            'gsttype.in' => 'GST type must be either GST or Non-GST.',
            'bank_name.required' => 'Bank name is required.',
            'bank_account_no.required' => 'Bank account number is required.',
            'bank_account_no.min' => 'Bank account number must be at least 9 digits.',
            'bank_account_no.max' => 'Bank account number must not exceed 18 digits.',
            'bank_ifsc_code.required' => 'Bank IFSC code is required.',
            'bank_ifsc_code.size' => 'Bank IFSC code must be exactly 11 characters.',
            'bank_ifsc_code.regex' => 'Bank IFSC code must be in valid format (e.g., PUNB0038800).',
            'bank_account_name.required' => 'Bank account name is required.',
            'isBankVerified.required' => 'Bank account must be verified.',
            'isBankVerified.boolean' => 'Bank verification status must be true.',
            'seller_type.required' => 'Seller type is required.',
            'seller_type.in' => 'Seller type must be Retailer, Distributor, or Manufacturer.',
            'trademark_file.required_if' => 'Trademark file is required for Manufacturer.',
            'trademark_file.mimes' => 'Trademark file must be a PDF or image file (pdf, jpeg, jpg, png).',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        DB::beginTransaction();
        try {
            $admin = Admin::create([
                'username' =>  $request->name,
                'store_name' => $request->store_name??"",
                'email' => $request->email,
                'password' => bcrypt($request->password),
                'role_id' => Role::$roleSeller,
                'created_by' => 0,
            ]);
            $seller = new Seller();
            $seller->admin_id = $admin->id;
            $seller->name = $request->name;
            $seller->slug = $request->store_name??"";
            $seller->store_name = $request->store_name;
            $seller->seller_type = $request->seller_type;
            $seller->email = $request->email;
            $seller->mobile = $request->mobile;
            $seller->status = Seller::$statusRegistered;
            $seller->store_url = $request->store_url;
            $seller->categories = $request->categories_ids;
            $seller->tax_name = $request->tax_name;
            $seller->tax_number = $request->tax_number;
            $seller->pan_number = $request->pan_number;
            $seller->store_description = $request->store_description;
            // Calculate commission based on location
            $calculatedCommission = $this->calculateCommissionBasedOnLocation($request->latitude, $request->longitude);
            $seller->commission = $calculatedCommission;
            // adding extra deatails
            $seller->gst_type = $request->gsttype;
            $seller->gstin = $request->gstin;
            $seller->verified_gst_details = $request->verified_gst_details;
            $seller->enrollment_number = $request->enrollmentNumber;
            $seller->aadhar_number = $request->aadharNumber;
            $seller->latitude = $request->latitude;
            $seller->longitude = $request->longitude;
            $seller->place_name = $request->place_name;
            $seller->street = $request->street;
            $seller->state = $request->state;
            $seller->formatted_address = $request->formatted_address;
            // $seller->aadhar_verification_details = $request->aadharVerificationDetails;
            // Bank Information
            $seller->bank_name = $request->bank_name;
            $seller->account_number = $request->bank_account_no;
            $seller->bank_ifsc_code = $request->bank_ifsc_code;
            $seller->account_name = $request->bank_account_name;
            $seller->is_bank_verified = $requestData['isBankVerified'] ? 1 : 0;
            $seller->bank_verification_details = $request->bankVerificationDetails;
            $seller->store_opening_days = $request->store_opening_days ? (is_array($request->store_opening_days) ? $request->store_opening_days : json_decode($request->store_opening_days, true)) : null;
            $seller->store_opening_time = $request->store_opening_time ?: null;
            $seller->store_closing_time = $request->store_closing_time ?: null;
            if($request->hasFile('store_logo')){
                $file = $request->file('store_logo');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                $seller->logo = $image;
            }
            if($request->hasFile('national_id_card')){
                $file = $request->file('national_id_card');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                $seller->national_identity_card = $image;
            }
            if($request->hasFile('address_proof')){
                $file = $request->file('address_proof');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file,$fileName);
                $seller->address_proof = $image;
            }
            // saving profile image
            if($request->hasFile('profile_image')){
                $file = $request->file('profile_image');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file,$fileName);
                $seller->profile_image = $image;
            }
            if($request->hasFile('pan_card')){
                $file = $request->file('pan_card');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file,$fileName);
                $seller->pan_card = $image;
            }
            if($request->hasFile('fssai_certificate')){
                $file = $request->file('fssai_certificate');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $image = Storage::disk('public')->putFileAs('sellers', $file,$fileName);
                $seller->fssai_certificate = $image;
            }
            $seller->fssai_lic_no = $request->fssai_lic_no ?? "";
            // Handle Trademark file (only for Manufacturer) - can be PDF or Image
            if($request->seller_type === 'manufacturer' && $request->hasFile('trademark_file')){
                $file = $request->file('trademark_file');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $trademarkFile = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
                $seller->trademark_file = $trademarkFile;
            }
            $seller->save();
            if($seller->status == Seller::$statusRegistered ){
                $categories_ids = explode(',',$request->categories_ids);
                foreach ($categories_ids as $key => $category_id){
                    $commission = new SellerCommission();
                    $commission->seller_id = $seller->id;
                    $commission->category_id = $category_id;
                    $commission->save();
                }
            }
            try {
                CommonHelper::sendMailAdminStatus( "seller", $seller, $seller->status, $request->email);
            }catch ( \Exception $e){
                Log::error("Register Seller status send mail error",[$e->getMessage()] );
            }
           DB::commit();
            return CommonHelper::responseSuccess("Seller Registration Successful! Your Request send to admin and will approve soon. Thank You!");
        }catch (\Exception $e){
            Log::info("Seller Register Error : ",[$e->getMessage()]);
            DB::rollBack();
            return CommonHelper::responseError("Something went wrong!");
        }
    }
    
    public function saveSellerDetails(Request $request){

        $record = Seller::where('admin_id',auth()->user()->id)->first();
        if(!$record){
            return CommonHelper::responseError("Seller Details Not Found");
        }

        $validator = Validator::make($request->all(),[
            'name' => 'required',
            'email' => 'email|required|unique:admins,email,'.auth()->user()->id,

            'store_url' => 'required',
            'store_name' => 'required',

            'store_logo' => ($record->store_logo == "")?'required|':''.'mimes:jpeg,jpg,png,gif,pdf',
            'national_id_card' => ($record->national_id_card == "")?'required|':''.'mimes:jpeg,jpg,png,gif,pdf',
            'address_proof' => ($record->address_proof == "")?'required|':''.'mimes:jpeg,jpg,png,gif,pdf',

            'street' => 'required',
            'city_id' => 'required',
            'state' => 'required',
            'categories_ids' => 'required',
            'account_number' => 'required',
            'ifsc_code' => 'required',
            'bank_name' => 'required',
            'account_name' => 'required',
            'latitude' => 'required',
            'longitude' => 'required',
            'place_name' => 'required',
            'formatted_address' => 'required',
            'store_description' => 'required'
        ],[
            'email.unique' => 'The :attribute has already been taken.',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // check if email is already taken by another seller
        $checkEmail = Seller::where('email', $request->email)->where('id', '!=', $record->id)->first();
        if($checkEmail){
            return CommonHelper::responseError("Email already taken by another seller");
        }

        // check if mobile is already taken by another seller
        $checkMobile = Seller::where('mobile', $request->mobile)->where('id', '!=', $record->id)->first();
        if($checkMobile){
            return CommonHelper::responseError("Mobile already taken by another seller");
        }

        $record->name = $request->name;
        $record->email = $request->email;
        $record->mobile = $request->mobile;
        $record->store_url = $request->store_url;
        $record->store_name = $request->store_name;
        $record->street = $request->street;
        $record->pincode_id = ($request->pincode_id)??0;
        $record->city_id = $request->city_id;
        $record->state = $request->state;
        $record->categories = $request->categories_ids;
        $record->bank_account_number = $request->account_number;
        $record->bank_ifsc_code = $request->ifsc_code;
        $record->bank_name = $request->bank_name;
        $record->account_name = $request->account_name;
        $record->tax_name = $request->tax_name;
        $record->tax_number = $request->tax_number;
        $record->pan_number = $request->pan_number;
        $record->latitude = $request->latitude;
        $record->longitude = $request->longitude;
        $record->place_name = $request->place_name;
        $record->formatted_address = $request->formatted_address;
        $record->store_description = $request->store_description;

        if($record->status == Seller::$statusRegistered ){
            $record->require_products_approval = $request->require_products_approval ?? 0;
            $record->customer_privacy = $request->customer_privacy ?? 0;
            $record->view_order_otp = $request->view_order_otp ?? 0;
            $record->assign_delivery_boy = $request->assign_delivery_boy ?? 0;
            $record->change_order_status_delivered = $request->change_order_status_delivered ?? 0;
        }

        if($request->hasFile('store_logo')){
            $file = $request->file('store_logo');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
            $record->logo = $image;
        }

        if($request->hasFile('national_id_card')){
            $file = $request->file('national_id_card');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $image = Storage::disk('public')->putFileAs('sellers', $file, $fileName);
            $record->national_identity_card = $image;
        }

        if($request->hasFile('address_proof')){
            $file = $request->file('address_proof');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $image = Storage::disk('public')->putFileAs('sellers', $file,$fileName);
            $record->address_proof = $image;
        }
        $record->save();

        if($record->status == Seller::$statusRegistered ){
            $categories_ids = explode(',',$request->categories_ids);
            foreach ($categories_ids as $key => $category_id){
                $commission = new SellerCommission();
                $commission->seller_id = $record->id;
                $commission->category_id = $category_id;
                $commission->save();
            }
        }
        if($record->status == Seller::$statusRegistered ) {
            return CommonHelper::responseSuccess("Your Request send to admin and will approve soon. Thank You!");
        }else{
            return CommonHelper::responseSuccess("Your updated successfully. Thank You!");
        }
    }


    /*Delivery Boy*/
    public function deliveryBoyMobileLogin(Request $request){
        $requestData = $request->all();
        $validator = Validator::make($requestData,[
            'mobile' => 'required|string',
            'fcm_token' => 'nullable|string',
            'platform' => 'nullable|string',
            'device_id' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Find delivery boy by mobile number
        $deliveryBoy = DeliveryBoy::with(['admin', 'city'])->where('mobile', $request->mobile)->first();
        
        if(!$deliveryBoy || !$deliveryBoy->admin){
            return CommonHelper::responseError('Delivery boy not found with this mobile number!');
        }

        $user = $deliveryBoy->admin;

        // Check if system is activated
        if(\App\Models\Setting::get_value('purchase_code')==''){
            return CommonHelper::responseError('System is not activated yet, Please Contact to Administrator!');
        }

        // Check delivery boy status
        if($deliveryBoy->status == DeliveryBoy::$statusRegistered){
            return CommonHelper::responseError("Your request under review, you will get notification after get approval!");
        }

        if($deliveryBoy->status == DeliveryBoy::$statusRejected){
            $data["status"] = $deliveryBoy->status;
            $data["remark"] = $deliveryBoy->remark ?? "";
            return CommonHelper::responseErrorWithData("Your request rejected, Please Contact to Administrator for approval!", $data);
        }

        if($deliveryBoy->status == DeliveryBoy::$statusDeactivated){
            $data["status"] = $deliveryBoy->status;
            $data["remark"] = $deliveryBoy->remark ?? "";
            return CommonHelper::responseErrorWithData("Your Account is Deactivated, Please Contact to Administrator for activate!", $data);
        }

        if($deliveryBoy->status == DeliveryBoy::$statusRemoved){
            return CommonHelper::responseError("Your Account is Removed, Please Contact to Administrator!");
        }

        // ============================================================
        // SINGLE DEVICE LOGIN: Logout from all other devices
        // ============================================================
        // Delete all existing tokens for this delivery boy
        // This ensures the user is logged out from all other devices
        UserToken::where('user_id', $deliveryBoy->id)
                 ->where('type', 'delivery_boy')
                 ->delete();

        // Revoke all existing API tokens for this user
        DB::table('oauth_access_tokens')
            ->where('user_id', $user->id)
            ->update(['revoked' => true]);

        // Generate new token for this device
        $tokenResult = $user->createToken('delivery_boy_token');
        $token = $tokenResult->accessToken;

        // Update last login (if column exists)
        if (Schema::hasColumn('admins', 'last_login')) {
            $user->last_login = Carbon::now();
            $user->save();
        }

        // Handle FCM token for push notifications
        // Create new token for this device only
        if(isset($request->fcm_token) && $request->fcm_token) {
            $deviceId = $request->device_id ?? md5($request->fcm_token . time());
            
            UserToken::create([
                'user_id' => $deliveryBoy->id,
                'type' => 'delivery_boy',
                'fcm_token' => $request->fcm_token,
                'platform' => $request->platform ?? 'android',
                'device_id' => $deviceId,
                'last_used_at' => now()
            ]);
        }

        // Prepare response data
        $data = array();
        $data['id'] = $user->id;
        $data['name'] = $user->username;
        $data['email'] = $user->email;
        $data['role_id'] = $user->role_id;
        $data['delivery_boy_id'] = $deliveryBoy->id;
        $data['delivery_boy_name'] = $deliveryBoy->name;
        $data['delivery_boy_mobile'] = $deliveryBoy->mobile;
        $data['delivery_boy_dob'] = $deliveryBoy->dob;
        $data['delivery_boy_father_name'] = $deliveryBoy->father_name;
        $data['delivery_boy_gender'] = $deliveryBoy->gender;
        $data['delivery_boy_job_type'] = $deliveryBoy->job_type;
        $data['delivery_boy_vehicle_type'] = $deliveryBoy->vehicle_type;
        $data['delivery_boy_shift'] = $deliveryBoy->shift;
        
        // Document URLs
        $data['delivery_boy_driving_license_url'] = $deliveryBoy->driving_license_url ?? '';
        $data['delivery_boy_national_identity_card_url'] = $deliveryBoy->national_identity_card_url ?? '';
        $data['delivery_boy_selfie_url'] = $deliveryBoy->selfie_url ?? '';
        $data['delivery_boy_pan_card_url'] = $deliveryBoy->pan_card_url ?? '';
        $data['delivery_boy_vehicle_rc_url'] = $deliveryBoy->vehicle_rc_url ?? '';
        
        $data['token'] = $token;
        $data['token_type'] = 'Bearer';

        return CommonHelper::responseWithData($data, "Login successful!");
    }

    public function deliveryBoyRegister(Request $request){

        $requestData = $request->all();
        $validator = Validator::make($requestData,[
            'name' => 'required',
            'email' => 'email|required|unique:admins',
            //'email' => 'required|unique:users,email,'.$user->id.',id,deleted_at,NULL',
            'mobile' => 'required',
            'dob' => 'required',
            'password' => 'nullable|min:6|same:confirm_password',
            'city_id' => 'required',
            'father_name' => 'nullable',
            'gender' => 'nullable',
            'job_type' => 'nullable',
            'vehicle_type' => 'nullable',
            'shift' => 'nullable',
            'bonus_type' => 'nullable',
            'bonus_percentage' => $request->bonus_type == 1 ? 'nullable' : '',
            'driving_license' => 'nullable|mimes:jpeg,jpg,png,gif,pdf',
            'national_identity_card' => 'nullable|mimes:jpeg,jpg,png,gif,pdf',
            'selfie' => 'nullable|mimes:jpeg,jpg,png,gif,pdf',
            'pan_card' => 'nullable|mimes:jpeg,jpg,png,gif,pdf',
            'vehicle_rc' => 'nullable|mimes:jpeg,jpg,png,gif,pdf',
            'account_name' => 'nullable',
            'account_number' => 'nullable',
            'ifsc_code' => 'nullable',
            'aadhar_verified_details' => 'nullable|json',
            'pan_card_verified_details' => 'nullable|json',
            'dl_verified_details' => 'nullable|json',
            'rc_verified_details' => 'nullable|json',
        ],[
            'email.unique' => 'The :attribute has already been taken.',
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
            $data['role_id'] = Role::$roleDeliveryBoy;
            $data['created_by'] = 0;
            $admin = Admin::create($data);

            //Create Delivery Boy
            /*$deliveryBoyData = array();
            $deliveryBoyData['admin_id'] = $admin->id;
            $deliveryBoyData['name'] = $request->username;
            $deliveryBoyData['mobile'] = $request->mobile;
            $deliveryBoyData['address'] = '';
            $deliveryBoyData['bonus'] = 0;
            $deliveryBoyData['status'] = DeliveryBoy::$statusRegistered;
            $deliveryBoyData['city_id'] = 0;
            $deliveryBoy = DeliveryBoy::insert($deliveryBoyData);*/



            $deliveryBoy = new DeliveryBoy();
            $deliveryBoy->city_id = $request->city_id;
            $deliveryBoy->admin_id = $admin->id;
            $deliveryBoy->name = $request->name;
            $deliveryBoy->mobile = $request->mobile;
            $deliveryBoy->address = '';
            $deliveryBoy->dob = $request->dob;
            $deliveryBoy->father_name = $request->father_name;
            $deliveryBoy->gender = $request->gender;
            $deliveryBoy->job_type = $request->job_type;
            $deliveryBoy->vehicle_type = $request->vehicle_type;
            $deliveryBoy->shift = $request->shift;
            $deliveryBoy->bonus_type = $request->bonus_type;
            $deliveryBoy->bonus_percentage =  $request->bonus_percentage ?? 0;
            $deliveryBoy->account_name = $request->account_name;
            $deliveryBoy->bank_account_number = $request->account_number;
            $deliveryBoy->ifsc_code = $request->ifsc_code;
           
            $deliveryBoy->status = DeliveryBoy::$statusRegistered;

            $driving_license = '';
            if($request->hasFile('driving_license')){
                $file = $request->file('driving_license');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $driving_license = Storage::disk('public')
                    ->putFileAs('delivery_boy/driving_license', $file,$fileName);
            }
            $deliveryBoy->driving_license = $driving_license;
            $national_identity_card = '';
            if($request->hasFile('national_identity_card')){
                $file = $request->file('national_identity_card');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $national_identity_card = Storage::disk('public')
                    ->putFileAs('delivery_boy/national_identity_card', $file, $fileName);
            }
            $deliveryBoy->national_identity_card = $national_identity_card;

            // Handle selfie upload
            $selfie = '';
            if($request->hasFile('selfie')){
                $file = $request->file('selfie');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $selfie = Storage::disk('public')
                    ->putFileAs('delivery_boy/selfie', $file, $fileName);
            }
            $deliveryBoy->selfie = $selfie;

            // Handle pan card upload
            $pan_card = '';
            if($request->hasFile('pan_card')){
                $file = $request->file('pan_card');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $pan_card = Storage::disk('public')
                    ->putFileAs('delivery_boy/pan_card', $file, $fileName);
            }
            $deliveryBoy->pan_card = $pan_card;

            // Handle vehicle RC upload
            $vehicle_rc = '';
            if($request->hasFile('vehicle_rc')){
                $file = $request->file('vehicle_rc');
                $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
                $vehicle_rc = Storage::disk('public')
                    ->putFileAs('delivery_boy/vehicle_rc', $file, $fileName);
            }
            $deliveryBoy->vehicle_rc = $vehicle_rc;

            // Handle verification details (JSON format)
            if ($request->has('aadhar_verified_details')) {
                $deliveryBoy->aadhar_verified_details = $request->aadhar_verified_details;
            }
            
            if ($request->has('pan_card_verified_details')) {
                $deliveryBoy->pan_card_verified_details = $request->pan_card_verified_details;
            }
            
            if ($request->has('dl_verified_details')) {
                $deliveryBoy->dl_verified_details = $request->dl_verified_details;
            }
            
            if ($request->has('rc_verified_details')) {
                $deliveryBoy->rc_verified_details = $request->rc_verified_details;
            }

            $deliveryBoy->save();


            /*$app_name = Setting::get_value('app_name');
            $status = Seller::$Registered;
            $subject = "Your Account is ".$status." Successful! on ".$app_name;
            $data['type'] = "delivery_boy_status";
            $data['status_name'] = $status;
            $data['status'] = Seller::$statusRegistered;
            $data['subject'] = $subject;
            $data['delivery_boy'] = $deliveryBoy;
            CommonHelper::sendMail($request->email, $subject ,$data);*/



            try {
                CommonHelper::sendMailAdminStatus( "delivery_boy", $deliveryBoy, $deliveryBoy->status, $request->email);
            }catch ( \Exception $e){
                Log::error("Register delivery_boy status send mail error",[$e->getMessage()] );
            }

            DB::commit();
            return CommonHelper::responseSuccess("Delivery Boy Registration Successful!");

        }catch (\Exception $e){
            Log::info("Delivery Boy Register Error : ",[$e->getMessage()]);
            DB::rollBack();
            return CommonHelper::responseError("Something went wrong!");
        }
    }
    public function saveDeliveryBoyDetails(Request $request){

        $deliveryBoy = DeliveryBoy::where('admin_id',auth()->user()->id)->first();

        if(!$deliveryBoy){
            return CommonHelper::responseError("No Delivery boy details found!");
        }

        $validator = Validator::make($request->all(),[
            'name' => 'required',
            'mobile' => 'required',
            'dob' => 'required',
            'driving_license' => ($deliveryBoy->driving_license == "")?'nullable|':''.'mimes:jpeg,jpg,png,gif,pdf',
            'national_identity_card' => ($deliveryBoy->national_identity_card == "")?'nullable|':''.'mimes:jpeg,jpg,png,gif,pdf',
            'ifsc_code' => 'required',
            'bank_name' => 'required',
            'bank_account_number' => 'required',
            'account_name' => 'required',
            'city_id' => 'required',
            'address' => 'required',
            'aadhar_verified_details' => 'nullable|json',
            'pan_card_verified_details' => 'nullable|json',
            'dl_verified_details' => 'nullable|json',
            'rc_verified_details' => 'nullable|json',
        ],[
            'email.unique' => 'The :attribute has already been taken.',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $deliveryBoy->name = $request->name;
        $deliveryBoy->mobile = $request->mobile;
        $deliveryBoy->dob = $request->dob;
        $deliveryBoy->city_id = $request->city_id;
        $driving_license = '';
        if($request->hasFile('driving_license')){
            $file = $request->file('driving_license');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $driving_license = Storage::disk('public')
                ->putFileAs('delivery_boy/driving_license', $file,$fileName);
        }
        $deliveryBoy->driving_license = $driving_license;
        $national_identity_card = '';
        if($request->hasFile('national_identity_card')){
            $file = $request->file('national_identity_card');
            $fileName = time().'_'.rand(1111,99999).'.'.$file->getClientOriginalExtension();
            $national_identity_card = Storage::disk('public')
                ->putFileAs('delivery_boy/national_identity_card', $file, $fileName);
        }
        $deliveryBoy->national_identity_card = $national_identity_card;
        $deliveryBoy->ifsc_code = $request->ifsc_code;
        $deliveryBoy->bank_name = $request->bank_name;
        $deliveryBoy->bank_account_number = $request->bank_account_number;
        $deliveryBoy->account_name = $request->account_name;
        $deliveryBoy->address = $request->address;
        $deliveryBoy->other_payment_information = $request->other_payment_information;
        
        // Handle verification details (JSON format)
        if ($request->has('aadhar_verified_details')) {
            $deliveryBoy->aadhar_verified_details = $request->aadhar_verified_details;
        }
        
        if ($request->has('pan_card_verified_details')) {
            $deliveryBoy->pan_card_verified_details = $request->pan_card_verified_details;
        }
        
        if ($request->has('dl_verified_details')) {
            $deliveryBoy->dl_verified_details = $request->dl_verified_details;
        }
        
        if ($request->has('rc_verified_details')) {
            $deliveryBoy->rc_verified_details = $request->rc_verified_details;
        }
        
        $deliveryBoy->save();

        if($deliveryBoy->status == DeliveryBoy::$statusRegistered ) {
            return CommonHelper::responseSuccess("Your Request send to admin and will approve soon. Thank You!");
        }else{
            return CommonHelper::responseSuccess("Your updated successfully. Thank You!");
        }
    }

    public function validateLogin(){
        //check login
        $login = validateLogin();
        if(isset($login['is_login']) && $login['is_login']==true){
            return CommonHelper::responseSuccess("Success");
        }
        return CommonHelper::responseError("Success");
    }

    /**
     * Calculate commission based on distance from Jamshedpur
     * @param float $latitude
     * @param float $longitude
     * @return int
     */
    private function calculateCommissionBasedOnLocation($latitude, $longitude)
    {
        // Fixed commission of 5% for all locations
        return 5;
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
        // Cast all parameters to float to ensure proper arithmetic operations
        $lat1 = (float) $lat1;
        $lon1 = (float) $lon1;
        $lat2 = (float) $lat2;
        $lon2 = (float) $lon2;
        
        $R = 6371; // Radius of the Earth in kilometers
        $dLat = $this->deg2rad($lat2 - $lat1);
        $dLon = $this->deg2rad($lon2 - $lon1);
        $a = 
            sin($dLat/2) * sin($dLat/2) +
            cos($this->deg2rad($lat1)) * cos($this->deg2rad($lat2)) * 
            sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $R * $c; // Distance in kilometers
        return $distance;
    }
    
    /**
     * Convert degrees to radians
     * @param float $deg
     * @return float
     */
    private function deg2rad($deg)
    {
        return $deg * (M_PI/180);
    }
}
