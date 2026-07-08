<?php

namespace App\Http\Resources\v2;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v2\VendorResource;
use App\Http\Resources\v1\OrderItemsResource;
use App\Http\Resources\v1\UserResource;
use App\Http\Resources\v1\RestaurantResource;

class OrderApiResource extends JsonResource
{
    public function toArray($request)
    {
         $vendorUser = $this->vendor;
        $vendorName = $vendorUser ? $vendorUser->name : null;
        $vendorType = $this->vendor_type ?: ($this->restaurant_id ? 'restaurant' : null);
        $vendorStore = $this->getVendorStore($vendorUser, $this->vendor_type);
        // dd($vendorStore);
        return [
            'id'               => $this->id,
            'order_code'       => $this->order_code,
            'user_id'          => (int)$this->user_id,
            'total'            => $this->total,
            'sub_total'        => $this->sub_total,
            'delivery_charge'  => $this->delivery_charge,
            'platform'         => $this->platform,
            'device_id'        => $this->device_id,
            'ip'               => $this->ip,
            'status'           => (int)$this->status,
            'order_type'       => (int)$this->order_type,
            'order_type_name'  => $this->getOrderType,
            'status_name'      => trans('order_status.' . $this->status),
            'payment_status'   => (int)$this->payment_status,
            'payment_method'   => (int)$this->payment_method,
            'payment_method_name' => trans('payment_method.' . $this->payment_method),
            'paid_amount'      => $this->paid_amount,
            'address'          => orderAddress($this->address),
            'invoice_id'       => $this->invoice_id,
            'delivery_boy_id'  => (int)$this->delivery_boy_id,
            // Old field (backward compatibility)
            // 'restaurant_id'    => (int)$this->restaurant_id,
            // New unified fields
            'vendor_type'      => $vendorType,
            'vendor_id'        => (int)$this->vendor_id,
            'vendor_name'      => $vendorName,
            'product_received' => (int)$this->product_received,
            'mobile'           => $this->mobile,
            'lat'              => $this->lat,
            'long'             => $this->long,
            'misc'             => $this->misc,
            'created_at'       => $this->created_at->format('d M Y, h:i A'),
            'updated_at'       => $this->updated_at->format('d M Y, h:i A'),
            'time_format'      => $this->created_at->diffForHumans(),
            'date'             => Carbon::parse($this->created_at)->format('d M Y'),
            'items'            => OrderItemsResource::collection($this->whenLoaded('items')),
            'customer'         =>  new UserResource($this->whenLoaded('user')),
            // Vendor store data (like login v2)
            'vendor'           => $vendorStore ? new VendorResource($vendorStore) : null,
            // Backward compatibility (keep if needed)
            // 'restaurant'       => $this->restaurant ? new RestaurantResource($this->restaurant) : null,
            'deliveryBoy'      => $this->whenLoaded('delivery')  ? new UserResource($this->delivery) : null,
        ];
    }

    /**
     * Get the actual vendor store model based on vendor_type and the vendor user.
     *
     * @param \App\Models\User|null $vendorUser
     * @param string|null $vendorType
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    private function getVendorStore($vendorUser, $vendorType)
    {
        if (!$vendorUser) {
            return null;
        }

        // Map vendor_type to relation name on the User model
        $typeMap = [
            'food'       => 'restaurant',
            'restaurant' => 'restaurant',
            'pharmacy'   => 'pharmacy',
            'florist'    => 'florist',
            'grocery'    => 'grocery',
        ];

        $relation = $typeMap[$vendorType] ?? null;

        if ($relation && method_exists($vendorUser, $relation)) {
            return $vendorUser->$relation; 
        }

        return null;
    }
}