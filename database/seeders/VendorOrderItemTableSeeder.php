<?php
namespace Database\Seeders;

use App\Models\VendorOrderItem;
use Illuminate\Database\Seeder;

class VendorOrderItemTableSeeder extends Seeder
{
    public array $vendorOrderItems = [
        [
            'vendor_order_id' => 1,
            'vendor_id'          => 97,
            'product_id'           => 6,
            'quantity'               => 1,
            'unit_price'             => 200.00,
            'discounted_price'       => 00.00,
            'item_total'             => 200.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],
        [
            'vendor_order_id'  => 1,
            'vendor_id'          => 97,
            'product_id'           => 7,
            'quantity'               => 1,
            'unit_price'             => 200.00,
            'discounted_price'       => 00.00,
            'item_total'             => 200.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],
        [
            'vendor_order_id' => 2,
            'vendor_id'          => 99,
            'product_id'           => 17,
            'quantity'               => 1,
            'unit_price'             => 180.00,
            'discounted_price'       => 00.00,
            'item_total'             => 180.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],
        [
            'vendor_order_id'   => 2,
            'vendor_id'          => 99,
            'product_id'           => 17,
            'quantity'               => 1,
            'unit_price'             => 180.00,
            'discounted_price'       => 30.00,
            'item_total'             => 10.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],
        [
            'vendor_order_id'   => 3,
            'vendor_id'          => 100,
            'product_id'           => 16,
            'quantity'               => 5,
            'unit_price'             => 15.00,
            'discounted_price'       => 00.00,
            'item_total'             => 75.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],


        [
            'vendor_order_id'  => 4,
            'vendor_id'          => 97,
            'product_id'           => 10,
            'quantity'               => 2,
            'unit_price'             => 300.00,
            'discounted_price'       => 00.00,
            'item_total'             => 600.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],
        [
            'vendor_order_id' => 4,
            'vendor_id'          => 97,
            'product_id'           => 9,
            'quantity'               => 1,
            'unit_price'             => 300.00,
            'discounted_price'       => 30.00,
            'item_total'             => 270.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],
        [
            'vendor_order_id'  => 5,
            'vendor_id'          => 97,
            'product_id'           => 8,
            'quantity'               => 1,
            'unit_price'             => 300.00,
            'discounted_price'       => 00.00,
            'item_total'             => 300.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],
        [
            'vendor_order_id'   => 5,
            'vendor_id'          => 97,
            'product_id'           => 7,
            'quantity'               => 1,
            'unit_price'             => 200.00,
            'discounted_price'       => 75.00,
            'item_total'             => 125.00,
            'options'                => '[]',
            'options_total'          => 0,
        ],


        

    ];

    public function run()
    {
        if (env('DEMO_MODE')) {
            foreach ($this->vendorOrderItems as $vendorOrderItem) {
                VendorOrderItem::insert([
                    'vendor_order_id'               => $vendorOrderItem['vendor_order_id'],
                    'vendor_id'          => $vendorOrderItem['vendor_id'],
                    'product_id'           => $vendorOrderItem['product_id'],
                    'quantity'               => $vendorOrderItem['quantity'],
                    'unit_price'             => $vendorOrderItem['unit_price'],
                    'discounted_price'       => $vendorOrderItem['discounted_price'],
                    'item_total'             => $vendorOrderItem['item_total'],
                    'options'                => $vendorOrderItem['options'],
                    'instructions'           => Null,
                    'options_total'          => $vendorOrderItem['options_total'],
                    'created_at'             => now(),
                    'updated_at'             => now(),
                ]);
            }
        }
    }
}
