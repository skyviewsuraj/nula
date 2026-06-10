<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory,SoftDeletes;
    
    protected $hidden    = ['deleted_at', 'created_at', 'updated_at', 'counter'];
    
    protected $casts = [
        'product_img' => 'array'
    ];
    public function getFirstImageAttribute()
    {
        $images = $this->product_img; // already array

        if (is_array($images) && count($images)) {
            return $images[0]; // already full URL (accessor se aa raha hai)
        }

        return asset('backend/images/default/product.png');
    }
    public function getProductImgAttribute($value)
    {
        
        $images = json_decode($value, true);

        if (is_string($images)) {
            $images = json_decode($images, true);
        }
    
        if (!is_array($images)) {
            $images = [];
        }
        return array_map(function ($img) {
            return asset($img);
        }, $images);
    }
    public function getAllImagesAttribute()
    {
        return $this->product_img; 
    }
}
