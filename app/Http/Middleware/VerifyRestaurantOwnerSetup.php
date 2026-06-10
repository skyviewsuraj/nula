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

        if ($user->myrole == UserRole::RESTAURANTOWNER) {

            $businessCategory = strtolower(trim($user->business_category ?? ''));

            if (empty($businessCategory)) {
                $businessCategory = 'food';
            }

            $config = [
                'food' => [
                    'relation' => 'restaurant',
                    'route'    => 'admin.restaurants.index',
                    'allowed'  => [
                        'admin.restaurants.*',
                        'admin.restaurant.*',
                    ],
                    'message'  => 'Please complete your restaurant information first'
                ],
                'florist' => [
                    'relation' => 'florist',
                    'route'    => 'admin.florists.index',
                    'allowed'  => [
                        'admin.florists.*'
                    ],
                    'message'  => 'Please complete your florist information first'
                ],
                'pharmacy' => [
                    'relation' => 'pharmacy',
                    'route'    => 'admin.pharmacies.index',
                    'allowed'  => [
                        'admin.pharmacies.*'
                    ],
                    'message'  => 'Please complete your pharmacy information first'
                ],
                'grocery' => [
                    'relation' => 'grocery',
                    'route'    => 'admin.groceries.index',
                    'allowed'  => [
                        'admin.groceries.*'
                    ],
                    'message'  => 'Please complete your grocery information first'
                ],
            ];

            $current = $config[$businessCategory] ?? $config['food'];

            $relationName = $current['relation'];
            $businessData = $user->$relationName ?? null;

            if (! $businessData || ! ($businessData->id ?? null)) {

                $allowedRoutes = $current['allowed'] ?? [];

                // safety: force array
                if (!is_array($allowedRoutes)) {
                    $allowedRoutes = [$allowedRoutes];
                }

                $hasAccess = false;

                foreach ($allowedRoutes as $routePattern) {
                    if ($request->routeIs($routePattern)) {
                        $hasAccess = true;
                        break;
                    }
                }

                if (! $hasAccess) {
                    return redirect()
                        ->route($current['route'])
                        ->with('error', $current['message']);
                }
            }
        }

        return $next($request);
    }
}