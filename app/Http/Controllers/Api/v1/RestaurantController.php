<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\Order;
use App\Models\Coupon;
use App\Models\Discount;
use App\Models\TimeSlot;
use App\Enums\OrderStatus;
use App\Models\Restaurant;
use App\Enums\RatingStatus;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use App\Enums\DiscountStatus;
use App\Enums\MenuItemStatus;
use App\Models\RestaurantRating;
use App\Http\Services\RatingsService;
use App\Http\Services\RestaurantService;
use App\Http\Resources\v1\CouponResource;
use App\Http\Resources\v1\RatingResource;
use App\Http\Controllers\BackendController;
use App\Http\Resources\v1\MenuItemResource;
use App\Http\Resources\v1\RestaurantResource;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Models\Otp;
use Carbon\Carbon;
use Spatie\Permission\Models\Role;


class RestaurantController extends BackendController
{
    use ApiResponse;
    protected  $restaurantService;

    public function __construct(RestaurantService $restaurantService)
    {
        parent::__construct();
        $this->data['siteTitle'] = 'Restaurants';
        // $this->middleware('auth:api');
        $this->middleware('auth:api')->except([
            'registerAccount',
            'verifyEmailOtp'
        ]);
        $this->restaurantService = $restaurantService;
    }
    /**
     * Display a listing of the resource.
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index($id = null, $status = null, $applied = null)
    {
        try {
            $restaurants = $this->restaurantService->getallrestaurant($id, $status, $applied);
            return $this->successResponse(['status' => 200, 'data' => RestaurantResource::collection($restaurants)]);
        } catch (\Exception $e) {
            return response()->json([
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'trace' => $e->getTrace(),
            ]);
        }
    }


    public function show($id)
    {
        $this->data['restaurant'] = Restaurant::findOrFail($id);
        $rating                   = new RatingsService();
        $ratingArray              = $rating->avgRating($this->data['restaurant']->id);
        $RestaurantRatings        = RestaurantRating::where(['restaurant_id' => $this->data['restaurant']->id, 'status' => RatingStatus::ACTIVE])->get();
        $this->data['timeSlots']  = TimeSlot::where(['restaurant_id' => $this->data['restaurant']->id])->get();

        $this->data['restaurant'] = new RestaurantResource($this->data['restaurant']);
        $this->data['menuItems']  = MenuItemResource::collection($this->data['restaurant']->menuItems);
        $this->data['reviews']    = RatingResource::collection($RestaurantRatings);
        $this->data['countUser']  = $ratingArray['countUser'];
        $this->data['avgRating']  = $ratingArray['avgRating'];



        $this->data['vouchers'] = [];
        $today = date('Y-m-d h:i:s');
        $vouchers = Coupon::whereDate('to_date', '>', $today)
            ->where('restaurant_id', '=', $this->data['restaurant']->id)
            ->whereDate('from_date', '<', $today)
            ->where('limit', '>', 0)->get();
        if (!blank($vouchers)) {
            $data = [];
            foreach ($vouchers as $voucher) {
                $total_used = Discount::where('coupon_id', $voucher->id)->where('status', \App\Enums\DiscountStatus::ACTIVE)->count();
                if ($total_used < $voucher->limit) {
                    $data[] = $voucher;
                }
            }
            if (!blank($data)) {
                $this->data['vouchers']         = CouponResource::collection($data);
            }
        }

        if (auth()->user()) {
            $order = Order::where([
                'restaurant_id' => $id,
                'status'        => OrderStatus::COMPLETED,
                'user_id'       => auth()->user()->id
            ])->get();
        } else {
            $order = [];
        }
        $this->data['order_status']        = !blank($order);

        try {
            return $this->successResponse(['status' => 200, 'data' => $this->data]);
        } catch (\Exception $e) {
            return response()->json([
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'trace' => $e->getTrace(),
            ]);
        }
    }
    
    public function registerAccount(Request $request){
        
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'email'      => 'required|email|unique:users,email',
            'password'   => 'required|string|min:6'
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ],422);
        }
        
        
        $user = new User();
        $user->first_name = $request->first_name;
        $user->last_name = $request->last_name;
        $user->username = $this->username($request->email);
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->save();
        
        $role = Role::find($request->roles);
		if (!blank($user) && !blank($role)) {
			$user->assignRole($role->name);
		}
        
        $otpCode = rand(10000,99999);
        $otp = new Otp();
        $otp->user_id = $user->id;
        $otp->email = $user->email;
        $otp->code = $otpCode;
        $otp->expire_date = Carbon::now()->addMinutes(10);
        $otp->save();
        
        Mail::raw("Your verification OTP is: ".$otpCode, function ($message) use ($user){
            $message->to($user->email)
                    ->subject('Email Verification OTP');
        });
        
        return response()->json([
            'status' => true,
            'otp' => $otpCode,
            'message' => 'Registration successful. Please verify your email with OTP.',
        ]);
        
    }
    
    private function username($email)
	{
		$emails = explode('@', $email);
		return $emails[0] . mt_rand();
	}
    
    public function verifyEmailOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp'   => 'required'
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status'=>false,
                'message'=>$validator->errors()->first()
            ],422);
        }
    
        $otp = Otp::where('email',$request->email)->where('code',$request->otp)->latest()->first();
    
        if(!$otp){
            return response()->json([
                'status'=>false,
                'message'=>'Invalid OTP'
            ]);
        }
    
        if(now() > $otp->expire_date){
            return response()->json([
                'status'=>false,
                'message'=>'OTP expired'
            ]);
        }
    
        $user = User::where('email',$request->email)->first();
    
        $user->update([
            // 'is_email_verified' => 1,
            'email_verified_at' => now()
        ]);
    
    
        return response()->json([
            'status'=>true,
            'message'=>'Email verified successfully'
        ]);
    }
}
