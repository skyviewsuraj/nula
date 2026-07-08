<?php

namespace App\Http\Controllers\Api\v2\Auth;

use App\Models\User;
use App\Models\Report;
use App\Models\Address;
use App\Enums\AddressType;
use App\Enums\OrderStatus;
use App\Enums\RatingStatus;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use App\Models\RestaurantRating;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use Illuminate\Support\Facades\File;
use App\Http\Resources\v2\MeResource;
use App\Http\Services\ComplaintService;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\Api\ProfileUpdateRequest;
use App\Http\Requests\Api\PasswordUpdateRequest;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class MeController extends Controller
{
    use ApiResponse;
    public function __construct()
    {
        $this->middleware(['auth:api'])->except('refresh');
    }



    public function action(Request $request)
    {
        try {
            $data = new MeResource($request->user());
            // dd($data);
        } catch (\Exception $e) {
            return response()->json([
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'trace' => $e->getTrace(),
            ]);
        }

        return $this->successResponse($data);
    }

    
}
