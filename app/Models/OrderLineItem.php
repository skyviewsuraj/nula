<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderLineItem extends Model
{
    protected $table    = 'order_line_items';
    protected $fillable = ['restaurant_id', 'order_id', 'product_id', 'quantity', 'unit_price', 'discounted_price', 'item_total', 'menu_item_variation_id', 'options','instructions', 'options_total','item_type', 'item_id'];
    protected $casts = [
        'restaurant_id' => 'int',
        'product_id' => 'int',
        'order_id' => 'int',
        'quantity' => 'int',
        'menu_item_variation_id' => 'int',
        'menu_item_id' => 'int',
        'options_total' => 'int',
        // 'item_type' => 'int',
        'item_id' => 'int',
    ];
    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class,'menu_item_id','id');
    }

    public function variation()
    {
        return $this->belongsTo(MenuItemVariation::class, 'menu_item_variation_id');
    }
    
    public function item()
    {
        return $this->morphTo();
    }
     public function getItemNameAttribute()
    {
        if ($this->item_type === 'menu_item' && $this->item) {
            return $this->item->name;
        } elseif ($this->item_type === 'product' && $this->item) {
            return $this->item->product_name;
        }
        return 'N/A';
    }

    // ✅ हेल्पर: item की इमेज
    public function getItemImageAttribute()
    {
        if ($this->item_type === 'menu_item' && $this->item) {
            return $this->item->image;
        } elseif ($this->item_type === 'product' && $this->item) {
            return $this->item->first_image;
        }
        return asset('backend/images/default/product.png');
    }
    public function getMenuItemAttribute()
    {
        return $this->item_type === 'menu_item' ? $this->item : null;
    }
}
