<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DriverLocationHistory extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'lat', 'lng', 'speed', 'heading', 'recorded_at'];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
