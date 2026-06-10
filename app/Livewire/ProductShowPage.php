<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Component;

class ProductShowPage extends Component
{
    public $vendor;
    public $products = [];
    public $product_id = 0;
    public $quantity = 1;

    public function mount($vendor)
    {
        $this->vendor = $vendor;
        $this->loadProducts();
    }

    public function loadProducts()
    {
        // Determine product category based on vendor type (passed from controller)
        $vendorType = request()->route('type') ?? $this->vendor->vendor_type ?? 'pharmacy';
        // If $vendor is an object that has user_id (all vendor models have)
        $userId = $this->vendor->user_id;
        
        $this->products = Product::where('user_id', $userId)
            ->where('product_category', $vendorType)
            ->where('status', \App\Enums\Status::ACTIVE)
            ->get()
            ->map(function($product) {
                return (object)[
                    'id' => $product->id,
                    'name' => $product->product_name,
                    'description' => $product->description ?? '',
                    'unit_price' => $product->price,
                    'discount_price' => 0, 
                    'image' => $product->first_image ?: asset('frontend/images/default/product.png'),
                    'unit' => $product->unit,
                    'quantity' => $product->quantity,
                ];
            });
    }

    public function addToCart($productId)
    {
        $product = Product::find($productId);
        if ($product) {
            $this->dispatch('addProductToCart', [
                'id'    => $product->id,
                'name'  => $product->product_name,
                'price' => $product->price,
                'qty'   => 1,
            ]);
        } else {
            // Log error or show flash message
            $this->dispatch('notify', 'Product not found', 'error');
        }
    }

    public function render()
    {
        return view('livewire.product-show-page');
    }
}