<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Coupon;
use App\Models\Cuisine;
use App\Models\Discount;
use App\Models\Restaurant;
use App\Models\Pharmacy;
use App\Models\Grocery;
use App\Models\Florist;
use App\Enums\RestaurantStatus;
use App\Enums\PharmacyStatus;
use App\Enums\GroceryStatus;
use App\Enums\FloristStatus;
use App\Enums\Status;
use App\Http\Controllers\FrontendController;

class HomeController extends FrontendController
{
    public function __construct()
    {
        parent::__construct();
        $this->data['site_title'] = "Home";
    }


    public function index()
    {
        $this->data['vouchers'] = $this->getValidVouchers();
        $this->data['cuisines'] = $this->getActiveCuisines();
        $this->data['bestSellingCuisines'] = $this->getBestSellingCuisines();

        // अलग-अलग सेक्शन के लिए डेटा
        $this->data['bestSellingRestaurants'] = $this->getBestSellingRestaurants();
        $this->data['bestSellingPharmacies']  = $this->getBestSellingPharmacies();   // या getPopularPharmacies()
        $this->data['bestSellingGroceries']   = $this->getBestSellingGroceries();    // या getPopularGroceries()
        $this->data['bestSellingFlorists']    = $this->getBestSellingFlorists();     // या getPopularFlorists()

        $this->data['current_data'] = now()->format('H:i:s');
        return view('frontend.home', $this->data);
    }
    /**
     * Get all active vendors from all vendor types
     */
    private function getAllActiveVendors()
    {
        $vendors = collect();

        // Restaurants
        $restaurants = Restaurant::with('media')
            ->where('status', RestaurantStatus::ACTIVE)
            ->where('current_status', RestaurantStatus::ACTIVE)
            ->get()
            ->map(function ($item) {
                return (object)[
                    'id' => $item->id,
                    'type' => 'restaurant',
                    'type_label' => 'Restaurant',
                    'name' => $item->name,
                    'slug' => $item->slug,
                    'image' => $item->image,
                    'address' => $item->address,
                    'opening_time' => $item->opening_time,
                    'closing_time' => $item->closing_time,
                    'rating' => $item->avgRating($item->id)['avgRating'] ?? 0,
                    'rating_count' => $item->avgRating($item->id)['countUser'] ?? 0,
                    'vendor_model' => $item,
                ];
            });
        $vendors = $vendors->concat($restaurants);

        // Pharmacies
        $pharmacies = Pharmacy::with('media')
            ->where('status', PharmacyStatus::ACTIVE)
            ->where('current_status', PharmacyStatus::ACTIVE)
            ->get()
            ->map(function ($item) {
                return (object)[
                    'id' => $item->id,
                    'type' => 'pharmacy',
                    'type_label' => 'Pharmacy',
                    'name' => $item->name,
                    'slug' => $item->slug ?? $item->id, // if no slug
                    'image' => $item->image,
                    'address' => $item->address,
                    'opening_time' => $item->opening_time,
                    'closing_time' => $item->closing_time,
                    'rating' => $item->avgRating($item->id) ?? 0,
                    'rating_count' => 0, // modify if you have rating relation
                    'vendor_model' => $item,
                ];
            });
        $vendors = $vendors->concat($pharmacies);

        // Groceries
        $groceries = Grocery::with('media')
            ->where('status', GroceryStatus::ACTIVE)
            ->where('current_status', GroceryStatus::ACTIVE)
            ->get()
            ->map(function ($item) {
                return (object)[
                    'id' => $item->id,
                    'type' => 'grocery',
                    'type_label' => 'Grocery',
                    'name' => $item->name,
                    'slug' => $item->slug ?? $item->id,
                    'image' => $item->image,
                    'address' => $item->address,
                    'opening_time' => $item->opening_time,
                    'closing_time' => $item->closing_time,
                    'rating' => $item->avgRating($item->id) ?? 0,
                    'rating_count' => 0,
                    'vendor_model' => $item,
                ];
            });
        $vendors = $vendors->concat($groceries);

        // Florists
        $florists = Florist::with('media')
            ->where('status', FloristStatus::ACTIVE)
            ->where('current_status', FloristStatus::ACTIVE)
            ->get()
            ->map(function ($item) {
                return (object)[
                    'id' => $item->id,
                    'type' => 'florist',
                    'type_label' => 'Florist',
                    'name' => $item->name,
                    'slug' => $item->slug ?? $item->id,
                    'image' => $item->image,
                    'address' => $item->address,
                    'opening_time' => $item->opening_time,
                    'closing_time' => $item->closing_time,
                    'rating' => $item->avgRating($item->id) ?? 0,
                    'rating_count' => 0,
                    'vendor_model' => $item,
                ];
            });
        $vendors = $vendors->concat($florists);

        // Optional: order by popularity (you can add order counter later)
        return $vendors->shuffle(); // or sortByDesc('rating')
    }
    private function getPopularPharmacies()
    {
        return Pharmacy::with('media')
            ->where('pharmacies.status', PharmacyStatus::ACTIVE)
            ->where('pharmacies.current_status', PharmacyStatus::ACTIVE)
            ->take(8)
            ->get();
    }
    
    private function getValidVouchers()
    {
        $coupons = Coupon::where('to_date', '>=', now()->format('Y-m-d h:i:s'))
            ->where('from_date', '<=', now()->format('Y-m-d h:i:s'))
            ->where('restaurant_id', '!=', 0)
            ->where('limit', '>', 0)
            ->get();

        $filteredCoupons = $coupons->filter(function ($coupons) {
            $totalUsed = Discount::where('coupon_id', $coupons->id)
                ->where('status', Status::ACTIVE)
                ->count();

            return $totalUsed < $coupons->limit;
        });

        return (array) $filteredCoupons->pluck('slug', 'restaurant_id');
    }


    private function getBestSellingRestaurants()
    {
        return Restaurant::with('media')
            ->leftJoin('orders', 'orders.restaurant_id', '=', 'restaurants.id')
            ->leftJoin('restaurant_ratings', 'restaurant_ratings.restaurant_id', '=', 'restaurants.id')
            ->where('restaurants.status', RestaurantStatus::ACTIVE)
            ->where('restaurants.current_status', RestaurantStatus::ACTIVE)
            ->select('restaurants.*')
            ->selectRaw('COUNT(orders.id) as orders_count')
            ->selectRaw('COUNT(restaurant_ratings.id) as rating_count')
            ->groupBy('restaurants.id')
            ->orderByDesc('orders_count')
            ->take(8)
            ->get();
    }
    private function getBestSellingPharmacies()
    {
        return Pharmacy::with('media')
            ->leftJoin('orders', function ($join) {
                $join->on('orders.vendor_id', '=', 'pharmacies.user_id')
                    ->where('orders.vendor_type', 'pharmacy');
            })
            ->where('pharmacies.status', PharmacyStatus::ACTIVE)
            ->where('pharmacies.current_status', PharmacyStatus::ACTIVE)
            ->select('pharmacies.*')
            ->selectRaw('COUNT(orders.id) as orders_count')
            ->groupBy('pharmacies.id')
            ->orderByDesc('orders_count')
            ->take(8)
            ->get();
    }

    // Most Visited Groceries
    private function getBestSellingGroceries()
    {
        return Grocery::with('media')
            ->leftJoin('orders', function ($join) {
                $join->on('orders.vendor_id', '=', 'groceries.user_id')
                    ->where('orders.vendor_type', 'grocery');
            })
            ->where('groceries.status', GroceryStatus::ACTIVE)
            ->where('groceries.current_status', GroceryStatus::ACTIVE)
            ->select('groceries.*')
            ->selectRaw('COUNT(orders.id) as orders_count')
            ->groupBy('groceries.id')
            ->orderByDesc('orders_count')
            ->take(8)
            ->get();
    }

    // Most Visited Florists
    private function getBestSellingFlorists()
    {
        return Florist::with('media')
            ->leftJoin('orders', function ($join) {
                $join->on('orders.vendor_id', '=', 'florists.user_id')
                    ->where('orders.vendor_type', 'florist');
            })
            ->where('florists.status', FloristStatus::ACTIVE)
            ->where('florists.current_status', FloristStatus::ACTIVE)
            ->select('florists.*')
            ->selectRaw('COUNT(orders.id) as orders_count')
            ->groupBy('florists.id')
            ->orderByDesc('orders_count')
            ->take(8)
            ->get();
    }

    private function getBestSellingCuisines()
    {
        return $this->data['cuisines']->map(function ($cuisine) {
            $cuisine->order_counter = $cuisine->restaurants->sum(function ($restaurant) {
                return $restaurant->orders->count();
            });
            return $cuisine;
        })->sortByDesc('order_counter')->take(8);
    }

    private function getActiveCuisines()
    {
        return $this->data['cuisines'] = Cuisine::with(['restaurants.orders', 'media'])
            ->where('status', Status::ACTIVE)
            ->get();
    }
    
    public function restaurantRegister(){
        return view('auth.restaurant-register');
    }
}
