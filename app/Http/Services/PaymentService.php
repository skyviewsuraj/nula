<?php

namespace App\Http\Services;

use App\Enums\OrderTypeStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Restaurant;
use App\Models\User;

class PaymentService
{
    public $data = array();

    public function payment($paymetSuccess)
    {
        $request = session()->get('checkoutRequest');
        $cart = session()->get('cart');

        // -------------------------------------------------------------
        // 1. Delivery charge और order_type तय करें
        // -------------------------------------------------------------
        if (($cart && isset($cart['delivery_type']) && $cart['delivery_type'] == true) || 
            ($cart && isset($cart['free_delivery']) && $cart['free_delivery'])) {
            $delivery_charge = 0;
            $order_type = OrderTypeStatus::PICKUP;
        } else {
            $delivery_charge = session()->get('delivery_charge');
            $order_type = OrderTypeStatus::DELIVERY;
        }

        // -------------------------------------------------------------
        // 2. आइटम्स को यूनिफाइड फॉर्मेट में बदलें (DYNAMIC DETECTION)
        // -------------------------------------------------------------
        $cartItems = session()->get('cart')['items'] ?? [];
        $items = [];

        foreach ($cartItems as $cartItem) {
            // पहचानें: यह मेनू आइटम है या प्रोडक्ट?
            $isProduct = (isset($cartItem['item_type']) && $cartItem['item_type'] == 'product');
            
            if ($isProduct) {
                // प्रोडक्ट (Pharmacy, Grocery, Florist)
                $items[] = [
                    'item_type'        => 'product',
                    'item_id'          => $cartItem['item_id'],
                    'quantity'         => (int) $cartItem['qty'],
                    'unit_price'       => (float) $cartItem['price'],
                    'discounted_price' => (float) ($cartItem['discount'] ?? 0),
                    'options'          => [],   // प्रोडक्ट में ऑप्शन नहीं
                    'instructions'     => $cartItem['instructions'] ?? null,
                ];
            } else {
                // मेनू आइटम (Restaurant)
                $menuItemId = $cartItem['menuItem_id'] ?? $cartItem['item_id'] ?? null;
                if (!$menuItemId) {
                    continue; // Skip invalid items
                }
                $items[] = [
                    'item_type'        => 'menu_item',
                    'item_id'          => $menuItemId,
                    'menu_item_variation_id' => $cartItem['variation']['id'] ?? null,
                    'quantity'         => (int) $cartItem['qty'],
                    'unit_price'       => (float) $cartItem['price'],
                    'discounted_price' => (float) ($cartItem['discount'] ?? 0),
                    'options'          => $cartItem['options'] ?? [],
                    'instructions'     => $cartItem['instructions'] ?? null,
                ];
            }
        }

        // -------------------------------------------------------------
        // 3. वेंडर डेटा – सीधे सेशन से लें (यूज़र आईडी के रूप में)
        // -------------------------------------------------------------
        $vendorType = session('session_cart_vendor_type', 'restaurant');
        $vendorId   = session('session_cart_vendor_id');

        // फ़ॉलबैक: यदि सेशन में न हो, तो restaurant_id से प्राप्त करें (पुराने ऑर्डर के लिए)
        if (!$vendorId && session('session_cart_restaurant_id')) {
            $restaurant = Restaurant::find(session('session_cart_restaurant_id'));
            if ($restaurant && $restaurant->user_id) {
                $vendorId = $restaurant->user_id;
                $vendorType = 'restaurant';
            }
        }

        // -------------------------------------------------------------
        // 4. पेमेंट स्टेटस के हिसाब से data array तैयार करें
        // -------------------------------------------------------------
        $paymentMethod = $request['payment_type'] ?? PaymentMethod::CASH_ON_DELIVERY;
        $paymentStatus = PaymentStatus::UNPAID;
        $paidAmount = 0;

        $successGateways = [
            PaymentMethod::STRIPE, PaymentMethod::PAYTM, PaymentMethod::PHONEPE,
            PaymentMethod::WALLET, PaymentMethod::PAYSTACK, PaymentMethod::PAYPAL,
            PaymentMethod::RAZORPAY, PaymentMethod::SSLCOMMERZ
        ];

        if (in_array($paymentMethod, $successGateways)) {
            if (in_array($paymentMethod, [PaymentMethod::STRIPE, PaymentMethod::PAYSTACK, PaymentMethod::PAYPAL, PaymentMethod::RAZORPAY])) {
                if ($paymetSuccess) {
                    $paymentStatus = PaymentStatus::PAID;
                    $paidAmount = ($cart['totalAmount'] ?? 0) + $delivery_charge;
                }
            } else {
                $paymentStatus = PaymentStatus::PAID;
                $paidAmount = ($cart['totalAmount'] ?? 0) + $delivery_charge;
            }
        }

        // -------------------------------------------------------------
        // 5. यूनिफाइड डेटा तैयार करें (OrderService::order() के लिए)
        // -------------------------------------------------------------
        $this->data = [
            'user_id'         => auth()->user()->id,
            'vendor_type'     => $vendorType,
            'vendor_id'       => $vendorId,
            'total'           => $cart['totalAmount'] ?? 0,
            'delivery_charge' => $delivery_charge,
            'order_type'      => $order_type,
            'address'         => $request['address'] ?? '',
            'mobile'          => ($request['countrycode'] ?? '') . ($request['mobile'] ?? ''),
            'payment_method'  => $paymentMethod,
            'payment_status'  => $paymentStatus,
            'paid_amount'     => $paidAmount,
            'coupon_id'       => $cart['couponID'] ?? null,
            'coupon_amount'   => $cart['coupon_amount'] ?? null,
            'items'           => $items,
            'remarks'         => $request['remarks'] ?? '',
        ];

        // -------------------------------------------------------------
        // 6. OrderService को कॉल करें
        // -------------------------------------------------------------
        $orderService = app(OrderService::class)->order($this->data);
        return $orderService;
    }
}