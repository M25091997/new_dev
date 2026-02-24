<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pattern extends Model
{
    protected $fillable = [
        'name',
        'status'
    ];

    protected $casts = [
        'status' => 'integer'
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_patterns');
    }
} 