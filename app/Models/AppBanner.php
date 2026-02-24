<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppBanner extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'image',
        'type',
        'title',
        'link',
        'order',
        'status',
    ];

    protected $appends = ['image_url'];

    public const TYPE_CUSTOMER = 'customer';
    public const TYPE_DELIVERY_BOY = 'delivery_boy';
    public const TYPE_SELLER = 'seller';

    public static function typeOptions()
    {
        return [
            self::TYPE_CUSTOMER      => 'Customer App',
            self::TYPE_DELIVERY_BOY   => 'Delivery Boy App',
            self::TYPE_SELLER        => 'Seller App',
        ];
    }

    public function getImageUrlAttribute()
    {
        if (empty($this->image)) {
            return '';
        }
        return url('/storage/' . $this->image);
    }
}
