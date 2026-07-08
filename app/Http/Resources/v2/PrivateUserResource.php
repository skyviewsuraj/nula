<?php
// app/Http/Resources/v2/PrivateUserResource.php

namespace App\Http\Resources\v2;

use Illuminate\Http\Resources\Json\JsonResource;

class PrivateUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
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
            'status'  => 200,
            'message' => 'Successfully Login',
            'data'    => [
                'id'       => $this->id,
                'name'     => $this->name,
                'email'    => $this->email,
                'phone'    => $this->phone,
                'username' => $this->username,
                'image'    => $this->image,
                'address'  => $this->address,
                'status'   => (int)$this->status,
                'applied'  => (int)$this->applied,
                'myrole'   => $roleName,
                'mystatus' => $this->mystatus,
                'business_category' => $this->business_category ?? null, // 🔥 NEW
            ],
        ];
    }
}