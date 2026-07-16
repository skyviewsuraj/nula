<?php

namespace App\Models;

use DB;
use Carbon\Carbon;
use App\Enums\CurrentStatus;
use App\Enums\DeliveryStatus;
use App\Enums\PickupStatus;
use App\Models\User;
use App\Enums\Status;
use App\Enums\TableStatus;
use App\Models\QrCode;
use App\Enums\WaiterStatus;
use Spatie\Sluggable\HasSlug;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Sluggable\SlugOptions;
use Illuminate\Support\Facades\Auth;
use App\Http\Services\RatingsService;
use Illuminate\Support\Facades\Schema;
use Shipu\Watchable\Traits\WatchableTrait;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Pharmacy extends BaseModel implements HasMedia
{
    use WatchableTrait, InteractsWithMedia, HasSlug, SoftDeletes;
    protected $guarded     = ['id'];
    protected $auditColumn     = true;
    protected $dates = ['deleted_at'];
    protected $fakeColumns = [];


    protected $casts = [
        'status' => 'int',
        'current_status' => 'int',
        'user_id' => 'int',
        'delivery_status' => 'int',
        'pickup_status' => 'int',
        'delivery_charge' => 'int',
        'applied' => 'int',
        'creator_id' => 'int',
        'editor_id' => 'int',
    ];
    public function avgRating($restaurantID)
    {
        // $rating = new RatingsService();
        // return $rating->avgRating($restaurantID);
        return 4;
    }
    public function getRouteKeyName()
    {
        return request()->segment(1) === 'admin' ? 'id' : 'slug';
    }

    public function creator()
    {
        return $this->morphTo();
    }

    public function editor()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->with('media', 'roles');
    }

    public function getImageAttribute()
    {
        if (!empty($this->getFirstMediaUrl('pharmacy'))) {
            $image = $this->getMedia('pharmacy')->last();
            return $image->getUrl('image');
        }
        return asset('frontend/images/default/logo.png');
    }
    public function getLogoAttribute()
    {
        if (!empty($this->getFirstMediaUrl('pharmacy_logo'))) {
            return asset($this->getFirstMediaUrl('pharmacy_logo'));
        }
        return asset('frontend/images/default/logo.png');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('image')->performOnCollections('pharmacy')->keepOriginalImageFormat();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }
    public function scopePharmacyOwner($query)
    {
        if (Auth::check() && auth()->user()->myrole != 1) {
            $query->where('user_id', auth()->id());
        }
    }

    public function deleteMedia($pharmacy, $mediaName, $mediaId)
    {
        $media = Media::where([
            'file_name' => $mediaName,
            'collection_name' => 'pharmacy',
            'model_id' => $mediaId,
            'model_type' => Pharmacy::class,
        ])->first();

        if ($media) {
            $media->delete();
        }
    }

    public function getCurrentStatusNameAttribute()
    {
        if ($this->current_status == CurrentStatus::YES) {
            return '<span class="db-table-badge text-green-600 bg-green-100">' . trans('current_statuses.' . CurrentStatus::YES) . '</span>';
        } else if ($this->current_status == CurrentStatus::NO) {
            return '<span class="db-table-badge text-red-600 bg-red-100">' . trans('current_statuses.' . CurrentStatus::NO) . '</span>';
        }
    }

    public function getDeliveryStatusNameAttribute()
    {
        if ($this->delivery_status == DeliveryStatus::ENABLE) {
            return '<span class="db-table-badge text-green-600 bg-green-100">' . trans('delivery_statuses.' . DeliveryStatus::ENABLE) . '</span>';
        } else if ($this->delivery_status == DeliveryStatus::DISABLE) {
            return '<span class="db-table-badge text-red-600 bg-red-100">' . trans('delivery_statuses.' . DeliveryStatus::DISABLE) . '</span>';
        }
    }

    public function getPicupStatusNameAttribute()
    {
        if ($this->pickup_status == PickupStatus::ENABLE) {
            return '<span class="db-table-badge text-green-600 bg-green-100">' . trans('pickup_statuses.' . PickupStatus::ENABLE) . '</span>';
        } else if ($this->pickup_status == PickupStatus::DISABLE) {
            return '<span class="db-table-badge text-red-600 bg-red-100">' . trans('pickup_statuses.' . PickupStatus::DISABLE) . '</span>';
        }
    }

    public function getStatusNameAttribute()
    {
        if ($this->status == Status::ACTIVE) {
            return '<span class="db-table-badge text-green-600 bg-green-100">' . trans('statuses.' . Status::ACTIVE) . '</span>';
        } else if ($this->status == Status::INACTIVE) {
            return '<span class="db-table-badge text-red-600 bg-red-100">' . trans('statuses.' . Status::INACTIVE) . '</span>';
        }
    }
    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function scopeUnassigned($query)
    {
        return $query->whereNull('zone_id');
    }
}
