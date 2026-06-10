<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $itemData = [
            'id'                => $this->id,
            'order_id'          => (int)$this->order_id,
            'quantity'          => (int)$this->quantity,
            'unit_price'        => $this->unit_price,
            'discounted_price'  => $this->discounted_price,
            'item_total'        => $this->item_total,
            'created_at'        => $this->created_at->format('d M Y, h:i A'),
            'updated_at'        => $this->updated_at->format('d M Y, h:i A'),
            'options'           => json_decode($this->options, true),
            'option_total'      => (int)$this->options_total,
            // New unified fields
            'item_type'         => $this->item_type,
            'item_id'           => (int)$this->item_id,
        ];

        // Polymorphic item details
        if ($this->item_type === 'menu_item' && $this->item) {
            $itemData['menu_item_id'] = (int)$this->item_id;
            $itemData['menu_item'] = new MenuItemResource($this->item);
            $itemData['menu_item_variation'] = $this->variation ? new MenuItemVariationResource($this->variation) : null;
            $itemData['product'] = null; // for consistency
        } elseif ($this->item_type === 'product' && $this->item) {
            $itemData['product_id'] = (int)$this->item_id;
            $itemData['product'] = [
                'id' => $this->item->id,
                'name' => $this->item->product_name,
                'price' => $this->item->price,
                'image' => $this->item->first_image,
                'unit' => $this->item->unit,
                'description' => $this->item->description,
            ];
            $itemData['menu_item'] = null;
            $itemData['menu_item_variation'] = null;
        } else {
            // Fallback for old data that may not have item_type set
            $itemData['menu_item'] = $this->menuItem ? new MenuItemResource($this->menuItem) : null;
            $itemData['menu_item_variation'] = $this->variation ? new MenuItemVariationResource($this->variation) : null;
            $itemData['product'] = null;
        }

        // Keep old fields for backward compatibility (may be null for products)
        $itemData['restaurant_id'] = (int)$this->restaurant_id;
        $itemData['menu_item_id'] = (int)$this->menu_item_id;

        return $itemData;
    }
}
