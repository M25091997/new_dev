<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Color extends Model
{
    protected $fillable = [
        'name',
        'color_code',
        'status'
    ];

    protected $hidden = [
        'created_at',
        'updated_at'
    ];
} 