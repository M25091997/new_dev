<?php

namespace App\Models;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasCompressedImage;
use App\Services\MeilisearchService;

class Product extends Model
{
    //use HasFactory,SoftDeletes;
    use HasFactory, HasCompressedImage;
    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'indicator',
        'manufacturer',
        'made_in',
        'return_status',
        'cancelable_status',
        'till_status',
        'description',
        'image',
        'seller_id',
        'is_approved',
        'brand_id',
        'return_days',
        'tax_id',
        'fssai_lic_no',
        'sku',
        'added_by',
        'self_life',
        'delivery_option',
        'warranty_id',
        'accessories_warranty_id',
        'warranty_description',
    ];

    protected $appends = ['image_url'];

    protected $hidden=['created_at','updated_at','deleted_at'];

    public function seller(){

        return $this->belongsTo(Seller::class,'seller_id','id');
    }

    public function tax(){
        return $this->belongsTo(Tax::class,'tax_id','id');
    }

    public function madeInCountry(){
        return $this->belongsTo(Country::class,'made_in','id');
    }

    public function category(){
        return $this->belongsTo(Category::class,'category_id','id');
    }

    public function variants(){

        return $this->hasMany(ProductVariant::class,'product_id','id');
    }

    public function images(){

        return $this->hasMany(ProductImages::class,'product_id','id')
            ->where('product_variant_id',0);
    }

    public function brand(){
        return $this->belongsTo(Brand::class,'brand_id','id');
    }

    public function addedBy(){
        return $this->belongsTo(Admin::class,'added_by','id');
    }


    public function getImageUrlAttribute()
    {
        return $this->convertToWebP('image', 85);
    }
    public function ratings()
    {
        return $this->hasMany(ProductRating::class, 'product_id');
    }
    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'product_tag');
    }

    public function specifications()
    {
        return $this->hasMany(ProductSpecification::class);
    }

    /**
     * Boot the model and register event listeners for Meilisearch
     */
    protected static function boot()
    {
        parent::boot();

        // Sync to Meilisearch on create/update
        static::saved(function ($product) {
            if (env('MEILISEARCH_ENABLED', false)) {
                // Only index if product is approved and active, and seller is active
                if ($product->is_approved == 1 && $product->status == 1) {
                    // Check if seller is active
                    $seller = $product->seller;
                    if ($seller && $seller->status == Seller::$statusActive) {
                        $meilisearch = app(MeilisearchService::class);
                        $meilisearch->indexProduct($product);
                    } else {
                        // If seller is not active, remove product from index
                        $meilisearch = app(MeilisearchService::class);
                        $meilisearch->deleteProduct($product->id);
                    }
                } else {
                    // If product is not approved or inactive, remove from index
                    $meilisearch = app(MeilisearchService::class);
                    $meilisearch->deleteProduct($product->id);
                }
            }
        });

        // Delete from Meilisearch on delete
        static::deleted(function ($product) {
            if (env('MEILISEARCH_ENABLED', false)) {
                $meilisearch = app(MeilisearchService::class);
                $meilisearch->deleteProduct($product->id);
            }
        });
    }
}
