<?php

namespace Database\Seeders;

use App\Models\VendorOrderHistory;
use Illuminate\Database\Seeder;

class VendorOrderHistoryTableSeeder extends Seeder
{
    public array $vendorOrderHistories = [
        [
            'vendor_order_id'        => 1,
            'previous_status' => null,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 1,
            'previous_status' => 5,
            'current_status'  => 14,
        ],
        [
            'vendor_order_id'        => 1,
            'previous_status' => 14,
            'current_status'  => 15,
        ],
        [
            'vendor_order_id'        => 1,
            'previous_status' => 15,
            'current_status'  => 17,
        ],
        [
            'vendor_order_id'        => 1,
            'previous_status' => 17,
            'current_status'  => 20,
        ],


        [
            'vendor_order_id'        => 2,
            'previous_status' => null,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 2,
            'previous_status' => 5,
            'current_status'  => 14,
        ],
        [
            'vendor_order_id'        => 2,
            'previous_status' => 14,
            'current_status'  => 15,
        ],
        [
            'vendor_order_id'        => 2,
            'previous_status' => 15,
            'current_status'  => 17,
        ],
        [
            'vendor_order_id'        => 2,
            'previous_status' => 17,
            'current_status'  => 20,
        ],


        [
            'vendor_order_id'        => 3,
            'previous_status' => NULL,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 4,
            'previous_status' => NULL,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 3,
            'previous_status' => 5,
            'current_status'  => 12,
        ],
        [
            'vendor_order_id'        => 4,
            'previous_status' => 5,
            'current_status'  => 14,
        ],
        [
            'vendor_order_id'        => 4,
            'previous_status' => 14,
            'current_status'  => 15,
        ],


        [
            'vendor_order_id'        => 4,
            'previous_status' => 15,
            'current_status'  => 17,
        ],
        [
            'vendor_order_id'        => 4,
            'previous_status' => 17,
            'current_status'  => 20,
        ],
        [
            'vendor_order_id'        => 5,
            'previous_status' => NULL,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 6,
            'previous_status' => NULL,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 6,
            'previous_status' => 5,
            'current_status'  => 14,
        ],


        [
            'vendor_order_id'        => 6,
            'previous_status' => 14,
            'current_status'  => 15,
        ],
        [
            'vendor_order_id'        => 6,
            'previous_status' => 15,
            'current_status'  => 17,
        ],
        [
            'vendor_order_id'        => 6,
            'previous_status' => 17,
            'current_status'  => 20,
        ],
        [
            'vendor_order_id'        => 7,
            'previous_status' => NULL,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 7,
            'previous_status' => 5,
            'current_status'  => 14,
        ],

        [
            'vendor_order_id'        => 8,
            'previous_status' => NULL,
            'current_status'  => 5,
        ],
        [
            'vendor_order_id'        => 9,
            'previous_status' => NULL,
            'current_status'  => 5,
        ],
 
    ];

    public function run()
    {
        if (env('DEMO_MODE')) {
            foreach ($this->vendorOrderHistories as $vendorOrderHistory) {
                VendorOrderHistory::insert([
                    'vendor_order_id'        => $vendorOrderHistory['vendor_order_id'],
                    'previous_status' => $vendorOrderHistory['previous_status'],
                    'current_status'  => $vendorOrderHistory['current_status'],
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        }
    }
}
