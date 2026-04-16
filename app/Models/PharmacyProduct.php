<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PharmacyProduct extends Model
{
    use HasFactory,SoftDeletes;
    
    protected $hidden    = ['deleted_at', 'created_at', 'updated_at'];
    
    protected $casts = [
        'product_img' => 'array'
    ];
    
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
}
