<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PharmacyProduct;
use App\Enums\Status;
use App\Models\Pharmacy;
use App\Models\Florist;
use App\Models\Grocery;
use App\Models\Product;

use Illuminate\Support\Facades\Validator;

class VendorController extends Controller
{
    /**
     * Get vendors with their products by business category
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getVendorsWithProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_category' => 'required|in:Pharmacy,Grocery,Florist'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $category = $request->business_category;
        $vendors = [];

        switch ($category) {
            case 'Pharmacy':
                $vendorModels = Pharmacy::where('status', Status::ACTIVE)->get();
                $productCategory = 'pharmacy';
                break;
            case 'Grocery':
                $vendorModels = Grocery::where('status', Status::ACTIVE)->get();
                $productCategory = 'grocery';
                break;
            case 'Florist':
                $vendorModels = Florist::where('status', Status::ACTIVE)->get();
                $productCategory = 'florist';
                break;
            default:
                return response()->json(['status' => 422, 'message' => 'Invalid category'], 422);
        }

        if ($vendorModels->isEmpty()) {
            return response()->json([
                'status'  => 404,
                'message' => 'No vendors found for ' . $category,
                'data'    => []
            ], 404);
        }

        foreach ($vendorModels as $vendor) {
            // Fetch products for this vendor
            $products = Product::where('user_id', $vendor->user_id)
                ->where('product_category', $productCategory)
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

            $vendors[] = [
                'id'        => $vendor->id,
                'user_id'   => $vendor->user_id,
                'name'      => $vendor->name,
                'lat'       => $vendor->lat,
                'long'      => $vendor->long,
                'address'   => $vendor->address,
                'opening_time' => $vendor->opening_time,
                'closing_time' => $vendor->closing_time,
                'image'     => $vendor->userImage, // accessor from model (if exists)
                'products'  => $products,
            ];
        }

        return response()->json([
            'status'  => 200,
            'message' => 'Vendors with products fetched successfully',
            'data'    => $vendors
        ]);
    }

    public function getVendorList(Request $request)
    {
        $rules=[
            'business_category'=> 'required'
        ];
        $validator = Validator::make($request->all(), $rules);
    
            if (!$validator->fails()) {
                if($request->business_category=='Pharmacy')
                {
                    $pharmacyList=Pharmacy::select('id','user_id','name','lat','long')->where('status',5)->get();
                    if($pharmacyList)
                    {
                        foreach($pharmacyList as $key=>$value)
                        {
                            $pharmacyList[$key]->image=$value->userImage;
                        }
                        return response()->json([
                            'status' => 200,
                            'data' => $pharmacyList,
                            'message' => 'Success'
                        ]);
                    }else{
                        return response()->json([
                            'status'  => 422,
                            'message' => 'No record found.',
                        ], 422);
                    }
                }
                if($request->business_category=='Grocery')
                {
                    $groceryList=Grocery::select('id','user_id','name','lat','long')->where('status',5)->get();
                    if($groceryList)
                    {
                        foreach($groceryList as $g_key=>$g_value)
                        {
                            $groceryList[$g_key]->image=$g_value->userImage;
                        }
                        return response()->json([
                            'status' => 200,
                            'data' => $groceryList,
                            'message' => 'Success'
                        ]);
                    }else{
                        return response()->json([
                            'status'  => 422,
                            'message' => 'No record found.',
                        ], 422);
                    }
                }
                if($request->business_category=='Florist')
                {
                    $floristList=Florist::select('id','user_id','name','lat','long')->where('status',5)->get();
                    if($floristList)
                    {
                        foreach($floristList as $f_key=>$f_value)
                        {
                            $floristList[$f_key]->image=$f_value->userImage;
                        }
                        return response()->json([
                            'status' => 200,
                            'data' => $floristList,
                            'message' => 'Success'
                        ]);
                    }else{
                        return response()->json([
                            'status'  => 422,
                            'message' => 'No record found.',
                        ], 422);
                    }
                }
            } else {
                return response()->json([
                    'status'  => 422,
                    'message' => $validator->errors(),
                ], 422);
            }
    }
}
