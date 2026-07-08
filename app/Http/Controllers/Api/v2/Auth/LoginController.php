<?php

namespace App\Http\Controllers\Api\v2\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\v2\PrivateUserResource;
use App\Http\Resources\v2\VendorResource;
use App\Models\User;

class LoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['action']]);
    }

    public function action(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->only('email', 'password'));

        if (!$token) {
            return response()->json([
                'data'    => [],
                'message' => 'Invalid credentials',
                'status'  => 401,
            ], 401);
        }

        $user = auth('api')->user();
       
        $role = $request->role;
        // dd($user,$role);
        // Validate role if provided
        if ($role && ($role != $user->myrole)) {
            return response()->json([
                'data'    => [],
                'message' => "You don't have permission to login",
                'status'  => 401,
            ], 401);
        }

        // Check user status
        if ($user->status == UserStatus::INACTIVE) {
            auth('api')->logout();
            return response()->json([
                'data'    => [],
                'message' => 'Your account is inactive',
                'status'  => 401,
            ], 401);
        }

        $vendorResource = null;
        $waiter = 0;
        // dd($role == UserRole::RESTAURANTOWNER);
        // Determine vendor based on business_category (for restaurant-owner role)
        if ($role == UserRole::RESTAURANTOWNER) {
            $category = $user->business_category ?? 'Food';
            // dd($category);
            switch ($category) {
                case 'Food':
                case 'Restaurant':
                    $vendor = $user->restaurant;
                    break;
                case 'Pharmacy':
                    $vendor = $user->pharmacy;
                    break;
                case 'Florist':
                    $vendor = $user->florist;
                    break;
                case 'Grocery':
                    $vendor = $user->grocery;
                    break;
                default:
                    $vendor = null;
            }
            // dd($vendor);
            if ($vendor) {
                $vendorResource = new VendorResource($vendor);
            }
        } elseif ($role == UserRole::WAITER) {
            $waiter = $user->waiter->id ?? 0;
            if (!blank($user->waiter->restaurant)) {
                $vendorResource = new VendorResource($user->waiter->restaurant);
            }
        }

        return (new PrivateUserResource($user))
            ->additional([
                'token'    => $token,
                'vendor'   => $vendorResource,
                'waiter_id'=> $waiter,
            ]);
    }
}