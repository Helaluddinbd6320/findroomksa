<?php

namespace Tests\Feature;

use App\Enums\BathroomType;
use App\Enums\GenderPolicy;
use App\Enums\OfferType;
use App\Enums\SupplyType;
use App\Enums\Term;
use App\Models\Area;
use App\Models\City;
use App\Models\Flat;
use App\Models\FlatContact;
use App\Models\Listing;
use App\Models\Photo;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ListingInventoryTest extends TestCase
{
    use RefreshDatabase;

    private function flat(): Flat
    {
        $city = City::create(['name' => 'Riyadh', 'slug' => 'riyadh', 'is_active' => true]);
        $area = Area::create(['city_id' => $city->id, 'name' => 'Al Jaradiyah', 'slug' => 'al-jaradiyah', 'is_active' => true]);

        return Flat::create([
            'area_id' => $area->id,
            'label' => 'Jaradiyah flat 1',
            'supply_type' => SupplyType::SubletFromTenant,
            'location_url' => 'https://maps.example/xyz',
            'address_note' => 'Building 12',
        ]);
    }

    private function listing(Flat $flat, array $overrides = []): Listing
    {
        return Listing::create(array_merge([
            'flat_id' => $flat->id,
            'offer_type' => OfferType::BedSpace,
            'beds_available' => 2,
            'gender_policy' => GenderPolicy::Male,
            'price' => 600,
            'term' => Term::Monthly,
            'bathroom_type' => BathroomType::Shared,
            'bathroom_shared_with' => 3,
            'available_from' => now()->toDateString(),
        ], $overrides));
    }

    public function test_codes_are_sequential(): void
    {
        $flat = $this->flat();

        $this->assertSame('R-1001', $this->listing($flat)->code);
        $this->assertSame('R-1002', $this->listing($flat)->code);
    }

    public function test_area_is_copied_from_flat_and_last_verified_is_set(): void
    {
        $flat = $this->flat();
        $listing = $this->listing($flat);

        $this->assertSame($flat->area_id, $listing->area_id);
        $this->assertNotNull($listing->last_verified_at);
    }

    public function test_fields_are_cleared_by_offer_type(): void
    {
        $listing = $this->listing($this->flat(), ['offer_type' => OfferType::WholeUnit, 'bedrooms' => 2]);

        $this->assertNull($listing->beds_available);
        $this->assertNull($listing->room_id);
        $this->assertSame(2, $listing->bedrooms);
    }

    public function test_private_data_is_hidden(): void
    {
        $flat = $this->flat();
        $contact = FlatContact::create(['flat_id' => $flat->id, 'role' => 'owner', 'name' => 'Owner', 'phone' => '0501234567']);
        $listing = $this->listing($flat, ['internal_notes' => 'secret']);

        $this->assertArrayNotHasKey('location_url', $flat->toArray());
        $this->assertArrayNotHasKey('address_note', $flat->toArray());
        $this->assertArrayNotHasKey('phone', $contact->toArray());
        $this->assertArrayNotHasKey('internal_notes', $listing->toArray());
        $this->assertSame('+966501234567', $contact->phone);
    }

    public function test_phone_normalize_and_mask(): void
    {
        $this->assertSame('+966501234567', Phone::normalize('050 123 4567'));
        $this->assertSame('+8801711000000', Phone::normalize('008801711000000'));
        $this->assertStringEndsWith('67', Phone::mask('+966501234567'));
        $this->assertStringNotContainsString('1234', Phone::mask('+966501234567'));
    }

    public function test_photo_must_belong_to_exactly_one_owner(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Photo::create(['category' => 'room', 'path' => 'a.jpg', 'original_path' => 'b.jpg']);
    }
}
