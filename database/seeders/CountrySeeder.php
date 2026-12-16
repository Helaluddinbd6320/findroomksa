<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            'Bangladesh' => 'BD', 'Philippines' => 'PH', 'Pakistan' => 'PK', 'India' => 'IN',
            'Nepal' => 'NP', 'Sri Lanka' => 'LK', 'Egypt' => 'EG', 'Sudan' => 'SD',
            'Yemen' => 'YE', 'Indonesia' => 'ID',
        ];

        foreach ($countries as $name => $code) {
            Country::updateOrCreate(['name' => $name], ['code' => $code, 'is_active' => true]);
        }
    }
}