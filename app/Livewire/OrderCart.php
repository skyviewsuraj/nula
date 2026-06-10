<?php

namespace App\Livewire;

use Carbon\Carbon;
use App\Models\Coupon;
use Livewire\Component;
use App\Models\Discount;
use App\Enums\CouponType;
use App\Models\Restaurant;
use App\Enums\DeliveryType;
use App\Enums\DiscountType;
use App\Enums\DeliveryStatus;
use App\Enums\DiscountStatus;

class OrderCart extends Component
{
    public $carts = [];
    public $totalQty = 0;
    public $totalItem = 0;
    public $totalAmount = 0;
    public $subTotalAmount = 0;
    public $delivery_charge = 0;
    public $totalPayAmount = 0;
    public $restaurant;
    public $totalItemQtyAmount;
    public $totalItemQty;
    public $qty = 1;
    public $coupon = '';
    public $discountAmount = 0;
    public $min_order = 0;
    public $max_order = 0;
    public $msg = '';
    public $couponID = 0;
    public $delivery_type;
    public $free_delivery;
    public bool $isActive = false;
    public bool $isActiveCheckout = true;

    protected $listeners = ['addCart', 'addProductToCart'];

    public function mount($restaurant = null)
    {
        // Store the passed vendor/restaurant object
        $this->restaurant = $restaurant;
        
        // If the passed object is not a Restaurant model (e.g., Pharmacy), we still keep it for compatibility
        // But we need to fetch delivery/pickup settings from the actual restaurant if it's a food vendor.
        // For other vendors, we might set default delivery options.
        
        // Original logic expects a Restaurant model. If the passed object is not a Restaurant,
        // we should still try to get a valid restaurant from session (if any) for delivery/pickup calculation.
        $restaurantModel = null;
        if ($this->restaurant && method_exists($this->restaurant, 'pickup_status')) {
            $restaurantModel = $this->restaurant;
        } else {
            $restaurantModel = Restaurant::find(session()->get('session_cart_restaurant_id'));
        }
        
        if ($restaurantModel) {
            if ($restaurantModel->pickup_status == DeliveryStatus::ENABLE && $restaurantModel->delivery_status == DeliveryStatus::DISABLE) {
                $this->delivery_charge = 0;
                $this->delivery_type = true;
            } elseif ($restaurantModel->pickup_status == DeliveryStatus::DISABLE && $restaurantModel->delivery_status == DeliveryStatus::DISABLE) {
                $this->isActiveCheckout = false;
            }
        }

        $this->carts = session()->get('cart');
        if (!blank($this->carts)) {
            $this->totalCartAmount();
        }
    }

    public function isUpdating()
    {
        $this->delivery_type = $this->isActive;
        if (!blank($this->carts)) {
            $this->totalCartAmount();
        }
    }

    public function render()
    {
        return view('livewire.order-cart');
    }

    public function addCart($item)
    {
        // Get current cart and ensure structure
        $cart = session()->get('cart', []);
        if (!is_array($cart)) $cart = [];
        if (!isset($cart['items'])) $cart['items'] = [];

        // Vendor validation
        $currentVendorId = session()->get('session_cart_vendor_id');
        $newVendorId = $this->restaurant->user_id ?? $this->restaurant->id;
        $newVendorType = $this->getVendorType();

        if (!empty($cart['items']) && $currentVendorId != $newVendorId) {
            // Clear cart
            session()->forget('cart');
            session()->forget('session_cart_vendor_id');
            session()->forget('session_cart_vendor_type');
            $cart = ['items' => []];
            $this->carts = $cart;
            $this->totalCartAmount();
            $this->dispatch('notify', 'Cart cleared because you switched vendor.', 'warning');
        }

        $status = true;
        if (!empty($cart['items'])) {
            foreach ($cart['items'] as $key => $existingItem) {
                if (isset($item['variationID']) && $item['id'] == $existingItem['id'] && $item['variationID'] == ($existingItem['variationID'] ?? null)) {
                    $cart['items'][$key]['qty'] += $item['qty'];
                    $status = false;
                } elseif ($item['id'] == $existingItem['id']) {
                    $cart['items'][$key]['qty'] += $item['qty'];
                    $status = false;
                }
            }
        }
        if ($status) {
            $cart['items'][] = $item;
        }

        // Store vendor info
        session()->put('cart', $cart);
        session()->put('session_cart_vendor_id', $newVendorId);
        session()->put('session_cart_vendor_type', $newVendorType);
        session()->put('session_cart_restaurant_id', $newVendorId);

        $this->carts = $cart;
        $this->totalCartAmount();
    }

    public function addProductToCart($productData)
    {
        // 1. Get current cart or initialize empty cart structure
        $cart = session()->get('cart', []);
        if (!is_array($cart)) {
            $cart = [];
        }
        if (!isset($cart['items']) || !is_array($cart['items'])) {
            $cart['items'] = [];
        }

        // 2. Vendor validation: check if cart already has items from a different vendor
        $currentVendorId = session()->get('session_cart_vendor_id');
        $newVendorId = $this->restaurant->user_id ?? $this->restaurant->id;
        $newVendorType = $this->getVendorType();
        if (!empty($cart['items']) && $currentVendorId != $newVendorId) {
            // Cart already has items from another vendor – ask user to clear or automatically clear
            // For better UX, we can clear the cart automatically and proceed
            session()->forget('cart');
            session()->forget('session_cart_vendor_id');
            session()->forget('session_cart_vendor_type');
            $cart = ['items' => []];
            $this->carts = $cart;
            $this->totalCartAmount(); // reset
            // Optionally dispatch a notification
            $this->dispatch('notify', 'Cart cleared because you switched vendor.', 'warning');
        }

        // 3. Check if product already exists in cart
        foreach ($cart['items'] as $key => $cartItem) {
            if (isset($cartItem['item_type']) && $cartItem['item_type'] == 'product' && $cartItem['item_id'] == $productData['id']) {
                // Increase quantity
                $cart['items'][$key]['qty'] += $productData['qty'];
                $cart['items'][$key]['totalPrice'] = $cart['items'][$key]['price'] * $cart['items'][$key]['qty'];
                session()->put('cart', $cart);
                $this->carts = $cart;
                $this->totalCartAmount();
                return;
            }
        }

        // 4. Add new product item
        $newItem = [
            'id'          => $productData['id'],
            'item_type'   => 'product',
            'item_id'     => $productData['id'],
            'name'        => $productData['name'],
            'qty'         => $productData['qty'],
            'price'       => $productData['price'],
            'totalPrice'  => $productData['price'] * $productData['qty'],
        ];
        $cart['items'][] = $newItem;

        // 5. Store vendor info in session
        session()->put('cart', $cart);
        session()->put('session_cart_vendor_id', $newVendorId);
        session()->put('session_cart_vendor_type', $newVendorType);
        // For backward compatibility (restaurant views expect session_cart_restaurant_id)
        session()->put('session_cart_restaurant_id', $newVendorId);

        $this->carts = $cart;
        $this->totalCartAmount();
    }

    public function changeEvent($id)
    {
        if ($this->carts['items'][$id]['qty'] != '' && $this->carts['items'][$id]['qty'] != 0) {
            $this->totalCartAmount();
        }
    }

    public function addItemQty($id)
    {
        $this->carts['items'][$id]['qty']++;
        $this->addCoupon();
        $this->totalCartAmount();
    }

    public function removeItemQty($id)
    {
        if (!blank($this->carts['items'])) {
            $this->carts['items'][$id]['qty']--;
            if ($this->carts['items'][$id]['qty'] == 0) {
                unset($this->carts['items'][$id]);
                $this->carts['items'] = array_values($this->carts['items']);
            }
        }
        $this->totalCartAmount();
    }

    public function totalCartAmount()
    {
        $this->totalItem = 0;
        $this->totalAmount = 0;
        $this->totalQty = 0;
        $this->subTotalAmount = 0;
        $items = $this->carts['items'] ?? [];
        if (!blank($items)) {
            foreach ($items as $key => $cart) {
                $this->totalItem += 1;
                $this->totalQty += $cart['qty'];
                $this->totalAmount += $cart['price'] * $cart['qty'];
                $this->carts['items'][$key]['totalPrice'] = $cart['price'] * $cart['qty'];
                $this->delivery_charge = setting('basic_delivery_charge');
            }

            if ($this->delivery_type == DeliveryType::PICKUP) {
                $this->delivery_charge = 0;
                $this->delivery_type = true;
            }
            $this->carts['couponID'] = $this->couponID;
            $this->subTotalAmount = $this->totalAmount;
            $this->carts['subTotalAmount'] = $this->totalAmount;
            $this->totalAmount = $this->totalAmount - $this->discountAmount;
            $this->carts['totalQty'] = $this->totalQty;
            $this->carts['totalPayAmount'] = $this->totalAmount + $this->delivery_charge;
            $this->carts['totalAmount'] = $this->totalAmount;
            $this->carts['delivery_charge'] = $this->delivery_charge;
            $this->carts['min_order'] = $this->min_order;
            $this->carts['max_order'] = $this->max_order;
            $this->carts['coupon_amount'] = $this->discountAmount;
            $this->carts['delivery_type'] = $this->delivery_type;
            $this->carts['free_delivery'] = $this->free_delivery;
            $this->totalPayAmount = $this->totalAmount + $this->delivery_charge;
        } else {
            $this->totalAmount = 0;
            $this->delivery_charge = 0;
            $this->delivery_type = false;
            $this->free_delivery = false;
            $this->min_order = 0;
            $this->max_order = 0;
            $this->totalPayAmount = 0;
            $this->subTotalAmount = 0;
            $this->carts['couponID'] = 0;
            $this->carts['subTotalAmount'] = 0;
            $this->carts['totalQty'] = 0;
            $this->carts['totalPayAmount'] = 0;
            $this->carts['totalAmount'] = 0;
            $this->carts['delivery_charge'] = 0;
            $this->carts['coupon_amount'] = 0;
        }

        $this->dispatch('showCartQty', ['qty' => $this->totalQty]);
        session()->put('cart', $this->carts);
        $this->carts = session()->get('cart');
    }

    public function removeItem($id)
    {
        unset($this->carts['items'][$id]);
        session()->put('cart', $this->carts);
        $this->totalCartAmount();
    }

    public function addCoupon()
    {
        $this->msg = '';
        $this->discountAmount = 0.0;
        $this->couponID = 0;

        if (blank($this->coupon)) {
            $this->totalCartAmount();
            return;
        }

        $now = now();
        $restaurantId = session('session_cart_restaurant_id');
        $totalAmount = (float) data_get($this->carts, 'totalAmount', 0);
        $coupon = Coupon::where('slug', $this->coupon)->first();

        if (!$coupon) {
            $this->msg = 'This Coupon is Invalid';
            $this->totalCartAmount();
            return;
        }

        $totalUsed = Discount::where('coupon_id', $coupon->id)
            ->where('status', DiscountStatus::ACTIVE)
            ->count();

        $userLimit = Discount::where([
            'coupon_id' => $coupon->id,
            'user_id'   => auth()->id() ?? 0,
        ])
            ->where('status', DiscountStatus::ACTIVE)
            ->count();

        if ($coupon->coupon_type == CouponType::VOUCHER && $coupon->restaurant_id != $restaurantId) {
            $this->msg = 'This Coupon is Invalid';
        } elseif ($totalUsed >= (int) $coupon->limit) {
            $this->msg = 'This Coupon is Expired';
        } elseif ($now->lt(Carbon::parse($coupon->from_date)) || $now->gt(Carbon::parse($coupon->to_date))) {
            $this->msg = 'This Coupon is Expired';
        } elseif ($userLimit >= (int) $coupon->user_limit) {
            $this->msg = 'This Coupon is Expired';
        } elseif ($totalAmount < (float) $coupon->minimum_order_amount) {
            $this->msg = 'Minimum Order Amount for This Coupon is ' . currencyFormat($coupon->minimum_order_amount);
        }

        if (!blank($this->msg)) {
            $this->totalCartAmount();
            return;
        }
        $this->couponID = $coupon->id;

        $base = (float) data_get(
            $this->carts,
            'discountableAmount',
            data_get($this->carts, 'subTotal', $totalAmount)
        );
        if ($coupon->discount_type == DiscountType::FIXED) {
            $discount = (float) $coupon->amount;
        } else {
            $percent = (float) $coupon->amount;
            if ($percent > 0 && $percent <= 1) {
                $percent = $percent * 100;
            }

            if (function_exists('bcdiv')) {
                $discount = bcdiv(bcmul((string)$base, (string)$percent, 4), '100', 2);
                $discount = (float) $discount;
            } else {
                $discount = round(($base * $percent) / 100, 2, PHP_ROUND_HALF_UP);
            }

            if (!empty($coupon->max_discount)) {
                $discount = min($discount, (float) $coupon->max_discount);
            }
        }
        $discount = min($discount, $base);

        $this->discountAmount = (float) $discount;
        $this->totalCartAmount();
    }

    private function getVendorType()
    {
        if ($this->restaurant instanceof \App\Models\Restaurant) return 'restaurant';
        if ($this->restaurant instanceof \App\Models\Pharmacy) return 'pharmacy';
        if ($this->restaurant instanceof \App\Models\Grocery) return 'grocery';
        if ($this->restaurant instanceof \App\Models\Florist) return 'florist';
        return 'restaurant';
    }
}