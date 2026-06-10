<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Restaurant;
use App\Models\Pharmacy;
use App\Models\Grocery;
use App\Models\Florist;
use App\Models\Product;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\Discount;
use App\Enums\OrderStatus;
use App\Enums\DiscountStatus;
use App\Enums\MenuItemStatus;
use App\Enums\Status;
use App\Http\Controllers\FrontendController;
use App\Http\Services\RatingsService;
use Illuminate\Http\Request;

class VendorController extends FrontendController
{
    protected $ratingsService;

    public function __construct(RatingsService $ratingsService)
    {
        parent::__construct();
        $this->ratingsService = $ratingsService;
    }

    public function show($type, $slug)
    {
        $vendor = null;
        $vendor_type = $type;
        $vendor_type_label = ucfirst($type);

        // ----- 1. Load vendor data based on type -----
        switch ($type) {
            case 'restaurant':
                $vendor = Restaurant::with('cuisines', 'media', 'qrCode')->where('slug', $slug)->first();
                break;
            case 'pharmacy':
                $vendor = Pharmacy::with('media')->where('slug', $slug)->first();
                break;
            case 'grocery':
                $vendor = Grocery::with('media')->where('slug', $slug)->first();
                break;
            case 'florist':
                $vendor = Florist::with('media')->where('slug', $slug)->first();
                break;
            default:
                abort(404);
        }

        // ----- 2. Load vendor‑specific data (menu items / products) -----
        if ($type == 'restaurant') {
            // Restaurant: load menu items with categories
            $this->data['categories'] = $this->getRestaurantCategories($vendor);
            $this->data['other_products'] = $this->getRestaurantOtherProducts($vendor);
            $this->data['categories_products'] = $this->getCategoriesProducts($vendor);
            $this->data['order_status'] = auth()->id() ? Order::where(['restaurant_id' => $vendor->id, 'status' => OrderStatus::COMPLETED, 'user_id' => auth()->id()])->get() : [];
            $this->data['vouchers'] = $this->getVouchers($vendor->id);
            $this->data['qrCode'] = $this->generateQrCode($vendor);
        } else {
            // Pharmacy / Grocery / Florist: load products from Product table
            $productCategory = $type; // 'pharmacy', 'grocery', 'florist'
            $this->data['products'] = Product::where('user_id', $vendor->user_id)
                ->where('product_category', $productCategory)
                ->where('status', Status::ACTIVE)
                ->get();
            $this->data['vouchers'] = []; // vouchers can be added later if needed
        }

        // ----- 3. Load common data (ratings) -----
        if ($type == 'restaurant') {
            $ratingInfo = $this->ratingsService->avgRating($vendor->id);
            $this->data['average_rating'] = $ratingInfo['avgRating'];
            $this->data['rating_user_count'] = $ratingInfo['countUser'];
            $this->data['ratings'] = \App\Models\RestaurantRating::with('user')
                ->where(['restaurant_id' => $vendor->id, 'status' => \App\Enums\RatingStatus::ACTIVE])
                ->paginate(5);
        } else {
            // For other vendors you can implement a polymorphic rating system later
            $this->data['average_rating'] = 0;
            $this->data['rating_user_count'] = 0;
            $this->data['ratings'] = collect();
        }

        // ----- 4. Base data for the view -----
        $this->data['vendor'] = $vendor;
        $this->data['vendor_type'] = $vendor_type;
        $this->data['vendor_type_label'] = $vendor_type_label;
        $this->data['currenttime'] = now()->format('H:i:s');

        return view('frontend.vendor.show', $this->data);
    }

    // -------------------------------------------------------------------
    // Restaurant specific helpers
    // -------------------------------------------------------------------
    private function getRestaurantCategories($restaurant)
    {
        $products = \App\Models\MenuItem::with('categories', 'media', 'variations', 'options')
            ->where(['restaurant_id' => $restaurant->id, 'status' => MenuItemStatus::ACTIVE])
            ->get();

        $categories = [];
        foreach ($products as $product) {
            foreach ($product->categories as $cat) {
                $categories[$cat->id] = $cat;
            }
        }
        return $categories;
    }

    private function getRestaurantOtherProducts($restaurant)
    {
        return \App\Models\MenuItem::with('categories', 'media', 'variations', 'options')
            ->where(['restaurant_id' => $restaurant->id, 'status' => MenuItemStatus::ACTIVE])
            ->get()
            ->filter(fn($p) => $p->categories->isEmpty());
    }

    private function getCategoriesProducts($restaurant)
    {
        $products = \App\Models\MenuItem::with('categories', 'media', 'variations', 'options')
            ->where(['restaurant_id' => $restaurant->id, 'status' => MenuItemStatus::ACTIVE])
            ->get();

        $categoriesProducts = [];
        foreach ($products as $product) {
            foreach ($product->categories as $cat) {
                $categoriesProducts[$cat->id][] = $product;
            }
        }
        return $categoriesProducts;
    }

    private function getVouchers($vendorId)
    {
        $today = now();
        $coupons = Coupon::where('to_date', '>=', $today)
            ->where('from_date', '<=', $today)
            ->where(function ($q) use ($vendorId) {
                $q->where('restaurant_id', $vendorId)->orWhere('restaurant_id', 0);
            })
            ->where('limit', '>', 0)
            ->get();

        $filtered = $coupons->filter(function ($coupon) {
            $used = Discount::where('coupon_id', $coupon->id)
                ->where('status', DiscountStatus::ACTIVE)
                ->count();
            return $used < $coupon->limit;
        });

        return $filtered->pluck('slug', 'restaurant_id')->toArray();
    }

    private function generateQrCode($restaurant)
    {
        // Your existing QR code generation logic (if needed)
        // For now return null or implement later
        return null;
    }

    private function getProductCategories($products)
    {
        // Products को category के हिसाब से group करें (यदि products table में category_id हो)
        // आपके पास फिलहाल product_category (string) है – उसी से group कर सकते हैं
        return $products->groupBy('product_category');
    }
}