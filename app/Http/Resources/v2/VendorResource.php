<?php
// app/Http/Resources/v2/VendorResource.php

namespace App\Http\Resources\v2;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;
use App\Http\Resources\v1\CuisineResource; // reuse v1 cuisine resource (or create v2 version)

class VendorResource extends JsonResource
{
    public function toArray($request)
    {
        $vendor = $this->resource;
        
        $data = [];
        // dd(($vendor instanceof \App\Models\Restaurant));
        if ($vendor instanceof \App\Models\Restaurant) {
            $data = $this->formatRestaurant($vendor);
        } elseif ($vendor instanceof \App\Models\Pharmacy) {
            $data = $this->formatPharmacy($vendor);
        } elseif ($vendor instanceof \App\Models\Florist) {
            $data = $this->formatFlorist($vendor);
        } elseif ($vendor instanceof \App\Models\Grocery) {
            $data = $this->formatGrocery($vendor);
        } elseif (method_exists($vendor, 'getVendorType')) {
            // Fallback for polymorphic Vendor model
            $data = $this->formatGeneric($vendor);
        } else {
            return [];
        }
        // dd($data);
        
        // Add vendor type for identification
        $data['vendor_type'] = $this->getVendorType($vendor);

        return $data;
    }

    private function getVendorType($vendor)
    {
        if ($vendor instanceof \App\Models\Restaurant) return 'restaurant';
        if ($vendor instanceof \App\Models\Pharmacy) return 'pharmacy';
        if ($vendor instanceof \App\Models\Florist) return 'florist';
        if ($vendor instanceof \App\Models\Grocery) return 'grocery';
        if (method_exists($vendor, 'vendor_type')) return $vendor->vendor_type;
        return 'unknown';
    }

    // ----- Formatters -----

    private function formatRestaurant($restaurant)
    {
        return [
            'id'                  => $restaurant->id,
            'name'                => $restaurant->name,
            'user_id'             => (int)$restaurant->user_id,
            'description'         => strip_tags($restaurant->description),
            'delivery_charge'     => setting('basic_delivery_charge'),
            'free_delivery_radius'=> setting('free_delivery_radius'),
            'charge_per_kilo'     => setting('charge_per_kilo'),
            'lat'                 => $restaurant->lat,
            'long'                => $restaurant->long,
            'opening_time'        => Carbon::parse($restaurant->opening_time)->format('h:i A'),
            'closing_time'        => Carbon::parse($restaurant->closing_time)->format('h:i A'),
            'address'             => $restaurant->address,
            'table_status'        => (int)$restaurant->table_status,
            'delivery_status'     => (int)$restaurant->delivery_status,
            'pickup_status'       => (int)$restaurant->pickup_status,
            'status'              => trans('restaurant_statuses.' . $restaurant->status),
            'current_status'      => trans('current_status.' . $restaurant->current_status),
            'created_at'          => $restaurant->created_at->format('d M Y, h:i A'),
            'updated_at'          => $restaurant->updated_at->format('d M Y, h:i A'),
            'image'               => $restaurant->image,
            'logo'                => $restaurant->logo,
            'cuisines'            => CuisineResource::collection($restaurant->cuisines),
        ];
    }

    private function formatPharmacy($pharmacy)
    {
        return [
            'id'                  => $pharmacy->id,
            'name'                => $pharmacy->name,
            'user_id'             => (int)$pharmacy->user_id,
            'description'         => strip_tags($pharmacy->description),
            'delivery_charge'     => setting('basic_delivery_charge'),
            'free_delivery_radius'=> setting('free_delivery_radius'),
            'charge_per_kilo'     => setting('charge_per_kilo'),
            'lat'                 => $pharmacy->lat,
            'long'                => $pharmacy->long,
            'opening_time'        => Carbon::parse($pharmacy->opening_time)->format('h:i A'),
            'closing_time'        => Carbon::parse($pharmacy->closing_time)->format('h:i A'),
            'address'             => $pharmacy->address,
            'delivery_status'     => (int)$pharmacy->delivery_status,
            'pickup_status'       => (int)$pharmacy->pickup_status,
            'status'              => trans('statuses.' . $pharmacy->status),
            'current_status'      => trans('current_status.' . $pharmacy->current_status),
            'created_at'          => $pharmacy->created_at->format('d M Y, h:i A'),
            'updated_at'          => $pharmacy->updated_at->format('d M Y, h:i A'),
            'image'               => $pharmacy->image,
            'logo'                => $pharmacy->logo,
            'license_number'      => $pharmacy->license_number ?? null,
            'has_delivery_boy'    => (bool)($pharmacy->has_delivery_boy ?? false),
        ];
    }

    private function formatFlorist($florist)
    {
        return [
            'id'                  => $florist->id,
            'name'                => $florist->name,
            'user_id'             => (int)$florist->user_id,
            'description'         => strip_tags($florist->description),
            'delivery_charge'     => setting('basic_delivery_charge'),
            'free_delivery_radius'=> setting('free_delivery_radius'),
            'charge_per_kilo'     => setting('charge_per_kilo'),
            'lat'                 => $florist->lat,
            'long'                => $florist->long,
            'opening_time'        => Carbon::parse($florist->opening_time)->format('h:i A'),
            'closing_time'        => Carbon::parse($florist->closing_time)->format('h:i A'),
            'address'             => $florist->address,
            'delivery_status'     => (int)$florist->delivery_status,
            'pickup_status'       => (int)$florist->pickup_status,
            'status'              => trans('statuses.' . $florist->status),
            'current_status'      => trans('current_status.' . $florist->current_status),
            'created_at'          => $florist->created_at->format('d M Y, h:i A'),
            'updated_at'          => $florist->updated_at->format('d M Y, h:i A'),
            'image'               => $florist->image,
            'logo'                => $florist->logo,
            'offers_bouquet_customization' => (bool)($florist->offers_bouquet_customization ?? false),
        ];
    }

    private function formatGrocery($grocery)
    {
        return [
            'id'                  => $grocery->id,
            'name'                => $grocery->name,
            'user_id'             => (int)$grocery->user_id,
            'description'         => strip_tags($grocery->description),
            'delivery_charge'     => setting('basic_delivery_charge'),
            'free_delivery_radius'=> setting('free_delivery_radius'),
            'charge_per_kilo'     => setting('charge_per_kilo'),
            'lat'                 => $grocery->lat,
            'long'                => $grocery->long,
            'opening_time'        => Carbon::parse($grocery->opening_time)->format('h:i A'),
            'closing_time'        => Carbon::parse($grocery->closing_time)->format('h:i A'),
            'address'             => $grocery->address,
            'delivery_status'     => (int)$grocery->delivery_status,
            'pickup_status'       => (int)$grocery->pickup_status,
            'status'              => trans('statuses.' . $grocery->status),
            'current_status'      => trans('current_status.' . $grocery->current_status),
            'created_at'          => $grocery->created_at->format('d M Y, h:i A'),
            'updated_at'          => $grocery->updated_at->format('d M Y, h:i A'),
            'image'               => $grocery->image,
            'logo'                => $grocery->logo,
            'has_express_delivery'=> (bool)($grocery->has_express_delivery ?? false),
        ];
    }

    // Generic fallback for polymorphic Vendor model (if used)
    private function formatGeneric($vendor)
    {
        return [
            'id'              => $vendor->id,
            'name'            => $vendor->name,
            'user_id'         => $vendor->user_id ?? null,
            'description'     => $vendor->description ?? '',
            'address'         => $vendor->address ?? '',
            'lat'             => $vendor->lat ?? null,
            'long'            => $vendor->lng ?? null,
            'opening_time'    => isset($vendor->opening_time) ? Carbon::parse($vendor->opening_time)->format('h:i A') : null,
            'closing_time'    => isset($vendor->closing_time) ? Carbon::parse($vendor->closing_time)->format('h:i A') : null,
            'delivery_status' => $vendor->delivery_status ?? null,
            'pickup_status'   => $vendor->pickup_status ?? null,
            'status'          => $vendor->status ?? null,
            'image'           => $vendor->image ?? null,
            'logo'            => $vendor->logo ?? null,
        ];
    }
}