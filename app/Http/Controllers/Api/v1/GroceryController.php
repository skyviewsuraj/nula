<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GroceryProduct;
use App\Enums\Status;

class GroceryController extends Controller
{
    public function getProducts(){
        try {
            $groceryProduct = GroceryProduct::where('status', Status::ACTIVE)->where('quantity', '>', 0)->latest()->get();
            if ($groceryProduct->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'No products found',
                    'data' => []
                ]);
            }

            return response()->json([
                'status' => true,
                'message' => 'Products fetched successfully',
                'data' => $groceryProduct
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
