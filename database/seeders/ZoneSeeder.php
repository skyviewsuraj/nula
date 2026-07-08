<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Zone;

class ZoneSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Zone::truncate(); // Uncomment if you want to clear existing zones

        // 1. Central (Dhaka – existing)
        Zone::create([
            'name' => 'Central',
            'coordinates' => [
                [23.8103, 90.4125],
                [23.8200, 90.4200],
                [23.8150, 90.4300],
                [23.8050, 90.4250],
            ],
            'is_active' => true,
        ]);

        // 2. South Delhi (India)
        Zone::create([
            'name' => 'South Delhi',
            'coordinates' => [
                [28.5500, 77.1800],
                [28.5500, 77.2500],
                [28.4800, 77.2500],
                [28.4800, 77.1800],
            ],
            'is_active' => true,
        ]);

        // 3. Mumbai Central (India)
        Zone::create([
            'name' => 'Mumbai Central',
            'coordinates' => [
                [19.0500, 72.8000],
                [19.0500, 72.9000],
                [18.9500, 72.9000],
                [18.9500, 72.8000],
            ],
            'is_active' => true,
        ]);

        // Zone::create([
        //     'name' => 'North Lucknow',
        //     'coordinates' => [[26.896096471358373, 80.95954637999557],[26.88809710591564, 80.96512537474655],[26.897282931869185, 80.97396593565963],[26.896096471358373, 80.95954637999557]],
        //     'is_active' => true,
        // ]);
    }
}