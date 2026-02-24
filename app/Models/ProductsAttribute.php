<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductsAttribute extends Model
{
    protected $table = 'products_attributes';
    protected $fillable = ['name', 'label', 'type', 'options', 'category_ids'];
    protected $casts = [
        'options' => 'array',
    ];

    public function productSpecification()
    {
        return $this->hasMany(ProductSpecification::class, 'attribute_id');
    }
}