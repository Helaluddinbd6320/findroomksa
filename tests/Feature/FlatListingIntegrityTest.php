<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Flat;
use App\Models\Listing;
use App\Models\Room;
use App\Support\FlatDuplicates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FlatListingIntegrityTest extends TestCase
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

    private function flat(Area $area, string $label = 'Flat 1', array $overrides = []): Flat
    {
        return Flat::forceCreate(array_merge([
            'area_id' => $area->id,
            'label' => $label,
            'supply_type' => 'sublet_from_tenant',
            'total_rooms' => 3,
            'total_bathrooms' => 2,
        ], $overrides));
    }

    private function listing(Flat $flat, array $overrides = []): Listing
    {
        return Listing::forceCreate(array_merge([
            'flat_id' => $flat->id,
            'offer_type' => 'whole_unit',
            'bedrooms' => 2,
            'gender_policy' => 'any',
            'price' => 1500,
            'term' => 'six_months',
            'bathroom_type' => 'shared',
            'electricity_billing' => 'included',
            'water_billing' => 'included',
            'available_from' => now()->toDateString(),
            'status' => 'available',
            'needs_verification' => false,
            'promotion' => 'none',
        ], $overrides));
    }

    public function test_listing_area_follows_the_flat_when_the_flat_moves(): void
    {
        $old = $this->area('Al Jaradiyah');
        $new = $this->area('Batha');
        $flat = $this->flat($old);
        $listing = $this->listing($flat);

        $this->assertSame($old->id, $listing->fresh()->area_id);

        $flat->update(['area_id' => $new->id]);

        $this->assertSame($new->id, $listing->fresh()->area_id);
    }

    public function test_listing_area_is_always_taken_from_the_flat(): void
    {
        $real = $this->area('Al Jaradiyah');
        $wrong = $this->area('Batha');
        $flat = $this->flat($real);

        $listing = $this->listing($flat, ['area_id' => $wrong->id]);

        $this->assertSame($real->id, $listing->fresh()->area_id);
    }

    public function test_a_room_from_another_flat_is_rejected(): void
    {
        $area = $this->area('Al Jaradiyah');
        $flat = $this->flat($area, 'Flat 1');
        $other = $this->flat($area, 'Flat 2');
        $foreignRoom = Room::forceCreate(['flat_id' => $other->id, 'label' => 'Room 1', 'beds_total' => 1, 'is_occupied' => false]);

        $this->expectException(ValidationException::class);

        $this->listing($flat, ['offer_type' => 'private_room', 'bedrooms' => null, 'room_id' => $foreignRoom->id]);
    }

    public function test_a_room_from_the_same_flat_is_accepted(): void
    {
        $area = $this->area('Al Jaradiyah');
        $flat = $this->flat($area);
        $room = Room::forceCreate(['flat_id' => $flat->id, 'label' => 'Room 1', 'beds_total' => 1, 'is_occupied' => false]);

        $listing = $this->listing($flat, ['offer_type' => 'private_room', 'bedrooms' => null, 'room_id' => $room->id]);

        $this->assertSame($room->id, $listing->fresh()->room_id);
    }

    public function test_duplicate_flats_are_found_by_name_and_by_location_link(): void
    {
        $area = $this->area('Al Jaradiyah');
        $other = $this->area('Batha');
        $existing = $this->flat($area, 'Flat 3', ['location_url' => 'https://maps.app.goo.gl/abc']);

        // Same area + same name.
        $this->assertTrue(FlatDuplicates::similar($area->id, 'Flat 3', null)->contains('id', $existing->id));

        // Different area, same name: fine.
        $this->assertTrue(FlatDuplicates::similar($other->id, 'Flat 3', null)->isEmpty());

        // Same location link, even in another area.
        $this->assertTrue(FlatDuplicates::similar($other->id, 'Flat 9', 'https://maps.app.goo.gl/abc')->contains('id', $existing->id));

        // The flat being edited never matches itself.
        $this->assertTrue(FlatDuplicates::similar($area->id, 'Flat 3', null, $existing->id)->isEmpty());
    }
}