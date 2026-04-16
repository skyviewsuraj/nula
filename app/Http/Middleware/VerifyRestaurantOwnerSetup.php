<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Enums\UserRole;

class VerifyRestaurantOwnerSetup
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (! $user) {
            return $next($request);
        }

        $excludedRouteNames = [
            'admin.restaurants.create',
            'admin.restaurants.store',
            'admin.restaurants.edit',
            'admin.restaurants.update',
            'admin.restaurants.index',
            'admin.restaurant.restaurant-store',
            
            'admin.index.grocery',
            'admin.add.grocery',
            'admin.store.grocery',
            'admin.edit.grocery',
            'admin.update.grocery',
            'admin.change.status.grocery',
            
            'admin.index.pharmacy',
            'admin.add.pharmacy',
            'admin.store.pharmacy',
            'admin.edit.pharmacy',
            'admin.update.pharmacy',
            'admin.change.status.pharmacy',

            'admin.florists.index',
            'admin.florists.create',
            'admin.florists.store',
            'admin.florists.edit',
            'admin.florists.update',
            
            // 'admin.products.index',
            // 'admin.products.create',
            // 'admin.products.store',
            // 'admin.products.edit',
            // 'admin.products.update',
            // 'admin.change.status.products',
        ];

        $routeName = $request->route() ? $request->route()->getName() : null;
        // dd($routeName);

        if ($routeName && in_array($routeName, $excludedRouteNames, true)) {
            return $next($request);
        }
        // dd(auth()->user()->business_category);
        // if ($user->myrole == UserRole::RESTAURANTOWNER) {
        //     $restaurant = $user->restaurant ?? null;
        //     // if((auth()->user()->business_category !='') && (auth()->user()->business_category !='Food'))
        //     // {
        //     //     return $next($request);
        //     // }
        //     if (! $restaurant || ! ($restaurant->id ?? null)) {
        //         return redirect()->route('admin.restaurants.index')->withError('Please complete the restaurant information first');
        //     }
        // }

        if ($user->myrole == UserRole::RESTAURANTOWNER) {

            $businessCategory = strtolower($user->business_category);
            $routes = [
                'food'     => 'admin.restaurants.index',
                'florist'  => 'admin.florists.index',
                'pharmacy' => 'admin.pharmacies.index',
                'grocery'  => 'admin.groceries.index',
            ];

            $messages = [
                'food'     => 'Please complete your restaurant information first',
                'florist'  => 'Please complete your florist information first',
                'pharmacy' => 'Please complete your pharmacy information first',
                'grocery'  => 'Please complete your grocery information first',
            ];

            
            $relationMap = [
                'food'     => 'restaurant',
                'florist'  => 'florist',
                'pharmacy' => 'pharmacy',
                'grocery'  => 'grocery',
            ];
            // dd($businessCategory,$routes,$messages,$relationMap[$businessCategory] ?? null);

            $relationName = $relationMap[$businessCategory] ?? null;
            $route        = $routes[$businessCategory] ?? 'admin.restaurants.index';
            $message      = $messages[$businessCategory] ?? 'Please complete your business setup first';
            // dd($relationName,$route,$message);

            $businessData = $relationName ? $user->$relationName : null;
            // dd($businessData,$relationName);
            if (! $businessData || ! ($businessData->id ?? null)) {
                return redirect()->route($route)->withError($message);
            }
        }
    
        return $next($request);
    }
}
