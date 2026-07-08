<?php

namespace App\Http\Controllers\Api\v2;

use App\Enums\DeliveryHistoryStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderTypeStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\DeliveryboyOrderResource;
use App\Http\Resources\v1\NotificationOrderResource;
use App\Http\Resources\v2\OrderApiResource;
use App\Http\Services\OrderService;
use App\Models\DeliveryBoyAccount;
use App\Models\DeliveryStatusHistories;
use App\Models\Order;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NotificationOrderController extends Controller
{
    use ApiResponse;

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    

    public function show($id)
    {
        try {
            $response = Order::where(['id' => $id, 'order_type' => OrderTypeStatus::DELIVERY])
                ->latest()
                ->with('items', 'items.menuItem', 'items.variation', 'invoice.transactions', 'vendor','user')
                ->first();

            if ($response == null) {
                return $this->successResponse(['status' => 200, 'message' => 'No available orders']);
            }
            $order = new OrderApiResource($response);
            return $this->successResponse(['status' => 200, 'data' => $order]);
        } catch (\Exception $e) {
            return response()->json([
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
                'trace'     => $e->getTrace(),
            ]);
        }
    }

   

}
