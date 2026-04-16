<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorOrderHistory extends Model
{
    use HasFactory;
    protected $fillable = ['vendor_order_id', 'previous_status', 'current_status'];
    protected $casts = [
        'previous_status' => 'int',
        'current_status' => 'int',
        'order_id' => 'int',
    ];
}
