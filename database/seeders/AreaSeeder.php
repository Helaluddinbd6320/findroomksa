<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $city = City::where('slug', 'riyadh')->firstOrFail();

        // name, aliases, lat, lng  (APPROXIMATE: verify on Google Maps)
        $areas = [
            ['Al Jaradiyah', ['Jaradiyah', 'Jardiyah', 'Al Jardiyah'], 24.6050, 46.7600],
            ['Batha', ['Al Batha', 'Bathaa'], 24.6350, 46.7150],
            ['Sulay', ['As Sulay', 'Sulai', 'Al Sulay'], 24.6210, 46.8130],
            ['Malaz', ['Al Malaz'], 24.6650, 46.7330],
            ['Naseem', ['An Naseem', 'Al Naseem'], 24.7150, 46.8230],
            ['Olaya', ['Al Olaya', 'Ulaya'], 24.6950, 46.6850],
            ['Al Yarmouk', ['Yarmouk', 'Al Yarmuk'], 24.7600, 46.8100],
            ['Al Wurud', ['Wurud', 'Al Worood'], 24.7050, 46.6800],
            ['Al Rawdah', ['Rawdah', 'Al Rawda'], 24.7300, 46.7650],
            ['Uraidh', ['Al Uraidh', 'Oraid'], 24.6030, 46.5930],
            ['Dirab', ['Diriyah Road Dirab', 'Deerab'], 24.5380, 46.5990],
            ['Al Hazm', ['Hazm'], 24.6360, 46.6400],
            ['Al Munsiyah', ['Munsiyah', 'Al Munsiya'], 24.8100, 46.8300],
            ['Al Arid', ['Arid', 'Al Aarid'], 24.8300, 46.6200],
        ];

        foreach ($areas as [$name, $aliases, $lat, $lng]) {
            Area::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'city_id' => $city->id,
                    'name' => $name,
                    'aliases' => $aliases,
                    'lat' => $lat,
                    'lng' => $lng,
                    'is_active' => true,
                ],
            );
        }
    }
}