<?php

namespace App\Http\Resources\v2;

use App\Models\Order;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v2\VendorResource;
use App\Http\Resources\v1\RestaurantResource; // keep if needed for backward compatibility

class MeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request $request
     *
     * @return array
     */
    public function toArray($request)
    {
        // Get the vendor store (Restaurant, Pharmacy, etc.) based on business_category
        $vendorStore = $this->getVendorStore();

        $roleName = $this->getrole->name;
        if ($roleName == 'Restaurant Owner') {
            $category = $this->business_category ?? 'Food';
            $categoryMap = [
                'Food'      => 'Restaurant Owner',
                'Restaurant'=> 'Restaurant Owner',
                'Pharmacy'  => 'Pharmacy Owner',
                'Florist'   => 'Florist Owner',
                'Grocery'   => 'Grocery Owner',
            ];
            $roleName = $categoryMap[$category] ?? 'Restaurant Owner';
        }

        return [
            'status' => 200,
            'data'   => [
                'id'                => $this->id,
                'email'             => $this->email,
                'username'          => $this->username,
                'phone'             => $this->phone,
                'address'           => $this->address,
                'name'              => $this->first_name . ' ' . $this->last_name,
                'status'            => (int)$this->status,
                'applied'           => (int)$this->applied,
                'totalOrders'       => auth()->user()->myrole == 4 ? $this->orderCount() : $this->orders()->count(),
                'totalReservations' => $this->reservations()->count(),
                'image'             => $this->image,
                'myrole'            => $roleName,
                "balance"           => currencyFormat($this->balance->balance),
                'deposit_amount'    => isset($this->deposit->deposit_amount) ? currencyFormat($this->deposit->deposit_amount) : '',
                'limit_amount'      => isset($this->deposit->limit_amount) ? currencyFormat($this->deposit->limit_amount) : '',
                'mystatus'          => $this->mystatus,
                // NEW: vendor data (like login v2)
                'vendor'            => $vendorStore ? new VendorResource($vendorStore) : null,
                // Backward compatibility: keep 'restaurant' if needed; set to null for non-restaurant vendors
                // 'restaurant'        => $this->restaurant ? new RestaurantResource($this->restaurant) : null,
            ],
        ];
    }

    /**
     * Get the vendor store model based on the user's business_category.
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    private function getVendorStore()
    {
        $category = $this->business_category ?? 'Food';

        switch ($category) {
            case 'Food':
            case 'Restaurant':
                return $this->restaurant;
            case 'Pharmacy':
                return $this->pharmacy;
            case 'Florist':
                return $this->florist;
            case 'Grocery':
                return $this->grocery;
            default:
                return null;
        }
    }

    private function orderCount()
    {
        return Order::where('delivery_boy_id', $this->id)->count();
    }
}