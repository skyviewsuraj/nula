<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PharmacyProduct;
use App\Enums\Status;
use App\Models\Pharmacy;
use App\Models\Florist;
use App\Models\Grocery;
use Illuminate\Support\Facades\Validator;

class PharmacyController extends Controller
{
    public function getProducts(){
        try {
            $pharmacyProduct = PharmacyProduct::where('status', Status::ACTIVE)->where('quantity', '>', 0)->latest()->get();
            if ($pharmacyProduct->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'No products found',
                    'data' => []
                ]);
            }

            return response()->json([
                'status' => true,
                'message' => 'Products fetched successfully',
                'data' => $pharmacyProduct
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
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
