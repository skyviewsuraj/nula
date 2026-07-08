<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'coordinates', 'is_active','color'];
    protected $casts    = ['coordinates' => 'array', 'is_active' => 'boolean'];

    public function deliveryBoys()
    {
        return $this->belongsToMany(User::class, 'zone_delivery_boys', 'zone_id', 'delivery_boy_id');
    }


    

    public static function findZoneForLocation(float $lat, float $lng): ?self
    {
        $zones = self::where('is_active', true)->get();
        // dd($lat,$lng,$zones );

        foreach ($zones as $zone) {
            if (self::isPointInPolygon($lat, $lng, $zone->coordinates)) {
                return $zone;
            }
        }
        return null;
    }

    private static function isPointInPolygon(float $lat, float $lng, array $polygon): bool
    {
        $inside = false;
        $n = count($polygon);
        $j = $n - 1;

        for ($i = 0; $i < $n; $i++) {
            // Extract latitude (x) and longitude (y) from each vertex
            $xi = (float) $polygon[$i][0];
            $yi = (float) $polygon[$i][1];
            $xj = (float) $polygon[$j][0];
            $yj = (float) $polygon[$j][1];

            // Standard ray-casting algorithm
            if ((($yi > $lng) !== ($yj > $lng)) &&
                ($lat < ($xj - $xi) * ($lng - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
            $j = $i;
        }

        return $inside;
    }

}
