<?php

namespace App\Http\Controllers\Api\v2;

use App\Http\Services\PushNotificationService;
use Carbon\Carbon;
use App\Models\Order;
use App\Models\Address;
use App\Enums\OrderStatus;
use App\Traits\ApiResponse;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\OrderHistory;
use Illuminate\Http\Request;
use App\Models\OrderLineItem;
use App\Enums\OrderTypeStatus;
use App\Models\MenuItemVariation;
use App\Http\Services\FileService;
use App\Http\Services\OrderService;
use App\Notifications\OrderCreated;
use App\Notifications\OrderUpdated;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use App\Http\Resources\v1\UserResource;
use App\Http\Resources\v1\OrderResource;
use App\Http\Services\TransactionService;
use Illuminate\Support\Facades\Validator;
use App\Notifications\NewShopOrderCreated;
use App\Http\Resources\v1\OrderApiResource;
use App\Http\Requests\Api\OrderStoreRequest;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    use ApiResponse;
    public $adminBalanceId = 1;
    /**
     * OrderController constructor.
     */
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function index()
    {
        $orders = Order::where('user_id', auth()->user()->id)
            ->orderBy('id', 'desc')
            ->with(['items.item', 'vendor']) 
            ->get();

        $orders->map(function ($order) {
            $order['status_name'] = trim(strip_tags(html_entity_decode(trans('order_status.' . $order->status))));
            $order['order_code'] = $order->order_code;
            $order['address'] = orderAddress($order->address);
            $order['order_type'] = (int)$order->order_type;
            $order['order_type_name'] = $order->getOrderType;
            $order['payment_method_name'] = trans('payment_method.' . $order->payment_method);
            $order['created_at_convert'] = food_date_format($order->created_at);
            $order['updated_at_convert'] = food_date_format($order->updated_at);
            $order['deliveryBoy'] = $order->delivery_boy_id ? new UserResource($order->delivery) : null;

            $order['vendor_type'] = $order->vendor_type;
            $order['vendor_id'] = (int)$order->vendor_id;
            $order['vendor_name'] = $order->vendor ? $order->vendor->name : null;

            foreach ($order->items as $item) {
                $item['created_at_convert'] = food_date_format($order->created_at);
                $item['updated_at_convert'] = food_date_format($order->updated_at);

                if ($item->item_type === 'menu_item' && $item->item) {
                    // Menu item (Restaurant)
                    $item['menuItem'] = [
                        'id' => $item->item->id,
                        'name' => $item->item->name,
                        'image' => $item->item->image,
                    ];
                    $item['product'] = null;
                } elseif ($item->item_type === 'product' && $item->item) {
                    // Product (Pharmacy, Grocery, Florist)
                    $item['product'] = [
                        'id' => $item->item->id,
                        'name' => $item->item->product_name,
                        'image' => $item->item->first_image,
                        'price' => $item->item->price,
                    ];
                    $item['menuItem'] = null;
                } else {
                    // Fallback for old data
                    $item['menuItem'] = $item->menuItem ? [
                        'id' => $item->menuItem->id,
                        'name' => $item->menuItem->name,
                        'image' => $item->menuItem->image,
                    ] : null;
                    $item['product'] = null;
                }
                // Keep variation/options if needed (already in $item)
            }

            return $order;
        });

        return new OrderResource($orders);
    }
   

    public function show($id)
    {
        try{
            $response = Order::where(['id' => $id, 'user_id' => auth()->user()->id])->latest()->with('items', 'invoice.transactions')->first();

            if($response == null){
                return $this->successResponse(['status'=> 200, 'message' => 'No available orders']);
            }
            $order= new OrderApiResource($response);
            return $this->successResponse(['status'=> 200, 'data' => $order]);
        } catch (\Exception $e){
            return response()->json([
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'trace' => $e->getTrace(),
            ]);
        }
    }

    /**
     * @param Request $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            // Custom validation (allow both old and new format)
            $validator = Validator::make($request->all(), [
                'total' => 'required|numeric',
                'delivery_charge' => 'required|numeric',
                'order_type' => 'required|in:1,2',
                'payment_type' => 'nullable|integer',
                'paid_amount' => 'nullable|numeric',
                'items' => 'required|array|min:1',
                // Backward compatibility fields (old app)
                'restaurant_id' => 'sometimes|required|integer',
                // New unified fields
                'vendor_type' => 'sometimes|required|string|in:food,pharmacy,grocery,florist',
                'vendor_id' => 'sometimes|required|integer',
                
                 'address_id' => 'nullable|integer|exists:addresses,id',
                'addressLabel' => 'nullable|string',
                'address' => 'nullable|string',
                'lat' => 'nullable|numeric',
                'long' => 'nullable|numeric',
                'apartment' => 'nullable|string',
            ]);
            // dd($validator,$validator->fails());
            if ($validator->fails()) {
                return response()->json(['status' => 422, 'message' => $validator->errors()], 422);
            }

            // Prepare unified order data
            $orderData = $this->prepareOrderData($request);
            // dd( $orderData);
            Log::info('Unified Order Request: ', $orderData);

            $orderService = app(OrderService::class)->order($orderData);

            if ($orderService->status) {
                $order = Order::find($orderService->order_id);

                // Send notifications (unified)
                try {
                    app(PushNotificationService::class)->NotificationForVendor($order, $order->vendor, 'vendor');
                    app(PushNotificationService::class)->NotificationForCustomer($order, $order->user, 'customer');
                    app(PushNotificationService::class)->NotificationForAppVendor($order, $order->vendor, 'vendor');
                    app(PushNotificationService::class)->NotificationForAppCustomer($order, $order->user, 'customer');
                } catch (\Exception $e) {
                    Log::error('Notification error: ' . $e->getMessage());
                }

                return response()->json([
                    'status'  => 200,
                    'message' => 'Order placed successfully.',
                    'data'    => $this->orderResponse($order),
                ], 200);
            } else {
                return response()->json([
                    'status'  => 422,
                    'message' => $orderService->message,
                ], 422);
            }
        } catch (\Exception $e) {
            Log::error('ORDER API ERROR: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'message' => 'Something went wrong',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Prepare unified order data from request (backward compatible)
     */
     private function prepareOrderData($request)
    {
        $data = $request->all();
    
        // 1. Convert old restaurant format to unified vendor
        if (isset($request->restaurant_id) && !isset($request->vendor_type)) {
            $restaurant = Restaurant::find($request->restaurant_id);
            if ($restaurant && $restaurant->user) {
                $data['vendor_type'] = 'food';
                $data['vendor_id'] = $restaurant->user->id;
            } else {
                $data['vendor_type'] = 'food';
                $data['vendor_id'] = null;
            }
        }
    
        // 2. Normalize address information
        $addressId = $request->address_id ?? null;
        $addressLabel = $request->addressLabel ?? null;
        $addressString = $request->address ?? null;
        $lat = $request->lat ?? null;
        $long = $request->long ?? null;
        $apartment = $request->apartment ?? '';
    
        if ($addressId) {
            // Saved address – fetch from DB
            $address = Address::find($addressId);
            // dd($address,$addressId);
            if ($address && $address->user_id == auth()->user()->id) {
                $data['addressLabel'] = $address->label_name;
                $data['address'] = $address->address;
                $data['lat'] = $address->latitude;
                $data['long'] = $address->longitude;
                $data['apartment'] = $address->apartment;
            } else {
                // Invalid address – fallback to empty
                $data['addressLabel'] = null;
                $data['address'] = $addressString ?? '';
                $data['lat'] = $lat ?? 0.0;
                $data['long'] = $long ?? 0.0;
                $data['apartment'] = $apartment;
            }
        } elseif ($addressLabel) {
            // Already set by frontend – use as is (the service will handle it)
            // But ensure lat/long are set if not present
            if (!$lat || !$long) {
                // Maybe we should fetch from DB if label is not 'current'
                if ($addressLabel != 'current') {
                    $address = Address::where('label_name', $addressLabel)
                        ->where('user_id', auth()->user()->id)
                        ->first();
                    if ($address) {
                        $data['lat'] = $address->latitude;
                        $data['long'] = $address->longitude;
                        $data['address'] = $address->address;
                        $data['apartment'] = $address->apartment;
                    }
                } else {
                    // 'current' but missing lat/long – use defaults
                    $data['lat'] = $lat ?? 0.0;
                    $data['long'] = $long ?? 0.0;
                    $data['address'] = $addressString ?? '';
                    $data['apartment'] = $apartment;
                }
            }
        } else {
            // No addressLabel, no address_id – check if we have direct address + lat/long
            if ($addressString && $lat && $long) {
                // Treat as new address – use 'current' mode
                $data['addressLabel'] = 'current';
                $data['address'] = $addressString;
                $data['lat'] = $lat;
                $data['long'] = $long;
                $data['apartment'] = $apartment;
            } else {
                // No address info – set empty
                $data['addressLabel'] = null;
                $data['address'] = $addressString ?? '';
                $data['lat'] = $lat ?? 0.0;
                $data['long'] = $long ?? 0.0;
                $data['apartment'] = $apartment;
            }
        }
    
        // 3. Convert items (unchanged)
        $unifiedItems = [];
        foreach ($request->items as $item) {
            if (isset($item['menu_item_id'])) {
                $unifiedItems[] = [
                    'item_type' => 'menu_item',
                    'item_id'   => $item['menu_item_id'],
                    'quantity'  => $item['quantity'],
                    'unit_price'=> $item['unit_price'],
                    'discounted_price' => $item['discounted_price'] ?? 0,
                    'options'   => $item['options'] ?? [],
                    'instructions' => $item['instructions'] ?? null,
                    'menu_item_variation_id' => $item['menu_item_variation_id'] ?? null,
                ];
            } elseif (isset($item['item_type']) && isset($item['item_id'])) {
                $unifiedItems[] = [
                    'item_type' => $item['item_type'],
                    'item_id'   => $item['item_id'],
                    'quantity'  => $item['quantity'],
                    'unit_price'=> $item['unit_price'],
                    'discounted_price' => $item['discounted_price'] ?? 0,
                    'options'   => $item['options'] ?? [],
                    'instructions' => $item['instructions'] ?? null,
                ];
            } else {
                continue; // skip invalid
            }
        }
        $data['items'] = $unifiedItems;
    
        // 4. Payment fields (unchanged)
        if (($request->paid_amount == '' || $request->paid_amount == 0) || $request->payment_method == PaymentMethod::CASH_ON_DELIVERY) {
            $data['paid_amount'] = 0;
            $data['payment_method'] = PaymentMethod::CASH_ON_DELIVERY;
            $data['payment_status'] = PaymentStatus::UNPAID;
        } else {
            $data['paid_amount'] = $request->paid_amount;
            $data['payment_method'] = $request->payment_type;
            $data['payment_status'] = PaymentStatus::PAID;
        }
    
        // 5. Ensure mandatory fields
        $data['user_id'] = auth()->user()->id;
        $data['total'] = $request->total;
        $data['delivery_charge'] = $request->delivery_charge;
        $data['order_type'] = $request->order_type;
        // If address is still missing, set a default
        if (!isset($data['address'])) {
            $data['address'] = $request->address ?? '';
        }
        $data['mobile'] = $request->mobile ?? '';
        $data['coupon_id'] = $request->coupon_id ?? null;
        $data['coupon_amount'] = $request->coupon_amount ?? null;
        $data['remarks'] = $request->remarks ?? '';
    
        return $data;
    }
    private function prepareOrderDataOld($request)
    {
        $data = $request->all();

        // Convert old format to unified if needed
        if (isset($request->restaurant_id) && !isset($request->vendor_type)) {
            // Old app: only restaurant_id
            $restaurant = Restaurant::find($request->restaurant_id);
            if ($restaurant && $restaurant->user) {
                $data['vendor_type'] = 'food';
                $data['vendor_id'] = $restaurant->user->id;
            } else {
                // fallback – should not happen
                $data['vendor_type'] = 'food';
                $data['vendor_id'] = null;
            }
        }

        // Convert items
        $unifiedItems = [];
        foreach ($request->items as $item) {
            if (isset($item['menu_item_id'])) {
                // Old format: menu_item
                $unifiedItems[] = [
                    'item_type' => 'menu_item',
                    'item_id'   => $item['menu_item_id'],
                    'quantity'  => $item['quantity'],
                    'unit_price'=> $item['unit_price'],
                    'discounted_price' => $item['discounted_price'] ?? 0,
                    'options'   => $item['options'] ?? [],
                    'instructions' => $item['instructions'] ?? null,
                    'menu_item_variation_id' => $item['menu_item_variation_id'] ?? null,
                ];
            } elseif (isset($item['item_type']) && isset($item['item_id'])) {
                // New unified format
                $unifiedItems[] = [
                    'item_type' => $item['item_type'],
                    'item_id'   => $item['item_id'],
                    'quantity'  => $item['quantity'],
                    'unit_price'=> $item['unit_price'],
                    'discounted_price' => $item['discounted_price'] ?? 0,
                    'options'   => $item['options'] ?? [],
                    'instructions' => $item['instructions'] ?? null,
                ];
            } else {
                // Invalid item – skip or throw error
                continue;
            }
        }
        $data['items'] = $unifiedItems;

        // Payment fields
        if (($request->paid_amount == '' || $request->paid_amount == 0) || $request->payment_method == PaymentMethod::CASH_ON_DELIVERY) {
            $data['paid_amount'] = 0;
            $data['payment_method'] = PaymentMethod::CASH_ON_DELIVERY;
            $data['payment_status'] = PaymentStatus::UNPAID;
        } else {
            $data['paid_amount'] = $request->paid_amount;
            $data['payment_method'] = $request->payment_type;
            $data['payment_status'] = PaymentStatus::PAID;
        }

        // Ensure required fields
        $data['user_id'] = auth()->user()->id;
        $data['total'] = $request->total;
        $data['delivery_charge'] = $request->delivery_charge;
        $data['order_type'] = $request->order_type;
        $data['address'] = $request->address ?? '';
        $data['mobile'] = $request->mobile ?? '';
        $data['coupon_id'] = $request->coupon_id ?? null;
        $data['coupon_amount'] = $request->coupon_amount ?? null;
        $data['remarks'] = $request->remarks ?? '';

        return $data;
    }

    private function orderResponse($order)
    {
        return ['order_id' => $order->id, 'total_amount' => $order->total ];
    }

    private function createShow($id)
    {
        $response = Order::where(['id' => $id, 'user_id' => auth()->user()->id])->latest()->with('items', 'invoice.transactions')->first();

        $response->setAttribute('status_name', trans('order_status.' . $response->status));
        $response->setAttribute('created_at_convert', $response->created_at->format('d M Y, h:i A'));
        $response->setAttribute('updated_at_convert', $response->updated_at->format('d M Y, h:i A'));
        $response->setAttribute('attachment', $response->image);

        if (isset($response['invoice'])) {
            $response['invoice']['created_at_convert'] = food_date_format($response['invoice']->created_at);
            $response['invoice']['updated_at_convert'] = food_date_format($response['invoice']->updated_at);
        }

        if (isset($response['invoice']) && isset($response['invoice']['transactions'])) {
            foreach ($response['invoice']['transactions'] as $transactionKey => $transaction) {
                $response['invoice']['transactions'][$transactionKey]['created_at_convert'] = food_date_format($transaction->created_at);
                $response['invoice']['transactions'][$transactionKey]['updated_at_convert'] = food_date_format($transaction->updated_at);
            }
        }

        if (isset($response['items'])) {
            foreach ($response['items'] as $itemKey => $item) {
                $response['items'][$itemKey]['created_at_convert'] = food_date_format($item->created_at);
                $response['items'][$itemKey]['updated_at_convert'] = food_date_format($item->updated_at);
                $response['items'][$itemKey]['options']            = json_decode($item->options);
                $response['items'][$itemKey]['product']['image']   = $item['product']->images ?? '';
                unset($response['items'][$itemKey]['product']['media']);
            }
        }
        return $response;
    }

    /**
     * @param Request $request
     * @param $id
     *
     * @return \Illuminate\Http\JsonResponse
     */

    public function update(Request $request, $id)
    {
        $status = [
            OrderStatus::CANCEL => 'Cancel'
        ];

        if((int) $id) {
            $order = Order::find($id);
            if(!blank($order)) {
                if(isset($status[$request->status])) {
                    $orderService = app(OrderService::class)->orderUpdate($id, $request->status);

                    if($orderService->status) {
                        try {
                            app(PushNotificationService::class)->sendNotificationOrderUpdate($order, $order->user,'customer');
                        } catch(\Exception $e) {

                        }
                        return response()->json([
                            'status'  => 200,
                            'message' => 'You order update successfully completed.',
                            'data'    => $orderService
                        ], 200);
                    } else {
                        return response()->json([
                            'status'  => 422,
                            'message' => $orderService->message
                        ], 422);
                    }
                } else {
                    return response()->json([
                        'status'  => 422,
                        'message' => 'The status not found',
                    ], 422);
                }
            } else {
                return response()->json([
                    'status'  => 422,
                    'message' => 'The order not found',
                ], 422);
            }
        } else {
            return response()->json([
                'status'  => 422,
                'message' => 'The order id not found',
            ], 422);
        }
    }

    public function orderPayment(Request $request)
    {
        if ( (int)$request->order_id ) {
            $order = Order::find($request->order_id);
            if ( !blank($order) ) {
                if($request->payment_method != PaymentMethod::CASH_ON_DELIVERY && $order->payment_status != PaymentStatus::PAID) {
                    if ( $request->payment_method != PaymentMethod::WALLET) {
                        app(TransactionService::class)->addFund(0, $order->user->balance_id, $order->payment_method, $order->total, $order->id);
                    }
                    if ( $this->adminBalanceId != $order->user->balance_id ) {
                        app(TransactionService::class)->payment($order->user->balance_id, $this->adminBalanceId, $order->total, $order->id);
                    }

                    $order->paid_amount    = $order->total;
                    $order->payment_method = $request->payment_method;
                    $order->payment_status = PaymentStatus::PAID;
                    $order->save();
                    return response()->json([
                        'status'  => 200,
                        'message' => 'Payment successfully complete',
                    ], 200);
                } else {
                    return response()->json([
                        'status'  => 422,
                        'message' => 'Select your correct payment method',
                    ], 422);
                }
            } else {
                return response()->json([
                    'status'  => 422,
                    'message' => 'The order not found',
                ], 422);
            }
        } else {
            return response()->json([
                'status'  => 422,
                'message' => 'The order id not found',
            ], 422);
        }
    }

    public function orderCancel( $id )
    {
        if ( $id ) {
            $order = Order::where([
                'user_id' => auth()->id(),
                'status'  => OrderStatus::PENDING
            ])->find($id);
            if ( !blank($order) ) {
                $orderService = app(OrderService::class)->cancel($id);
                if ( $orderService->status ) {
                    try {
                        app(PushNotificationService::class)->sendNotificationOrderUpdate($order, $order->user,'customer');

                    } catch(\Exception $e) {

                    }
                    return response()->json([
                        'status'  => 200,
                        'message' => 'You order cancel successfully',
                    ], 200);
                } else {
                    return response()->json([
                        'status'  => 422,
                        'message' => $orderService->message
                    ], 422);
                }
            } else {
                return response()->json([
                    'status'  => 422,
                    'message' => 'The order not found',
                ], 422);
            }
        } else {
            return response()->json([
                'status'  => 422,
                'message' => 'The order id not found',
            ], 422);
        }
    }

    public function attachment($id)
    {
        $order = Order::where(['id' => $id, 'user_id' => auth()->user()->id])->first();
        if (!blank($order)) {
            return response()->json([
                'data'    => $order->image,
                'status'  => 200,
                'message' => 'Success',
            ], 200);
        }
        return response()->json([
            'status'  => 401,
            'message' => 'Bad Request',
        ], 401);
    }
}
