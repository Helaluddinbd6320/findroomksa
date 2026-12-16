<?php

namespace Database\Seeders;

use App\Services\NeighborComputer;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CitySeeder::class,
            AreaSeeder::class,
        ]);

        app(NeighborComputer::class)->compute();
    }
}