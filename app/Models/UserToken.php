<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserToken extends Model
{
    use HasFactory;

    public $timestamps = true; // Enable timestamps for tracking
    protected $fillable = ['user_id','type','fcm_token','platform','device_id','last_used_at'];
    
    protected $casts = [
        'last_used_at' => 'datetime',
    ];
}
