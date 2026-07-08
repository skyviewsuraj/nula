<?php

namespace App\Http\Services;

use App\Enums\OrderTypeStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Address;

class PaymentService
{
    public $data = array();

    public function payment($paymetSuccess)
    {
        $request = session()->get('checkoutRequest');
        $cart = session()->get('cart');
        // dd($request,$cart);
       if (($cart && isset($cart['delivery_type']) && $cart['delivery_type'] == true) || 
            ($cart && isset($cart['free_delivery']) && $cart['free_delivery'])) {
            $delivery_charge = 0;
            $order_type = OrderTypeStatus::PICKUP;
        } else {
            $delivery_charge = session()->get('delivery_charge');
            $order_type = OrderTypeStatus::DELIVERY;
        }

       $cartItems = session()->get('cart')['items'] ?? [];
        $items = [];

        foreach ($cartItems as $cartItem) {
           $isProduct = (isset($cartItem['item_type']) && $cartItem['item_type'] == 'product');
            
            if ($isProduct) {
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

        $vendorType = session('session_cart_vendor_type', 'restaurant');
        $vendorId   = session('session_cart_vendor_id');

       if (!$vendorId && session('session_cart_restaurant_id')) {
            $restaurant = Restaurant::find(session('session_cart_restaurant_id'));
            if ($restaurant && $restaurant->user_id) {
                $vendorId = $restaurant->user_id;
                $vendorType = 'restaurant';
            }
        }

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

        // $this->data = [
        //     'user_id'         => auth()->user()->id,
        //     'vendor_type'     => $vendorType,
        //     'vendor_id'       => $vendorId,
        //     'total'           => $cart['totalAmount'] ?? 0,
        //     'delivery_charge' => $delivery_charge,
        //     'order_type'      => $order_type,
        //     'address'         => $request['address'] ?? '',
        //     'mobile'          => ($request['countrycode'] ?? '') . ($request['mobile'] ?? ''),
        //     'payment_method'  => $paymentMethod,
        //     'payment_status'  => $paymentStatus,
        //     'paid_amount'     => $paidAmount,
        //     'coupon_id'       => $cart['couponID'] ?? null,
        //     'coupon_amount'   => $cart['coupon_amount'] ?? null,
        //     'items'           => $items,
        //     'remarks'         => $request['remarks'] ?? '',
        // ];
        $addressInput = $request['address'] ?? '';
        $latitude = 0.0;
        $longitude = 0.0;
        $addressString = '';
        $apartment = '';
        
        if (is_numeric($addressInput)) {
            // It's an address ID from radio selection
            $addressModel = Address::find($addressInput);
            if ($addressModel) {
                $addressString = $addressModel->address;
                $latitude = $addressModel->latitude;
                $longitude = $addressModel->longitude;
                $apartment = $addressModel->apartment;
                // We'll set addressLabel = 'current' so OrderService uses lat/long directly
                $this->data['addressLabel'] = 'current';
            } else {
                // Invalid ID – fallback to empty
                $addressString = '';
                $latitude = 0.0;
                $longitude = 0.0;
            }
        } else {
            // It's a string address (manual input)
            $addressString = $addressInput;
            // Try to geocode to get lat/long (optional but recommended)
            if (!empty($addressString)) {
                $geocode = $this->geocodeAddress($addressString);
                if ($geocode) {
                    $latitude = $geocode['lat'];
                    $longitude = $geocode['lng'];
                    $this->data['addressLabel'] = 'current';
                }
            }
            // If geocoding fails, lat/long remain 0.0
        }
        
        // Now set the data array
        $this->data = [
            'user_id'         => auth()->user()->id,
            'vendor_type'     => $vendorType,
            'vendor_id'       => $vendorId,
            'total'           => $cart['totalAmount'] ?? 0,
            'delivery_charge' => $delivery_charge,
            'order_type'      => $order_type,
            'address'         => $addressString,
            'lat'             => $latitude,
            'long'            => $longitude,
            'apartment'       => $apartment, // now included
            'mobile'          => ($request['countrycode'] ?? '') . ($request['mobile'] ?? ''),
            'payment_method'  => $paymentMethod,
            'payment_status'  => $paymentStatus,
            'paid_amount'     => $paidAmount,
            'coupon_id'       => $cart['couponID'] ?? null,
            'coupon_amount'   => $cart['coupon_amount'] ?? null,
            'items'           => $items,
            'remarks'         => $request['remarks'] ?? '',
        ];
        // dd($this->data);
        $orderService = app(OrderService::class)->order($this->data);
        return $orderService;
    }
}