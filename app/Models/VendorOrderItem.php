<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorOrderItem extends Model
{
    use HasFactory;

    protected $fillable = ['vendor_id', 'vendor_order_id', 'product_id', 'quantity', 'unit_price', 'discounted_price', 'item_total',  'options','instructions', 'options_total'];
    protected $casts = [
        'vendor_id' => 'int',
        'product_id' => 'int',
        'vendor_order_id' => 'int',
        'quantity' => 'int',
        'options_total' => 'int',
    ];
    
    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function order()
    {
        return $this->belongsTo(VendorOrder::class);
    }
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

     public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id', 'id')->with('media','roles');
    }

    
}
