<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\DriverLocationHistory;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DriverLocationController extends Controller
{
    use ApiResponse;

    public function __construct()
    {
        $this->middleware('auth:api');
    }

    /**
     * Update driver location
     */
    public function updateLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'speed' => 'nullable|numeric',
            'heading' => 'nullable|numeric|between:0,360',
            'driver_status' => 'nullable|in:online,offline,on_delivery,break',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors()->first(), 422);
        }
        
        $user = auth()->user();
        // dd($request->all(),$validator,$user,$user->myrole );

        // Check if user is a delivery boy
        if ($user->myrole != 4) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $user->updateLocation(
            $request->lat,
            $request->lng,
            $request->speed,
            $request->heading
        );

        // Update driver status if provided
        if ($request->has('driver_status')) {
            $user->driver_status = $request->driver_status;
            $user->save();
        }

        return $this->successResponse([
            'message' => 'Location updated successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'current_lat' => $user->current_lat,
                'current_lng' => $user->current_lng,
                'driver_status' => $user->driver_status,
                'last_location_update' => $user->last_location_update,
            ]
        ]);
    }

    /**
     * Update driver status only
     */
    public function updateStatus(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'driver_status' => 'required|in:online,offline,on_delivery,break',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors()->first(), 422);
        }

        $user = auth()->user();
        // dd($user);
        if ($user->myrole != 4) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $user->driver_status = $request->driver_status;
        $user->save();

        return $this->successResponse([
            'message' => 'Status updated successfully',
            'driver_status' => $user->driver_status,
        ]);
    }

    /**
     * Get driver's location history for a date
     */
    public function getHistory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'nullable|date',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors()->first(), 422);
        }

        $userId = $request->user_id ?? auth()->id();
        $date = $request->date ?? now()->toDateString();

        $user = User::find($userId);
        if (!$user || $user->myrole != 4) {
            return $this->errorResponse('Delivery boy not found', 404);
        }

        $history = DriverLocationHistory::where('user_id', $userId)
            ->whereDate('recorded_at', $date)
            ->orderBy('recorded_at', 'asc')
            ->get();

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
            'date' => $date,
            'history' => $history->map(function ($item) {
                return [
                    'lat' => $item->lat,
                    'lng' => $item->lng,
                    'speed' => $item->speed,
                    'heading' => $item->heading,
                    'time' => $item->recorded_at->format('Y-m-d H:i:s'),
                    'formatted_time' => $item->recorded_at->format('h:i A'),
                ];
            }),
        ]);
    }
}