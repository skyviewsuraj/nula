<?php

namespace App\Http\Services;

use App\Models\User;
use App\Models\Order;
use App\Models\Address;
use App\Models\Balance;
use App\Models\Discount;
use App\Models\MenuItem;
use App\Models\Product;
use App\Enums\OrderStatus;
use App\Models\Restaurant;
use App\Libraries\MyString;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\OrderHistory;
use App\Enums\DiscountStatus;
use App\Models\OrderLineItem;
use App\Enums\OrderTypeStatus;
use App\Models\DeliveryBoyAccount;
use App\Enums\ProductReceiveStatus;
use App\Models\BestSellingCategory;
use Illuminate\Support\Facades\Auth;
use App\Models\ProductCategory; 

class OrderService
{
    public $adminBalanceId = 1;
    public $commission     = 0;

    public function __construct()
    {
        $this->commission = setting('order_commission_percentage');
    }

    // -------------------------------------------------------------------
    // 1. Status change methods (accept, reject, cancel, process)
    //    ये पहले जैसे ही रहेंगे – इनमें कोई बदलाव आवश्यक नहीं
    // -------------------------------------------------------------------

    public function accept(int $orderId)
    {
        $order = Order::where([
            'status' => OrderStatus::PENDING,
            'id'     => $orderId,
        ])->first();
        if (!blank($order)) {
            if ($order->payment_status == PaymentStatus::UNPAID) {
                $balance = Balance::find($order->user->balance_id);
                if (!blank($balance) && $balance->balance >= $order->total) {
                    $payment = app(TransactionService::class)->payment($order->user->balance_id, $this->adminBalanceId, $order->total, $orderId);
                    if ($payment->status) {
                        $order->payment_status = PaymentStatus::PAID;
                        $order->payment_method = PaymentMethod::WALLET;
                        $order->paid_amount    = $order->total;
                    }
                }
            }
            $order->status = OrderStatus::ACCEPT;
            $order->save();
            $orderHistory = $this->status($orderId, OrderStatus::ACCEPT);
            if ($orderHistory->status) {
                ResponseService::set(['order_history_id' => $orderHistory->order_history_id]);
            }
            ResponseService::set([
                'status'   => true,
                'order_id' => $orderId,
            ]);
        } else {
            ResponseService::set([
                'status'  => false,
                'message' => 'Order not found',
            ]);
        }
        return ResponseService::response();
    }

    public function reject(int $orderId)
    {
        $order = Order::where([
            'status' => OrderStatus::PENDING,
            'id'     => $orderId,
        ])->first();
        if (!blank($order)) {
            if ($order->payment_status == PaymentStatus::PAID && $order->payment_method != PaymentMethod::CASH_ON_DELIVERY) {
                $refund = app(TransactionService::class)->refund($this->adminBalanceId, $order->user->balance_id, $order->total, $orderId);
                if ($refund->status) {
                    $order->payment_status = PaymentStatus::UNPAID;
                    $order->payment_method = PaymentMethod::CASH_ON_DELIVERY;
                    $order->paid_amount    = 0;
                }
            }
            $order->status = OrderStatus::REJECT;
            $order->save();

            $couponStatus = Discount::where('order_id', $orderId)->first();
            if (!blank($couponStatus)) {
                $couponStatus->status = DiscountStatus::CANCELED;
            }

            $orderHistory = $this->status($orderId, OrderStatus::REJECT);
            if ($orderHistory->status) {
                ResponseService::set([
                    'order_history_id' => $orderHistory->order_history_id,
                ]);
            }
            ResponseService::set([
                'status'   => true,
                'order_id' => $orderId,
            ]);
        } else {
            ResponseService::set([
                'status'  => false,
                'message' => 'Order not found',
            ]);
        }
        return ResponseService::response();
    }

    public function cancel(int $orderId)
    {
        $order = Order::where([
            'status' => OrderStatus::PENDING,
            'id'     => $orderId,
        ])->first();
        if (!blank($order)) {
            if ($order->payment_status == PaymentStatus::PAID && $order->payment_method != PaymentMethod::CASH_ON_DELIVERY) {
                $refund = app(TransactionService::class)->refund($this->adminBalanceId, $order->user->balance_id, $order->total, $orderId);
                if ($refund->status) {
                    $order->payment_status = PaymentStatus::UNPAID;
                    $order->payment_method = PaymentMethod::CASH_ON_DELIVERY;
                    $order->paid_amount    = 0;
                }
            }
            $order->status = OrderStatus::CANCEL;
            $order->save();

            $couponStatus = Discount::where('order_id', $orderId)->first();
            if (!blank($couponStatus)) {
                $couponStatus->status = DiscountStatus::CANCELED;
            }

            $orderHistory = $this->status($orderId, OrderStatus::CANCEL);
            if ($orderHistory->status) {
                ResponseService::set([
                    'order_history_id' => $orderHistory->order_history_id,
                ]);
            }
            ResponseService::set([
                'status'   => true,
                'order_id' => $orderId,
            ]);
        } else {
            ResponseService::set([
                'status'  => false,
                'message' => 'Order not found',
            ]);
        }
        return ResponseService::response();
    }

    public function process(int $orderId)
    {
        $order = Order::where([
            'status' => OrderStatus::ACCEPT,
            'id'     => $orderId,
        ])->first();
        if (!blank($order)) {
            $order->status = OrderStatus::PROCESS;
            $order->save();
            $orderHistory = $this->status($orderId, OrderStatus::PROCESS);
            if ($orderHistory->status) {
                ResponseService::set(['order_history_id' => $orderHistory->order_history_id]);
            }
            ResponseService::set([
                'status'   => true,
                'order_id' => $orderId,
            ]);
        } else {
            ResponseService::set([
                'status'  => false,
                'message' => 'Order not found',
            ]);
        }
        return ResponseService::response();
    }

    // -------------------------------------------------------------------
    // 2. COMPLETED – Unified version (works for all vendor types)
    // -------------------------------------------------------------------
    public function completed(int $orderId)
    {
        $order = Order::orderowner()->findOrFail($orderId);
        if (!blank($order)) {
            if($order->order_type == OrderTypeStatus::DELIVERY){
                if ($order->payment_method == PaymentMethod::CASH_ON_DELIVERY && $order->payment_status == PaymentStatus::UNPAID) {
                    $addFund = app(TransactionService::class)->addFund(0, $order->user->balance_id, PaymentMethod::CASH_ON_DELIVERY, $order->total, $orderId);
                    if ($addFund->status) {
                        $payment = app(TransactionService::class)->payment($order->user->balance_id, $this->adminBalanceId, $order->total, $orderId);
                        if ($payment->status) {
                            $order->paid_amount    = $order->total;
                            $order->payment_status = PaymentStatus::PAID;
                        } else {
                            ResponseService::set([
                                'status'   => false,
                                'message'  => 'Payment does not complete',
                                'order_id' => $orderId,
                            ]);
                        }
                    }

                    $deliveryBoyAccount = DeliveryBoyAccount::where('user_id', $order->delivery_boy_id)->first();
                    if (!blank($deliveryBoyAccount)) {
                        $deliveryBoyAccount->delivery_charge = $deliveryBoyAccount->delivery_charge + $order->delivery_charge;
                        $deliveryBoyAccount->balance         = $deliveryBoyAccount->balance + $order->total;
                        $deliveryBoyAccount->save();
                    } else {
                        ResponseService::set([
                            'status'   => false,
                            'message'  => 'Delivery boy account does not found',
                            'order_id' => $orderId,
                        ]);
                    }
                } else {
                    $deliveryBoy = User::find($order->delivery_boy_id);
                    if (!blank($deliveryBoy)) {
                        $deliveryBoyBalanceId = $deliveryBoy->balance_id;
                        $amount               = $order->delivery_charge;
                        $transfer             = app(TransactionService::class)->transfer($this->adminBalanceId, $deliveryBoyBalanceId, $amount, $orderId);
                        if ($transfer->status) {
                            ResponseService::set([
                                'status'   => true,
                                'order_id' => $orderId,
                                'amount'   => $amount,
                            ]);
                        } else {
                            ResponseService::set([
                                'status'   => false,
                                'message'  => 'Delivery boy payment fail',
                                'order_id' => $orderId,
                                'amount'   => $amount,
                            ]);
                        }
                    } else {
                        ResponseService::set([
                            'status'   => false,
                            'message'  => 'Delivery boy not found',
                            'order_id' => $orderId,
                        ]);
                    }
                }

            } elseif($order->order_type == OrderTypeStatus::PICKUP) {

                if ($order->payment_method == PaymentMethod::CASH_ON_DELIVERY && $order->payment_status == PaymentStatus::UNPAID) {
                    $addFund = app(TransactionService::class)->addFund(0, $order->user->balance_id, PaymentMethod::CASH_ON_DELIVERY, $order->total, $orderId);
                    if ($addFund->status) {
                        $payment = app(TransactionService::class)->payment($order->user->balance_id, 0, $order->total, $orderId);
                        if ($payment->status) {
                            $order->paid_amount    = $order->total;
                            $order->payment_status = PaymentStatus::PAID;

                            // ---- UNIFIED: vendor से commission काटें ----
                            $vendorUser = $order->vendor; // This uses the new polymorphic relation
                            if (!$vendorUser) {
                                // Fallback for old orders that still have restaurant_id
                                $restaurant = Restaurant::find($order->restaurant_id);
                                $vendorUser = $restaurant ? $restaurant->user : null;
                            }
                            $vendorBalanceId = $vendorUser->balance_id ?? 0;
                            $amount = ($order->sub_total / 100) * $this->commission;
                            $transfer = app(TransactionService::class)->transfer($vendorBalanceId, $this->adminBalanceId, $amount, $orderId);
                        } else {
                            ResponseService::set([
                                'status'   => false,
                                'message'  => 'Payment does not complete',
                                'order_id' => $orderId,
                            ]);
                        }
                    }
                } else {
                    // Already paid via wallet/card – transfer to vendor after deducting commission
                    $vendorUser = $order->vendor;
                    if (!$vendorUser) {
                        $restaurant = Restaurant::find($order->restaurant_id);
                        $vendorUser = $restaurant ? $restaurant->user : null;
                    }
                    $vendorBalanceId = $vendorUser->balance_id ?? 0;
                    $amount = $order->sub_total - ($order->sub_total / 100) * $this->commission;
                    $transfer = app(TransactionService::class)->transfer($this->adminBalanceId, $vendorBalanceId, $amount, $orderId);
                }
            }

            $order->status = OrderStatus::COMPLETED;
            $order->save();

            $bestSelling = $this->bestSelling($orderId);
            if ($bestSelling->status) {
                ResponseService::set([
                    'status'   => true,
                    'order_id' => $orderId,
                ]);
            } else {
                ResponseService::set([
                    'status'   => false,
                    'message'  => $bestSelling->message,
                    'order_id' => $orderId,
                ]);
            }
            $orderHistory = $this->status($orderId, OrderStatus::COMPLETED);
            if ($orderHistory->status) {
                ResponseService::set([
                    'order_history_id' => $orderHistory->order_history_id,
                ]);
            }
        }
        return ResponseService::response();
    }

    // -------------------------------------------------------------------
    // 3. PRODUCT RECEIVE (Unified – vendor balance transfer)
    // -------------------------------------------------------------------
    public function productReceive(int $orderId, int $productReceiveStatus)
    {
        $order = Order::where([
            'status' => OrderStatus::PROCESS,
            'id'     => $orderId,
        ])->first();
        if (!blank($order)) {
            if ($productReceiveStatus == ProductReceiveStatus::RECEIVE) {
                // Transfer amount to vendor (after commission)
                $vendorUser = $order->vendor;
                if (!$vendorUser) {
                    $restaurant = Restaurant::find($order->restaurant_id);
                    $vendorUser = $restaurant ? $restaurant->user : null;
                }
                $vendorBalanceId = $vendorUser->balance_id ?? 0;
                $amount = $order->sub_total - ($order->sub_total / 100) * $this->commission;
                $transfer = app(TransactionService::class)->transfer($this->adminBalanceId, $vendorBalanceId, $amount, $orderId);

                if ($transfer->status) {
                    $order->status = OrderStatus::ON_THE_WAY;
                    $orderHistory  = $this->status($orderId, OrderStatus::ON_THE_WAY);
                    if ($orderHistory->status) {
                        ResponseService::set(['order_history_id' => $orderHistory->order_history_id]);
                    }
                }
            }
            $order->product_received = $productReceiveStatus;
            $order->save();
            ResponseService::set([
                'status'   => true,
                'order_id' => $orderId,
            ]);
        } else {
            ResponseService::set([
                'status'  => false,
                'message' => 'Order not found',
            ]);
        }
        return ResponseService::response();
    }

    // -------------------------------------------------------------------
    // 4. STATUS HISTORY (unchanged)
    // -------------------------------------------------------------------
    public function status(int $orderId, int $status)
    {
        $orderHistory = OrderHistory::where(['order_id' => $orderId])->latest()->first();
        if (!blank($orderHistory)) {
            if ($orderHistory->current_status != $status) {
                $orderHistory = OrderHistory::create([
                    'order_id'        => $orderId,
                    'previous_status' => $orderHistory->current_status,
                    'current_status'  => $status,
                ]);
            }
        } else {
            $orderHistory = OrderHistory::create([
                'order_id'        => $orderId,
                'previous_status' => null,
                'current_status'  => OrderStatus::PENDING,
            ]);
            $orderHistory = OrderHistory::create([
                'order_id'        => $orderId,
                'previous_status' => $orderHistory->current_status,
                'current_status'  => $status,
            ]);
        }
        ResponseService::set([
            'status'           => true,
            'order_history_id' => $orderHistory->id,
        ]);
        return ResponseService::response();
    }

    // -------------------------------------------------------------------
    // 5. BEST SELLING – Unified (MenuItem + Product)
    // -------------------------------------------------------------------
    public function bestSelling(int $orderId)
    {
        $orderItems = OrderLineItem::where('order_id', $orderId)->get();
        if (blank($orderItems)) {
            return ResponseService::response(['status' => false, 'message' => 'No items found']);
        }

        foreach ($orderItems as $item) {
            // ---------- 1. MENU ITEM (Food) ----------
            if ($item->item_type === 'menu_item' || (!empty($item->menu_item_id) && empty($item->item_type))) {
                $menuItemId = $item->item_id ?? $item->menu_item_id;
                $menuItem = MenuItem::find($menuItemId);
                if ($menuItem) {
                    $menuItem->increment('counter', $item->quantity);
                }

                // Update best selling category (only for food)
                if ($menuItem && $menuItem->categories->isNotEmpty()) {
                    foreach ($menuItem->categories as $category) {
                        $bestCategory = BestSellingCategory::firstOrNew([
                            'category_id'   => $category->id,
                            'restaurant_id' => $item->restaurant_id, // पुराने तरीके से
                        ]);
                        $bestCategory->counter = ($bestCategory->counter ?? 0) + $item->quantity;
                        
                        // अगर आपने ऊपर vendor columns जोड़े हैं तो यह भी सेट करें
                        if (Schema::hasColumn('best_selling_category', 'vendor_type')) {
                            $bestCategory->vendor_type = 'food';
                            $bestCategory->vendor_id = $menuItem->restaurant->user_id ?? null;
                        }
                        $bestCategory->save();
                    }
                }
            }
            
            // ---------- 2. PRODUCT (Pharmacy/Grocery/Florist) ----------
            elseif ($item->item_type === 'product') {
                $product = Product::find($item->item_id);
                if ($product) {
                    // Counter update (माइग्रेशन 1 के बाद यह काम करेगा)
                    $product->increment('counter', $item->quantity);
                }
                
                // **Product के लिए Best Selling Category अपडेट करना है तो:**
                // चूँकि आपके पास ProductCategory नहीं है, हम यहाँ कुछ नहीं करेंगे।
                // लेकिन अगर आप चाहते हैं कि प्रोडक्ट की कैटेगरी भी ट्रैक हो, तो आपको
                // products table में category_id जोड़ना होगा और फिर नीचे जैसा कोड लिखना होगा।
                // मैं उसे अलग से बता सकता हूँ – अभी के लिए स्किप कर रहा हूँ।
            }
        }

        ResponseService::set(['status' => true, 'order_id' => $orderId]);
        return ResponseService::response();
    }

    // -------------------------------------------------------------------
    // 6. ORDER CREATION (Unified – supports both old and new format)
    // -------------------------------------------------------------------
    public function order($data): object
    {
    //   dd($data);
        try {
            $address = "";
            $latitude = "";
            $longitude = "";
            
            // Address handling (same as before)
            if (isset($data['addressLabel'])) {
                if ($data['addressLabel'] == 'current') {
                    $latitude = $data['lat'] ?? '0.0';
                    $longitude = $data['long'] ?? '0.0';
                    $address = json_encode([
                        'address' => $data['address'],
                        'apartment' => ""
                    ]);
                } else {
                    $address = Address::where('label_name', $data['addressLabel'])->where('user_id',$data['user_id'])->first();
                    $latitude = $address->latitude;
                    $longitude = $address->longitude;
                    $address = json_encode([
                        'address' => $address->address,
                        'apartment' => $address->apartment
                    ]);
                }
            } else {
                if($data['address'] == ''){
                
                    $latitude = 0.0;
                    $longitude = 0.0;
                    $address = json_encode([
                        'address' => '',
                        'apartment' => ''
                    ]);
                }else {
                    $address = Address::where('address', $data['address'])->where('user_id',$data['user_id'])->first();
                    // dd($address,$data['address'],$data);
                    $latitude = $address->latitude;
                    $longitude = $address->longitude;
                    $address = json_encode([
                        'address' => $address->address,
                        'apartment' => $address->apartment
                    ]);
                }
            }
            //   dd($data,$latitude,$longitude);
            // ---- UNIFIED: Prepare order data (backward compatible) ----
            // If vendor_type and vendor_id are provided, use them directly.
            // Otherwise, try to derive from restaurant_id (old food orders)
            $vendorType = $data['vendor_type'] ?? null;
            $vendorId   = $data['vendor_id'] ?? null;
            
            if (empty($vendorType) && isset($data['restaurant_id'])) {
                $restaurant = Restaurant::find($data['restaurant_id']);
                if ($restaurant && $restaurant->user) {
                    $vendorType = 'food';
                    $vendorId   = $restaurant->user->id;
                }
            }
            
            // If still empty, fallback to current user? Usually vendor should be known.
            // For new vendors (pharmacy etc.) frontend must pass vendor_type & vendor_id.
            $order = Order::create([
                'user_id'         => $data['user_id'],
                'vendor_type'     => $vendorType,
                'vendor_id'       => $vendorId,
                // 'restaurant_id'   => $data['restaurant_id'] ?? null, // keep for old data
                'total'           => $data['total'] + $data['delivery_charge'],
                'sub_total'       => $data['total'],
                'delivery_charge' => $data['delivery_charge'],
                'status'          => OrderStatus::PENDING,
                'order_type'      => $data['order_type'],
                'address'         => $address,
                'mobile'          => $data['mobile'],
                'lat'             => $latitude,
                'long'            => $longitude,
                'misc'            => json_encode(["remarks" => $data['remarks'] ?? '']),
                'payment_method'  => $data['payment_method'],
                'payment_status'  => $data['payment_status'],
                'paid_amount'     => $data['paid_amount'],
            ]);

            $orderId = $order->id;
            OrderHistory::create([
                'order_id'        => $orderId,
                'previous_status' => null,
                'current_status'  => OrderStatus::PENDING,
            ]);
     
            if (!blank($data['coupon_id'])) {
                Discount::create([
                    'order_id'  => $orderId,
                    'coupon_id' => $data['coupon_id'],
                    'user_id'   => auth()->user()->id,
                    'amount'    => $data['coupon_amount'],
                    'status'    => DiscountStatus::ACTIVE,
                ]);
            }
    
            if (!blank($data['items'])) {
                $orderLineItems = [];
                foreach ($data['items'] as $item) {
                    $optionTotal = 0;
                    if (isset($item['options']) && !blank($item['options'])) {
                        foreach ($item['options'] as $option) {
                            $optionTotal += $option['price'];
                        }
                    }
                    
                    // Determine item_type and item_id (unified)
                    $itemType = $item['item_type'] ?? null;
                    $itemId   = $item['item_id'] ?? null;
                    
                    // backward compatibility for old menu_item_id
                    if (empty($itemType) && isset($item['menu_item_id'])) {
                        $itemType = 'menu_item';
                        $itemId   = $item['menu_item_id'];
                    }
                    if (empty($itemType) && isset($item['product_id'])) {
                        $itemType = 'product';
                        $itemId   = $item['product_id'];
                    }
                    
                    $orderLineItems[] = [
                        'order_id'          => $orderId,
                        'item_type'         => $itemType,
                        'item_id'           => $itemId,
                        // keep old columns for backward compatibility
                        // 'restaurant_id'     => $item['restaurant_id'] ?? null,
                        // 'menu_item_id'      => $item['menu_item_id'] ?? null,
                        // 'product_id'        => $item['product_id'] ?? null,
                        'quantity'          => $item['quantity'],
                        'unit_price'        => $item['unit_price'],
                        'discounted_price'  => $item['discounted_price'] ?? 0,
                        'item_total'        => ($item['unit_price'] * $item['quantity']),
                        'menu_item_variation_id' => $item['menu_item_variation_id'] ?? null,
                        'options'           => json_encode($item['options'] ?? []),
                        'instructions'      => $item['instructions'] ?? null,
                        'options_total'     => $optionTotal,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ];
                }
                OrderLineItem::insert($orderLineItems);
                ResponseService::set([
                    'status'   => true,
                    'order_id' => $orderId,
                ]);
            } else {
                ResponseService::set(['message' => 'Items not found']);
                return ResponseService::response();
            }
    
            $order = Order::findOrFail($orderId);
            $order->misc = json_encode([
                'order_code' => 'ORD-' . MyString::code($orderId),
                'remarks'    => $data['remarks'] ?? '',
            ]);
            $order->save();
            
            if ($data['payment_status'] == PaymentStatus::PAID) {
                if ($data['payment_method'] != PaymentMethod::WALLET) {
                    $addFund = app(TransactionService::class)->addFund(0, $order->user->balance_id, $data['payment_method'], $order->total, $orderId);
                }
    
                if ($this->adminBalanceId != $order->user->balance_id) {
                    app(TransactionService::class)->payment($order->user->balance_id, $this->adminBalanceId, $order->total, $orderId);
                }
            }

            return ResponseService::response();
            
        } catch (\Exception $e) {
            \Log::error('Order Service Exception: '.$e->getMessage());
            \Log::error('File: '.$e->getFile());
            \Log::error('Line: '.$e->getLine());
    
            ResponseService::set([
                'status' => false,
                'message' => $e->getMessage()
            ]);
    
            return ResponseService::response();
        }
    }

    // -------------------------------------------------------------------
    // 7. ORDER UPDATE (unchanged)
    // -------------------------------------------------------------------
    public function orderUpdate(int $orderId, int $status)
    {
        // dd($orderId, $status);
        $orderStatus = (object) [
            'status'  => false,
            'message' => 'Not found',
        ];
        if ($status == OrderStatus::ACCEPT) {
            $orderStatus = $this->accept($orderId);
        } elseif ($status == OrderStatus::REJECT) {
            $orderStatus = $this->reject($orderId);
        } elseif ($status == OrderStatus::CANCEL) {
            $orderStatus = $this->cancel($orderId);
        } elseif ($status == OrderStatus::PROCESS) {
            $orderStatus = $this->process($orderId);
        } elseif ($status == OrderStatus::COMPLETED) {
            $orderStatus = $this->completed($orderId);
        }

        if ($orderStatus->status) {
            ResponseService::set([
                'status'           => $orderStatus->status,
                'order_id'         => $orderStatus->order_id,
                'order_history_id' => $orderStatus->order_history_id,
            ]);
        }
        return ResponseService::response();
    }
}