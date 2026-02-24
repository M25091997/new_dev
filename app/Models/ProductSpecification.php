<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ProductsAttribute;
class ProductSpecification extends Model
{
    protected $fillable = [
        'product_id',
        'attribute_id',
        'value'
    ];

    /**
     * Get the product that owns the specification.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the attribute that owns the specification.
     */
    public function attribute()
    {
        return $this->belongsTo(ProductsAttribute::class, 'attribute_id');
    }
} 