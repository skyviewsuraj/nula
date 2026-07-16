<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BackendController;
use App\Models\DriverLocationHistory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;

class DeliveryBoyMapController extends BackendController
{
    public function __construct()
    {
        parent::__construct();
        $this->data['siteTitle'] = 'Delivery Boys Map';
        $this->middleware(['permission:delivery-boys_show']);
    }

    public function index()
    {
        return view('admin.delivery-boy.map', $this->data);
    }

    /**
     * Get delivery boys data for map
     */
    public function getDrivers(Request $request)
    {
        try {
            $role = Role::find(4);
            if (!$role) {
                return response()->json([
                    'success' => false,
                    'message' => 'Delivery boy role not found'
                ], 404);
            }

            $drivers = User::role($role->name)
                ->with(['currentOrders' => function($query) {
                    $query->whereIn('status', [1, 2, 3, 4]); // Pending, Accept, Process, On The Way
                }])
                ->select('id', 'first_name', 'last_name', 'email', 'phone', 
                        'current_lat', 'current_lng', 'last_location_update', 
                        'driver_status', 'status as account_status')
                ->whereNotNull('current_lat')
                ->whereNotNull('current_lng')
                ->get();

            $driverData = $drivers->map(function ($driver) {
                // Check if location is stale (more than 5 minutes)
                $isLocationStale = true;
                if ($driver->last_location_update) {
                    try {
                        // The cast should handle this, but use Carbon just in case
                        $lastUpdate = $driver->last_location_update instanceof \Carbon\Carbon 
                            ? $driver->last_location_update 
                            : \Carbon\Carbon::parse($driver->last_location_update);
                        $isLocationStale = $lastUpdate->diffInMinutes(now()) > 5;
                    } catch (\Exception $e) {
                        Log::warning('Error parsing last_location_update for driver ' . $driver->id);
                    }
                }

                return [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'phone' => $driver->phone,
                    'email' => $driver->email,
                    'lat' => (float) $driver->current_lat,
                    'lng' => (float) $driver->current_lng,
                    'driver_status' => $driver->driver_status ?? 'offline',
                    'driver_status_label' => $this->getStatusLabel($driver->driver_status ?? 'offline'),
                    'driver_status_color' => $this->getStatusColor($driver->driver_status ?? 'offline'),
                    'account_status' => $driver->account_status,
                    'is_active' => $driver->account_status == 1,
                    'is_location_stale' => $isLocationStale,
                    'last_location_update' => $driver->last_location_update 
                        ? ($driver->last_location_update instanceof \Carbon\Carbon 
                            ? $driver->last_location_update->format('Y-m-d H:i:s')
                            : \Carbon\Carbon::parse($driver->last_location_update)->format('Y-m-d H:i:s'))
                        : null,
                    'orders_count' => $driver->currentOrders->count(),
                    'current_order' => $driver->currentOrders->first() ? [
                        'id' => $driver->currentOrders->first()->id,
                        'code' => $driver->currentOrders->first()->order_code ?? 'N/A',
                        'status' => $driver->currentOrders->first()->status,
                    ] : null,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $driverData,
                'total' => $driverData->count(),
                'online' => $driverData->where('driver_status', 'online')->count(),
                'on_delivery' => $driverData->where('driver_status', 'on_delivery')->count(),
                'offline' => $driverData->where('driver_status', 'offline')->count(),
                'break' => $driverData->where('driver_status', 'break')->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching drivers: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching driver data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single driver's location history
     */
    public function getDriverHistory(Request $request, $id)
    {
        try {
            $date = $request->date ?? now()->toDateString();
            $user = User::findOrFail($id);

            $history = DriverLocationHistory::where('user_id', $id)
                ->whereDate('recorded_at', $date)
                ->orderBy('recorded_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $history->map(function ($item) {
                    return [
                        'lat' => (float) $item->lat,
                        'lng' => (float) $item->lng,
                        'time' => $item->recorded_at instanceof \Carbon\Carbon 
                            ? $item->recorded_at->format('Y-m-d H:i:s')
                            : \Carbon\Carbon::parse($item->recorded_at)->format('Y-m-d H:i:s'),
                        'speed' => $item->speed ? (float) $item->speed : null,
                        'heading' => $item->heading ? (float) $item->heading : null,
                    ];
                }),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                ],
                'date' => $date,
                'total_points' => $history->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching driver history: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get status label
     */
    private function getStatusLabel($status)
    {
        $statuses = [
            'online' => 'Online',
            'offline' => 'Offline',
            'on_delivery' => 'On Delivery',
            'break' => 'On Break',
        ];
        return $statuses[$status] ?? 'Offline';
    }

    /**
     * Get status color
     */
    private function getStatusColor($status)
    {
        $colors = [
            'online' => '#22c55e',
            'offline' => '#9ca3af',
            'on_delivery' => '#f59e0b',
            'break' => '#eab308',
        ];
        return $colors[$status] ?? '#9ca3af';
    }
}