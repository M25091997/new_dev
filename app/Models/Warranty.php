<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warranty extends Model
{
    use HasFactory;

    protected $fillable = [
        'value',
        'label',
        'status',
        'sort_order'
    ];

    protected $casts = [
        'status' => 'boolean'
    ];
}

