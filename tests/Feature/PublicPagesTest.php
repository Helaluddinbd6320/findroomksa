<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Country;
use App\Models\Flat;
use App\Models\Listing;
use App\Models\ListingReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 1000;

    private function listing(array $overrides = []): Listing
    {
        $n = ++self::$seq;

        $city = City::query()->first() ?? tap(new City, fn ($c) => $c->forceFill([
            'name' => 'Riyadh', 'slug' => 'riyadh', 'is_active' => true,
        ])->save());

        $area = Area::query()->first() ?? tap(new Area, fn ($a) => $a->forceFill([
            'city_id' => $city->id, 'name' => 'Test Area', 'aliases' => [], 'slug' => 'test-area',
            'lat' => 24.7, 'lng' => 46.7, 'is_active' => true,
        ])->save());

        $flat = tap(new Flat, fn ($f) => $f->forceFill([
            'area_id' => $area->id, 'label' => "Flat $n", 'supply_type' => 'direct_from_owner',
            'total_rooms' => 2, 'total_bathrooms' => 1,
        ])->save());

        return tap(new Listing, fn ($l) => $l->forceFill(array_merge([
            'code' => "R-$n",
            'flat_id' => $flat->id,
            'area_id' => $area->id,
            'offer_type' => 'private_room',
            'gender_policy' => 'any',
            'price' => 1000,
            'term' => 'monthly',
            'bathroom_type' => 'attached',
            'electricity_billing' => 'included',
            'water_billing' => 'included',
            'available_from' => now()->toDateString(),
            'status' => 'available',
            'needs_verification' => false,
            'promotion' => 'none',
        ], $overrides))->save());
    }

    public function test_home_lists_available_rooms(): void
    {
        $listing = $this->listing();

        $this->get('/')->assertOk()->assertSee($listing->code);
    }

    public function test_search_filters_by_budget(): void
    {
        $cheap = $this->listing(['price' => 1000]);
        $pricey = $this->listing(['price' => 3000]);

        $this->get('/rooms?max=1500')
            ->assertOk()
            ->assertSee($cheap->code)
            ->assertDontSee($pricey->code);
    }

    public function test_search_hides_rooms_restricted_to_other_nationalities(): void
    {
        foreach (['Philippines', 'Bangladesh'] as $name) {
            (new Country)->forceFill(['name' => $name, 'is_active' => true])->save();
        }

        $restricted = $this->listing();
        $restricted->countries()->attach(Country::where('name', 'Philippines')->value('id'));
        $open = $this->listing();

        $this->get('/rooms?country=bangladesh')
            ->assertOk()
            ->assertSee($open->code)
            ->assertDontSee($restricted->code);
    }

    public function test_room_page_does_not_leak_private_fields(): void
    {
        config(['site.whatsapp' => '966500000000']);
        $listing = $this->listing(['internal_notes' => 'SECRET-INTERNAL', 'promotion_note' => 'SECRET-PROMO']);

        $this->get('/r/'.$listing->code)
            ->assertOk()
            ->assertSee('Message us on WhatsApp')
            ->assertDontSee('SECRET-INTERNAL')
            ->assertDontSee('SECRET-PROMO');
    }

    public function test_rented_room_shows_unavailable_page_and_draft_is_404(): void
    {
        $rented = $this->listing(['status' => 'rented']);
        $draft = $this->listing(['status' => 'draft']);

        $this->get('/r/'.$rented->code)->assertOk()->assertSee('no longer available');
        $this->get('/r/'.$draft->code)->assertNotFound();
    }

        public function test_report_flags_listing_once_per_visitor(): void
    {
        $listing = $this->listing();

        $this->post("/r/{$listing->code}/report", ['reason' => 'rented'])->assertRedirect();
        $this->post("/r/{$listing->code}/report", ['reason' => 'rented'])->assertRedirect();

        $this->assertSame(1, ListingReport::count());
        $listing->refresh();
        $this->assertTrue((bool) $listing->needs_verification);
        $this->assertSame('available', $listing->rawValue('status'));
    }
}