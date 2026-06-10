<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreVendorOrderRequest;
use App\Http\Requests\UpdateVendorOrderRequest;
use App\Enums\OrderTypeStatus;
use App\Http\Services\PushNotificationService;
use App\Models\User;
use Carbon\Carbon;
use App\Models\VendorOrder;
use App\Enums\OrderStatus;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\VendorOrderItem;
use Yajra\DataTables\DataTables;
use Spatie\Permission\Models\Role;
use App\Http\Requests\OrderRequest;
use App\Http\Services\VendorOrderService;
use App\Notifications\OrderUpdated;
use App\Http\Controllers\BackendController;

class VendorOrderController extends BackendController
{
    public function __construct()
    {
        parent::__construct();
        $this->data['siteTitle'] = 'Vendor Orders';
        $this->middleware('license-activate');
        $this->middleware(['permission:vendor-orders'])->only('index');
        $this->middleware(['permission:vendor-orders_create'])->only('create', 'store');
        $this->middleware(['permission:vendor-orders_edit'])->only('edit', 'update');
        $this->middleware(['permission:vendor-orders_delete'])->only('destroy');
        $this->middleware(['permission:vendor-orders_show'])->only('show');
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $orders = VendorOrder::orderowner()->orderBy('id', 'desc')->get();
        // $orders = VendorOrder::orderBy('id', 'desc')->get();
        // dd($orders->toArray());
        $this->data['total_order']     = $orders->count();
        $this->data['pending_order']   = $orders->where('status', OrderStatus::PENDING)->count();
        $this->data['process_order']   = $orders->where('status', OrderStatus::PROCESS)->count();
        $this->data['completed_order'] = $orders->where('status', OrderStatus::COMPLETED)->count();
        return view('admin.vendor-orders.index', $this->data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreVendorOrderRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $this->data['order'] = VendorOrder::orderowner()->findOrFail($id);
        $this->data['items'] = VendorOrderItem::with('product')->with('vendor')->where(['vendor_order_id' => $this->data['order']->id])->get();
        return view('admin.vendor-orders.view', $this->data);
    }
    public function delivery($id)
    {
        $this->data['order'] = VendorOrder::where('delivery_boy_id', '!=', null)->orderowner()->findOrFail($id);
        if (blank($this->data['order']->delivery)) {
            return redirect(route('admin.vendor-orders.index'))->withError('The delivery boy not found');
        }
        return view('admin.vendor-orders.delivery', $this->data);
    }
    
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(VendorOrder $vendorOrder)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateVendorOrderRequest $request, VendorOrder $vendorOrder)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(VendorOrder $vendorOrder)
    {
        //
    }

    public function getOrder(Request $request)
    {
        if (request()->ajax()) {
            if ( !empty($request->status) || !empty($request->code) || !empty($request->orderType || !empty($request->startDate)) ) {
                $startDate = $request->startDate;
                $endDate   = $request->endDate;
                $orderType = $request->orderType;
                $code      = $request->code;
                $status     = $request->status;
                $orders    = VendorOrder::where(function ($query) use (
                    $startDate,
                    $endDate,
                    $orderType,
                    $status,
                    $code
                ) {
                    if (!blank($status)) {
                        $query->where('status', $status);
                    }
                    if (!blank($code)) {
                        $query->where('misc->order_code', 'like', '%'.$code.'%');
                    }
                    if (!blank($orderType)) {
                        $query->where('order_type', $orderType);
                    }
                    if (!blank($startDate)) {
                        $startDate = Carbon::parse($startDate)->startOfDay()->toDateTimeString();
                        $endDate   = Carbon::parse(blank($endDate) ? $startDate : $endDate)->endOfDay()->toDateTimeString();
                        $query->whereBetween('created_at', [$startDate, $endDate]);
                    }
                })->latest()->orderowner()->orderBy('id', 'desc')->get();
            } else {
                $orders = VendorOrder::latest()->orderBy('id', 'desc')->orderowner()->get();
            }

            $i          = 1;
            $orderArray = [];
            if (!blank($orders)) {
                foreach ($orders as $order) {
                    $drop = '';
                    $statusData = false;
                    $activeStatus = 'Change Status';
                    foreach (trans("order_status") as $key => $status) {
                        if ($order->status == \App\Enums\OrderStatus::CANCEL && $order->status == \App\Enums\OrderStatus::REJECT) {
                            $statusColor = 'bg-danger ';
                        } elseif ($order->status == \App\Enums\OrderStatus::COMPLETED) {
                            $statusColor = 'bg-success';
                        } elseif ($order->status == \App\Enums\OrderStatus::PROCESS) {
                            $statusColor = 'bg-primary';
                        } else {
                            $statusColor = 'bg-warning';
                        }
                        if ($order->status == $key) {
                            $activeStatus = $status;
                        }
                    }
                    $this->getOrderStatus($order);
                    $this->showStatusReceiveForm($order);
                    if ($this->data['showReceive']) {
                        $statusData = true;
                        $drop .= '<a class="dropdown-item order-status-item border  rounded bg-warning text-light" href="' . route('admin.orders.product-receive-index', [$order->id, 10]) . '">Not Receive</a>';
                        $drop .= '<a class="dropdown-item order-status-item border  rounded bg-warning text-light" href="' . route('admin.orders.product-receive-index', [$order->id, 5]) . '">Receive</a>';
                    } elseif (!blank($this->data['orderStatusArray'])) {
                        $statusData = true;
                        foreach ($this->data['orderStatusArray'] as $key => $status) {
                            $drop .= '<a class="dropdown-item order-status-item border  rounded bg-warning text-light" href="' . route('admin.order.change-status', [$order->id, $key]) . '">' . $status . '</a>';
                        }
                    }
                    $orderArray[$i]          = $order;
                    $orderArray[$i]['setID'] = $order->order_code;
                    $orderArray[$i]['drop'] = $drop;
                    $orderArray[$i]['statusData'] = $statusData;
                    $orderArray[$i]['activeStatus'] = $activeStatus;
                    $orderArray[$i]['statusColor'] = $statusColor;
                    $i++;
                }
            }

            return Datatables::of($orderArray)
                ->addColumn('action', function ($order) {
                    $retAction = [];
                    $retAction['view'] = ['route' => route('admin.vendor-orders.show', $order),'permission' => 'orders_show'];
                    if ($order->delivery_boy_id && auth()->user()->id != $order->delivery_boy_id) {
                        $retAction['delivery'] = ['route' => route('admin.vendor-orders.delivery', $order),'permission' => 'orders_show'];
                    }
                    return action_button($retAction);
                })
                ->editColumn('user_id', function ($order) {
                    return (!blank($order->user) ? Str::limit(
                        $order->user->first_name . ' ' . $order->user->last_name,
                        20
                    ) : '');
                })
                ->editColumn('created_at', function ($order) {
                    return Carbon::parse($order->created_at)->format('d M Y, h:i A');
                })
                ->editColumn('business_category', function ($order) {
                    return (!blank($order->business_category) ? Str::limit($order->business_category, 20) : '');
                })
                ->editColumn('order_type', function ($order) {
                    return trans($order->getOrderTypeName);
                })
                ->editColumn('total', function ($order) {
                    return currencyFormat($order->total);
                })
                ->editColumn('status', function ($order) {
                    return trans($order->statusName);
                })
                ->editColumn('id', function ($order) {
                    return $order->setID;
                })->escapeColumns([])
                ->make(true);
        }
    }

    private function getOrderStatus($order)
    {
        $myRole      = auth()->user()->myrole;
        $allowStatus = [];

        if ($myRole == 2) {
            $allowStatus = [OrderStatus::CANCEL];
        } else if ($myRole == 3) {
            if ($order->status == OrderStatus::PENDING) {
                $allowStatus = [OrderStatus::ACCEPT, OrderStatus::REJECT];
            } elseif ($order->status == OrderStatus::ACCEPT) {
                if($order->order_type == OrderTypeStatus::PICKUP){
                    $allowStatus = [OrderStatus::COMPLETED];
                }else {
                    $allowStatus = [OrderStatus::PROCESS];
                }
            }
        } else if ($myRole == 4) {
            if ($order->status == OrderStatus::PROCESS) {
                $allowStatus = [];
            } elseif ($order->status == OrderStatus::ON_THE_WAY) {
                $allowStatus = [OrderStatus::COMPLETED];
            } elseif ($order->status == OrderStatus::COMPLETED) {
                $allowStatus = [];
            } else {
                $allowStatus = [OrderStatus::ON_THE_WAY, OrderStatus::COMPLETED];
            }
        }

        $orderStatusArray = [];
        if (!blank($allowStatus)) {
            foreach (trans('order_status') as $key => $status) {
                if (in_array($key, $allowStatus)) {
                    $orderStatusArray[$key] = $status;
                }
            }
        }
        $this->data['orderStatusArray'] = $orderStatusArray;
    }

    private function showStatusReceiveForm($order)
    {
        $myrole = auth()->user()->myrole;

        $showStatus = true;
        if ($myrole == 1 || $myrole == 4) {
            $showStatus = false;
        }

        $showReceive = false;
        if (($order->status == 15) && $myrole == 4) {
            $showStatus  = false;
            $showReceive = true;
        }

        if (($order->status == 17) && $myrole == 4) {
            $showStatus = true;
        }

        if (($order->status == 17) && $myrole == 3) {
            $showStatus = false;
        }

        $this->data['showStatus']  = $showStatus;
        $this->data['showReceive'] = $showReceive;
    }

    public function changeStatus($id, $status)
    {
        $order = VendorOrder::findOrFail($id);
        
        $vendorOrderService = app(VendorOrderService::class)->orderUpdate($order->id, $status);
        // dd($vendorOrderService);
        if ($vendorOrderService->status) {
    
            try {
                if ($status == OrderStatus::ACCEPT) {
                    $role  = Role::find(4);
                    $deliveryBoy    = User::role($role->name)->whereNotNull('device_token')->get();
                    $deliveryBoyWeb = User::role($role->name)->whereNotNull('web_token')->get();
                    if (!blank($deliveryBoy)) {
                        foreach ($deliveryBoy as $delivery) {
                            app(PushNotificationService::class)->sendNotificationOrderUpdate($order, $delivery,'deliveryboy');
                        }
                    }
                    if (!blank($deliveryBoyWeb)) {
                        foreach ($deliveryBoyWeb as $deliveryweb) {
                            app(PushNotificationService::class)->sendNotificationOrderUpdate($order, $deliveryweb,'deliveryboy');
                        }
                    }
                } else {
                    if (!blank($order->delivery_boy_id)) {
                        app(PushNotificationService::class)->sendNotificationOrderUpdate($order, $order->delivery,'deliveryboy');
                    }
                }
                
                app(PushNotificationService::class)->sendNotificationOrderUpdate($order, $order->user,'customer');
            } catch (\Exception $e) {}
            return redirect()->back()->withSuccess('Order successfully updated');
        } else {
            return redirect()->back()->withError($vendorOrderService->message);
        }
    }

    public function productReceiveIndex($id, $status)
    {
        $productReceive = app(VendorOrderService::class)->productReceive($id, $status);

        if ($productReceive->status) {
            return redirect(route('admin.vendor-orders.show', $id))->withSuccess('The Data Updated Successfully');
        } else {
            return redirect(route('admin.vendor-orders.show', $id))->withError($productReceive->message);
        }
    }
}
