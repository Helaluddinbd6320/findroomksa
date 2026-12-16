<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Flat;
use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SimilarRoomsTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::forceCreate(['name' => 'Riyadh', 'slug' => 'riyadh', 'is_active' => true]);
    }

    private function area(string $name): Area
    {
        return Area::forceCreate([
            'city_id' => $this->city->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'lat' => 24.7,
            'lng' => 46.7,
            'is_active' => true,
        ]);
    }

    /** The listing code is generated automatically, so tests always read it from the model. */
    private function listing(Area $area, array $overrides = []): Listing
    {
        $flat = Flat::forceCreate([
            'area_id' => $area->id,
            'label' => 'Flat '.Str::random(5),
            'supply_type' => 'sublet_from_tenant',
            'total_rooms' => 3,
            'total_bathrooms' => 2,
        ]);

        return Listing::forceCreate(array_merge([
            'flat_id' => $flat->id,
            'area_id' => $area->id,
            'offer_type' => 'private_room',
            'gender_policy' => 'any',
            'price' => 1000,
            'term' => 'six_months',
            'bathroom_type' => 'shared',
            'electricity_billing' => 'included',
            'water_billing' => 'included',
            'available_from' => now()->toDateString(),
            'status' => 'available',
            'last_verified_at' => now(),
            'needs_verification' => false,
            'promotion' => 'none',
        ], $overrides));
    }

    public function test_same_area_rooms_come_first_and_hide_the_price_fallback(): void
    {
        $home = $this->area('Al Jaradiyah');
        $other = $this->area('Batha');

        $current = $this->listing($home);
        $sameArea = $this->listing($home);
        $elsewhere = $this->listing($other);

        $this->get('/r/'.$current->code)
            ->assertOk()
            ->assertSee('More rooms in')
            ->assertDontSee('Similar rooms in other areas')
            ->assertSee($sameArea->code)
            ->assertDontSee($elsewhere->code);
    }

    public function test_falls_back_to_similar_price_and_type_in_other_areas(): void
    {
        $home = $this->area('Al Jaradiyah');
        $other = $this->area('Batha');

        $current = $this->listing($home, ['price' => 1000]);
        $similar = $this->listing($other, ['price' => 1100]);                                          // shown
        $tooExpensive = $this->listing($other, ['price' => 3000]);                                     // hidden: price
        $otherType = $this->listing($other, ['price' => 1000, 'offer_type' => 'bed_space', 'beds_available' => 1]); // hidden: type
        $femaleRoom = $this->listing($other, ['price' => 1000, 'gender_policy' => 'female']);          // shown: current room is "any"

        $this->get('/r/'.$current->code)
            ->assertOk()
            ->assertSee('Similar rooms in other areas')
            ->assertSee($similar->code)
            ->assertSee($femaleRoom->code)
            ->assertDontSee($tooExpensive->code)
            ->assertDontSee($otherType->code);
    }

    public function test_gender_rule_is_respected_in_the_fallback(): void
    {
        $home = $this->area('Al Jaradiyah');
        $other = $this->area('Batha');

        $current = $this->listing($home, ['gender_policy' => 'male']);
        $femaleRoom = $this->listing($other, ['gender_policy' => 'female']);
        $anyRoom = $this->listing($other, ['gender_policy' => 'any']);

        $this->get('/r/'.$current->code)
            ->assertOk()
            ->assertSee($anyRoom->code)
            ->assertDontSee($femaleRoom->code);
    }

    public function test_section_is_hidden_when_nothing_matches(): void
    {
        $home = $this->area('Al Jaradiyah');
        $other = $this->area('Batha');

        $current = $this->listing($home, ['price' => 1000]);
        $this->listing($other, ['price' => 5000]);

        $this->get('/r/'.$current->code)
            ->assertOk()
            ->assertDontSee('Similar rooms')
            ->assertDontSee('More rooms');
    }
}