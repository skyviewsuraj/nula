<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\UserRole;

class VendorOrder extends Model
{
    use HasFactory;
     protected $fillable = [
        'vendor_id',
        'user_id',
        'business_category',
        'total',
        'sub_total',
        'delivery_charge',
        'status',
        'payment_status',
        'paid_amount',
        'address',
        'payment_method',
        'mobile',
        'lat',
        'long',
        'misc',
        'invoice_id',
        'order_type'
    ];
    protected $casts = [
        'status' => 'int',
        'order_type' => 'int',
        'payment_status' => 'int',
        'product_received' => 'int',
        'payment_method' => 'int',
        'user_id' => 'int',
        'vendor_id' => 'int',
        'delivery_boy_id' => 'int',
    ];

    public function items()
    {
        return $this->hasMany(VendorOrderItem::class);
    }

     public function user()
    {
        return $this->belongsTo(User::class)->with('media','roles');
    }

    public function delivery()
    {
        return $this->belongsTo(User::class, 'delivery_boy_id', 'id')->with('media','roles');
    }

    public function discount()
    {
        return $this->hasOne(Discount::class,'vendor_order_id','id');
    }

    public function getOrderCodeAttribute()
    {
        return json_decode($this->misc)->order_code ?? 'ORD-000000';
    }

    public function getRemarksAttribute()
    {
        return json_decode($this->misc)->remarks;
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }
    public function scopeOrderowner($query)
    {
        $user = auth()->user();
        $roleID = $user->myrole ?? 0;

        if ($roleID != UserRole::ADMIN) {

            // Vendor (restaurant owner / pharmacy / grocery / florist)
            if ($roleID == UserRole::RESTAURANTOWNER) {

                $query->where('vendor_id', $user->id);

            } elseif ($roleID == UserRole::DELIVERYBOY) {

                $query->where('delivery_boy_id', $user->id);

            } else {

                // Customer
                $query->where('user_id', $user->id);
            }
        }
    }
    public function getStatusNameAttribute()
    {
        return trans('order_status.' . $this->status);
    }

    public function getGetOrderTypeNameAttribute()
    {
        return trans('orders_type.' . $this->order_type);
    }
}
