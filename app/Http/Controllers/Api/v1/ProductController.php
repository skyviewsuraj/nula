<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Enums\Status;
use App\Models\User;
use App\Models\Pharmacy;
use App\Models\Grocery;
use App\Models\Florist;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    /**
     * Generic internal method to fetch products by category.
     */
    private function fetchByCategory(string $category)
    {
        $products = Product::where('product_category', $category)
            ->where('status', Status::ACTIVE)
            ->where('quantity', '>', 0)
            ->latest()
            ->get();

        if ($products->isEmpty()) {
            return response()->json([
                'status'  => false,
                'message' => ucfirst($category) . ' products not found',
                'data'    => []
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => ucfirst($category) . ' products fetched successfully',
            'data'    => $products
        ]);
    }

    private function fetchByVendor(string $user_id)
    {
        $products = Product::where('user_id', $user_id)
            ->where('status', Status::ACTIVE)
            ->where('quantity', '>', 0)
            ->latest()
            ->get();

        if ($products->isEmpty()) {
            return response()->json([
                'status'  => false,
                'message' =>  'Products not found',
                'data'    => []
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Products fetched successfully',
            'data'    => $products
        ]);
    }

    /**
     * GET /api/v1/pharmacy-products
     */
    public function getPharmacyProducts()
    {
        try {
            return $this->fetchByCategory('pharmacy');
        } catch (\Exception $e) {
            return $this->serverError($e);
        }
    }

    /**
     * GET /api/v1/grocery-products
     */
    public function getGroceryProducts()
    {
        try {
            return $this->fetchByCategory('grocery');
        } catch (\Exception $e) {
            return $this->serverError($e);
        }
    }

    /**
     * GET /api/v1/flocery-products
     */
    public function getFloceryProducts()
    {
        try {
            return $this->fetchByCategory('florist');
        } catch (\Exception $e) {
            return $this->serverError($e);
        }
    }

    /**
     * POST /api/v1/products
     * Generic endpoint — still supported (keeps backward compatibility).
     * Body: { "product_category": "pharmacy|grocery|flocery" }
     */
    public function getProducts(Request $request)
    {
        try {
            $request->validate([
                // 'product_category' => 'required|string|in:pharmacy,grocery,flocery',
                'user_id' => 'required|integer' // Add validation for user_id if needed
            ]);

            return $this->fetchByVendor(strtolower($request->user_id));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->validator->errors()->first(),
                'data'    => []
            ], 422);
        } catch (\Exception $e) {
            return $this->serverError($e);
        }
    }

    /**
     * Reusable 500 response.
     */
    private function serverError(\Exception $e)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Something went wrong',
            'error'   => $e->getMessage()
        ], 500);
    }


    public function getVendorProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|integer|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'data'    => []
            ], 422);
        }

        $vendorId = $request->vendor_id;

        // Get user and determine business category
        $user = User::find($vendorId);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Vendor not found',
                'data'    => []
            ], 404);
        }

        $businessCategory = strtolower($user->business_category ?? '');
        $validCategories = ['pharmacy', 'grocery', 'florist'];

        if (!in_array($businessCategory, $validCategories)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid vendor type',
                'data'    => []
            ], 400);
        }

        // Fetch the vendor model (Pharmacy/Grocery/Florist) associated with this user
        $vendorModel = null;
        switch ($businessCategory) {
            case 'pharmacy':
                $vendorModel = Pharmacy::where('user_id', $vendorId)->first();
                break;
            case 'grocery':
                $vendorModel = Grocery::where('user_id', $vendorId)->first();
                break;
            case 'florist':
                $vendorModel = Florist::where('user_id', $vendorId)->first();
                break;
        }
        // dd($vendorModel);
        if (!$vendorModel) {
            return response()->json([
                'status'  => false,
                'message' => 'Vendor details not found',
                'data'    => []
            ], 404);
        }

        // Fetch products
        $products = Product::where('user_id', $vendorId)
            ->where('product_category', $businessCategory)
            ->where('status', Status::ACTIVE)
            ->where('quantity', '>', 0)
            ->latest()
            ->get()
            ->map(function ($product) {
                return [
                    'id'          => $product->id,
                    'name'        => $product->product_name,
                    'price'       => $product->price,
                    'unit'        => $product->unit,
                    'quantity'    => $product->quantity,
                    'description' => $product->description,
                    'image'       => $product->first_image,
                ];
            });
            // dd($vendorModel);
        // Prepare vendor info (same structure as in getVendorsWithProducts)
        $vendorInfo = [
            'id'            => $vendorModel->id,
            'user_id'       => $vendorModel->user_id,
            'name'          => $vendorModel->name,
            'lat'           => $vendorModel->lat,
            'long'          => $vendorModel->long,
            'address'       => $vendorModel->address,
            'opening_time'  => $vendorModel->opening_time,
            'closing_time'  => $vendorModel->closing_time,
            'image'         => $vendorModel->userImage ?? $user->image, // fallback to user image
        ];

        return response()->json([
            'status'  => true,
            'message' => 'Products fetched successfully',
            'data'    => [
                'vendor'   => $vendorInfo,
                'products' => $products
            ]
        ], 200);
    }
}