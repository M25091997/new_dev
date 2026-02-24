<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Seller extends Model
{
    use HasFactory, SoftDeletes;
    protected $hidden = [];
    //protected $appends = ['logo_url'];
    protected $appends = ['logo_url','national_identity_card_url','address_proof_url','categories_array','profile_image_url','pan_card_url','fssai_certificate_url','bank_verification_details_array','trademark_file_url'];
    
    protected $fillable = [
        'admin_id',
        'name',
        'store_name',
        'slug',
        'email',
        'mobile',
        'balance',
        'store_url',
        'logo',
        'store_description',
        'street',
        'pincode_id',
        'city_id',
        'state',
        'categories',
        'account_number',
        'bank_ifsc_code',
        'account_name',
        'bank_name',
        'commission',
        'status',
        'average_rating',
        'total_ratings',
        'require_products_approval',
        'fcm_id',
        'national_identity_card',
        'address_proof',
        'pan_number',
        'tax_name',
        'tax_number',
        'customer_privacy',
        'latitude',
        'longitude',
        'place_name',
        'formatted_address',
        'forgot_password_code',
        'view_order_otp',
        'assign_delivery_boy',
        'seller_type',
        'trademark_file',
        'store_opening_days',
        'store_opening_time',
        'store_closing_time',
    ];

    protected $casts = [
        'store_opening_days' => 'array',
    ];

    public static $statusRegistered = 0;
    public static $statusActive = 1;
    public static $statusRejected = 2;
    public static $statusDeactivated = 3;
    public static $statusRemoved = 7;
    public static $statusStoreOff = 10;

    public static $Registered = "Registered";
    public static $Active = "Active";
    public static $Rejected = "Rejected";
    public static $Deactivated = "Deactivated";
    public static $Removed = "Removed";
    public static $StoreOff = "Store Off";



    public function getLogoUrlAttribute(){
        if($this->logo){
            $logo_url = asset('storage/'.$this->logo);
            return $logo_url;
        }
        return $this->logo;
    }

    public function getNationalIdentityCardUrlAttribute(){
        if($this->national_identity_card){
            $national_identity_card_url = asset('storage/'.$this->national_identity_card);
            return $national_identity_card_url;
        }
        return $this->national_identity_card;
    }

    public function getProfileImageUrlAttribute(){
        if($this->profile_image){
            $profile_image_url = asset('storage/'.$this->profile_image);
            return $profile_image_url;
        }
        return $this->profile_image;
    }

    public function getAddressProofUrlAttribute(){
        if($this->address_proof){
            $address_proof_url = asset('storage/'.$this->address_proof);
            return $address_proof_url;
        }
        return $this->address_proof;
    }

    public function getPanCardUrlAttribute(){
        if($this->pan_card){
            $pan_card_url = asset('storage/'.$this->pan_card);
            return $pan_card_url;
        }
        return $this->pan_card;
    }

    public function getFssaiCertificateUrlAttribute(){
        if($this->fssai_certificate){
            $fssai_certificate_url = asset('storage/'.$this->fssai_certificate);
            return $fssai_certificate_url;
        }
        return $this->fssai_certificate;
    }

    public function admin(){    
        return $this->belongsTo(Admin::class,'admin_id','id');
    }

        // public function categories()
        // {
        //     return $this->belongsToMany(Category::class, 'sellers', 'id', 'categories');
        //     //return $this->hasMany(Category::class, 'id', 'categories');
        // }

    public function city(){
        return $this->belongsTo(City::class,'city_id','id');
    }
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'sellers', 'id', 'categories');
    }
    public function getCategoriesArrayAttribute()
    {
        $categoriesArray = is_string($this->categories) ? explode(',', $this->categories): [];
        $categoriesCollection = collect($categoriesArray); 
        $categoryNames = Category::whereIn('id', $categoriesCollection)->pluck('name')->toArray();
        $commaSeparatedNames = implode(', ', $categoryNames);
        return $commaSeparatedNames;
    }

    public function getBankVerificationDetailsArrayAttribute()
    {
        if ($this->bank_verification_details) {
            return json_decode($this->bank_verification_details, true);
        }
        return null;
    }

    public function getTrademarkFileUrlAttribute(){
        if($this->trademark_file){
            $trademark_file_url = asset('storage/'.$this->trademark_file);
            return $trademark_file_url;
        }
        return $this->trademark_file;
    }
}
