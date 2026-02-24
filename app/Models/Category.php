<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasCompressedImage;

class Category extends Model
{
    use HasFactory, HasCompressedImage;
    protected $appends = ['image_url','banner_url','banner_mobile_url','has_child','has_active_child']; 
    protected $hidden = ['created_at','updated_at','deleted_at'];
    protected $fillable = [
        'name',
        'subtitle',
        'image',
        'banner',
        'banner_mobile',
        'status',
        'order',
        'row_order',
        'parent_id',
        'slug'
    ];

    public function getImageUrlAttribute(){
        return $this->convertToWebP('image', 85);
    }

    public function getBannerUrlAttribute(){
        return $this->convertToWebP('banner', 85);
    }

    public function getBannerMobileUrlAttribute(){
        return $this->convertToWebP('banner_mobile', 85);
    }

    public function parent(){
        return $this->hasOne(Category::class,'id','parent_id');
    }

    public function allParents() {
        return $this->parent()->with('allParents');
    }

    public function childs() {
        return $this->hasMany(Category::class,'parent_id','id');
    }

    public function allChilds() {
        return $this->childs()->with('allChilds');
    }

    public function activeChilds() {
        return $this->hasMany(Category::class,'parent_id','id')->where('status',1);
    }

    public function allActiveChilds() {
        return $this->activeChilds()->with('allActiveChilds');
    }

    public function catChilds() {
        return $this->hasMany(Category::class,'parent_id','id');
    }

    public function getHasChildAttribute(){
        $hasChild = false;
        if($this->catChilds->count() > 0){
            $hasChild = true;
        }
        unset($this->catChilds);
        return $hasChild;
    }

    public function catActiveChilds() {
        return $this->hasMany(Category::class,'parent_id','id')->where('status',1);
    }

  
    public function getHasActiveChildAttribute(){
        $hasChild = false;
        if($this->catActiveChilds->count() > 0){
            $hasChild = true;
            foreach ($this->catActiveChilds as $child) {
                $child->parent_name = $this->name; // Assuming you want to use the name of the parent as parent_name
            }
        }
       // unset($this->catActiveChilds);
        return $hasChild;
    }
}
