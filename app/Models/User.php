<?php

namespace App\Models;

use App\Models\Bank;
use App\Models\Order;
use App\Models\Waiter;
use App\Models\Address;
use App\Models\Balance;
use App\Enums\BalanceType;
use App\Enums\Status;
use App\Models\Restaurant;
use App\Models\Reservation;
use App\Models\UserDeposit;
use Spatie\MediaLibrary\HasMedia;
use App\Models\DeliveryBoyAccount;
use Spatie\Permission\Models\Role;
use App\Presenters\InvoicePresenter;
use App\Presenters\CustomerPresenter;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Notifications\Notifiable;
use Shipu\Watchable\Traits\HasModelEvents;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Models\DriverLocationHistory;


class User extends Authenticatable implements JWTSubject, HasMedia
{
    use Notifiable, InteractsWithMedia, HasModelEvents, HasRoles;
    protected $guard_name = 'web';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'first_name', 'last_name', 'email', 'username', 'password', 'phone', 'address', 'roles', 'device_token', 'status', 'applied','provider','provider_id','country_code', 'country_code_name', 'deactivation_reason', 'deactivation_status', 'deactivated_at', 'email_verified_at','business_category'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'status' => 'int',
        'applied'=>'int',
        'current_lat' => 'float',
        'current_lng' => 'float',
        'last_location_update' => 'datetime',
        'driver_status' => 'string',
    ];

    protected $appends = ['myrole'];

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    public function getNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
    public function currentOrders()
    {
        return $this->hasMany(Order::class, 'delivery_boy_id')
                    ->whereIn('status', [1, 2, 3, 4]); 
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class)->with('table','timeSlot');
    }

    public function restaurants()
    {
        return $this->hasMany(Restaurant::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function deliveryBoyAccount()
    {
        return $this->hasOne(DeliveryBoyAccount::class, 'user_id', 'id');
    }

    public function waiter()
    {
        return $this->hasOne(Waiter::class, 'user_id', 'id');
    }

    public function restaurant()
    {
        return $this->hasOne(Restaurant::class);
    }

    public function balance()
    {
        return $this->belongsTo(Balance::class);
    }

    public function getImageAttribute()
    {
        if (!empty($this->getFirstMediaUrl('user'))) {
            return asset($this->getFirstMediaUrl('user'));
        }
        return asset('backend/images/default/user.png');
    }

    public function deleteMedia($mediaName, $mediaId)
    {
        $media = Media::where([
            'collection_name' => $mediaName,
            'model_id' => $mediaId,
            'model_type' => User::class,
        ])->first();

        if ($media) {
            $media->delete();
        }
    }

    public function OnModelCreating()
    {
        $balance               = new Balance();
        $balance->name         = $this->username;
        $balance->type         = BalanceType::REGULAR;
        $balance->balance      = 0;
        $balance->creator_type = 1;
        $balance->creator_id   = 1;
        $balance->editor_type  = 1;
        $balance->editor_id    = 1;
        $balance->save();

        $this->balance_id = $balance->id;
    }

    public function OnModelCreated()
    {
        $deposit                 = new UserDeposit;
        $deposit->user_id        = $this->id;
        $deposit->deposit_amount = 0;
        $deposit->limit_amount   = 0;
        $deposit->save();
    }

    public function routeNotificationForTwilio()
    {
        return $this->phone;
    }

    /**
     * Route notifications for the FCM channel.
     *
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return string
     */
    public function routeNotificationForFcm($notification)
    {
        return $this->device_token;
    }

    public function getMyroleAttribute()
    {
        return $this->roles->pluck('id', 'id')->first();
    }

    public function getrole()
    {
        return $this->hasOne(Role::class, 'id', 'myrole');
    }

    public function deposit()
    {
        return $this->hasOne(UserDeposit::class);
    }

    public function bank()
    {
        return $this->hasOne(Bank::class);
    }

    public function getStatusNameAttribute()
    {
        return $this->status == Status::ACTIVE ? '<span class="db-table-badge text-green-600 bg-green-100">' . trans('statuses.' . $this->status) . '</span>' : '<span class="db-table-badge text-red-600 bg-red-100">' . trans('statuses.' . $this->status) . '</span>';
    }


    public function presentUpcomingInvoice()
    {
        if (!$invoice = $this->upcomingInvoice()) {
            return null;
        }

        return new InvoicePresenter($invoice->asStripeInvoice());
    }

    public function presentCustomer()
    {
        if (!$this->hasStripeId()) {
            return null;
        }

        return new CustomerPresenter($this->asStripeCustomer());
    }

    /**
     * Check if user's team limit reached.
     *
     * @return bool
     */
    public function productLimitReached()
    {
        return $this->shop->products->count() === $this->plan->product_limit;
    }

    public function usage()
    {
        return $this->shop->products->count;
    }

    public function withdraw()
    {
        return $this->hasMany(Withdraw::class);
    }
   

    public function pharmacy()
    {
        return $this->hasOne(Pharmacy::class);
    }
    public function grocery()
    {
        return $this->hasOne(Grocery::class);
    }
    public function florist()
    {
        return $this->hasOne(Florist::class);
    }

    public function zones()
    {
        return $this->belongsToMany(Zone::class, 'zone_delivery_boys', 'delivery_boy_id', 'zone_id');
    }

    const DRIVER_STATUS_OFFLINE = 'offline';
    const DRIVER_STATUS_ONLINE = 'online';
    const DRIVER_STATUS_ON_DELIVERY = 'on_delivery';
    const DRIVER_STATUS_BREAK = 'break';

    public function locationHistories()
    {
        return $this->hasMany(DriverLocationHistory::class)->orderBy('recorded_at', 'desc');
    }

    public function isLocationStale()
    {
        if (!$this->last_location_update) return true;
        return $this->last_location_update->diffInMinutes(now()) > 5;
    }

    public function getDriverStatusLabelAttribute()
    {
        $statuses = [
            'online' => 'Online',
            'offline' => 'Offline',
            'on_delivery' => 'On Delivery',
            'break' => 'On Break',
        ];
        return $statuses[$this->driver_status] ?? 'Offline';
    }

    public function getDriverStatusColorAttribute()
    {
        $colors = [
            'online' => '#22c55e',
            'offline' => '#9ca3af',
            'on_delivery' => '#f59e0b',
            'break' => '#eab308',
        ];
        return $colors[$this->driver_status] ?? '#9ca3af';
    }

    public function getDriverStatusBadgeAttribute()
    {
        $badges = [
            'online' => '<span class="badge badge-success">Online</span>',
            'offline' => '<span class="badge badge-secondary">Offline</span>',
            'on_delivery' => '<span class="badge badge-warning">On Delivery</span>',
            'break' => '<span class="badge badge-info">On Break</span>',
        ];
        return $badges[$this->driver_status] ?? '<span class="badge badge-secondary">Offline</span>';
    }

    public function updateLocation($lat, $lng, $speed = null, $heading = null)
    {
        $this->current_lat = $lat;
        $this->current_lng = $lng;
        $this->last_location_update = now();
        $this->save();

        // Save history
        DriverLocationHistory::create([
            'user_id' => $this->id,
            'lat' => $lat,
            'lng' => $lng,
            'speed' => $speed,
            'heading' => $heading,
            'recorded_at' => now(),
        ]);
    }

    public function getFormattedLastLocationUpdateAttribute()
    {
        if (!$this->last_location_update) {
            return null;
        }
        
        try {
            $date = $this->last_location_update instanceof \Carbon\Carbon 
                ? $this->last_location_update 
                : \Carbon\Carbon::parse($this->last_location_update);
            return $date->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getIsLocationStaleAttribute()
    {
        if (!$this->last_location_update) {
            return true;
        }
        
        try {
            $date = $this->last_location_update instanceof \Carbon\Carbon 
                ? $this->last_location_update 
                : \Carbon\Carbon::parse($this->last_location_update);
            return $date->diffInMinutes(now()) > 5;
        } catch (\Exception $e) {
            return true;
        }
    }

    // Scope for active delivery boys with location
    public function scopeWithLocation($query)
    {
        return $query->whereNotNull('current_lat')
                    ->whereNotNull('current_lng')
                    ->where('last_location_update', '>', now()->subMinutes(5));
    }
}
