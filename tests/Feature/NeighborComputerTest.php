<?php

namespace Tests\Feature;

use App\Enums\NeighborLevel;
use App\Models\Area;
use App\Models\AreaNeighbor;
use App\Models\City;
use App\Services\NeighborComputer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeighborComputerTest extends TestCase
{
    use RefreshDatabase;

    private function area(City $city, string $slug, float $lat, float $lng): Area
    {
        return Area::create([
            'city_id' => $city->id, 'name' => $slug, 'slug' => $slug,
            'lat' => $lat, 'lng' => $lng, 'is_active' => true,
        ]);
    }

    public function test_it_creates_symmetric_links_by_distance(): void
    {
        $city = City::create(['name' => 'Riyadh', 'slug' => 'riyadh']);
        $a = $this->area($city, 'a', 24.6000, 46.7000);
        $b = $this->area($city, 'b', 24.6100, 46.7000); // ~1.1 km
        $c = $this->area($city, 'c', 24.6600, 46.7000); // ~6.7 km
        $d = $this->area($city, 'd', 25.0000, 46.7000); // ~44 km

        app(NeighborComputer::class)->compute();

        $this->assertDatabaseHas('area_neighbors', ['area_id' => $a->id, 'neighbor_id' => $b->id, 'level' => 'adjacent']);
        $this->assertDatabaseHas('area_neighbors', ['area_id' => $b->id, 'neighbor_id' => $a->id, 'level' => 'adjacent']);
        $this->assertDatabaseHas('area_neighbors', ['area_id' => $a->id, 'neighbor_id' => $c->id, 'level' => 'nearby']);
        $this->assertDatabaseMissing('area_neighbors', ['area_id' => $a->id, 'neighbor_id' => $d->id]);
    }

    public function test_manual_links_are_not_overwritten(): void
    {
        $city = City::create(['name' => 'Riyadh', 'slug' => 'riyadh']);
        $a = $this->area($city, 'a', 24.6000, 46.7000);
        $b = $this->area($city, 'b', 24.6100, 46.7000); // computed would be adjacent

        AreaNeighbor::create([
            'area_id' => $a->id, 'neighbor_id' => $b->id,
            'level' => NeighborLevel::Nearby, 'is_manual' => true,
        ]);

        app(NeighborComputer::class)->compute();

        $this->assertDatabaseHas('area_neighbors', ['area_id' => $a->id, 'neighbor_id' => $b->id, 'level' => 'nearby']);
        $this->assertDatabaseHas('area_neighbors', ['area_id' => $b->id, 'neighbor_id' => $a->id, 'level' => 'nearby']);
    }
}