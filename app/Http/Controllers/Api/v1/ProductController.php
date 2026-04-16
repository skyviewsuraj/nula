<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Enums\Status;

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
}