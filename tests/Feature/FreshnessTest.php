<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Flat;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Services\ListingFreshness;
use App\Support\FacebookPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreshnessTest extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeListing(array $overrides = []): Listing
    {
        $n = ++$this->counter;

        $city = City::forceCreate(['name' => "Riyadh $n", 'slug' => "riyadh-$n", 'is_active' => true]);

        $area = Area::forceCreate([
            'city_id' => $city->id,
            'name' => "Area $n",
            'slug' => "area-$n",
            'lat' => 24.7,
            'lng' => 46.7,
            'is_active' => true,
        ]);

        $flat = Flat::forceCreate([
            'area_id' => $area->id,
            'label' => "Flat $n",
            'supply_type' => 'direct_from_owner',
            'total_rooms' => 2,
            'total_bathrooms' => 1,
        ]);

        return Listing::forceCreate(array_merge([
            'code' => 'R-' . (9000 + $n),
            'flat_id' => $flat->id,
            'area_id' => $area->id,
            'offer_type' => 'private_room',
            'gender_policy' => 'any',
            'price' => 1200,
            'term' => 'monthly',
            'bathroom_type' => 'shared',
            'electricity_billing' => 'included',
            'water_billing' => 'included',
            'available_from' => now()->toDateString(),
            'status' => 'available',
            'needs_verification' => false,
            'last_verified_at' => now(),
            'promotion' => 'none',
        ], $overrides));
    }

    private function report(Listing $listing, string $visitor): void
    {
        ListingReport::forceCreate([
            'listing_id' => $listing->id,
            'reason' => 'rented',
            'ip_hash' => hash('sha256', $visitor),
        ]);
    }

    public function test_sweep_flags_after_7_days_and_hides_after_14(): void
    {
        $fresh = $this->makeListing(['last_verified_at' => now()->subDays(2)]);
        $stale = $this->makeListing(['last_verified_at' => now()->subDays(8)]);
        $old = $this->makeListing(['last_verified_at' => now()->subDays(15)]);

        $this->artisan('listings:check-freshness')->assertSuccessful();

        $this->assertFalse((bool) $fresh->fresh()->needs_verification);
        $this->assertTrue((bool) $stale->fresh()->needs_verification);
        $this->assertSame('available', $stale->fresh()->getRawOriginal('status'));
        $this->assertSame('hidden', $old->fresh()->getRawOriginal('status'));
    }

    public function test_three_different_visitors_hide_the_listing(): void
    {
        $listing = $this->makeListing();

        $this->report($listing, 'a');
        $this->report($listing, 'a');
        $this->report($listing, 'b');

        $listing->refresh();
        $this->assertSame('available', $listing->getRawOriginal('status'));
        $this->assertTrue((bool) $listing->needs_verification);

        $this->report($listing, 'c');

        $this->assertSame('hidden', $listing->fresh()->getRawOriginal('status'));
    }

    public function test_verified_today_restores_a_hidden_listing_and_closes_reports(): void
    {
        $listing = $this->makeListing(['status' => 'hidden', 'needs_verification' => true]);
        $this->report($listing, 'a');

        app(ListingFreshness::class)->markVerified($listing->fresh());

        $listing->refresh();
        $this->assertSame('available', $listing->getRawOriginal('status'));
        $this->assertFalse((bool) $listing->needs_verification);
        $this->assertSame(0, ListingReport::whereNull('handled_at')->count());
    }

    public function test_facebook_post_has_code_and_tracking_link(): void
    {
        $listing = $this->makeListing();

        $post = FacebookPost::render($listing->loadMissing('area'), FacebookPost::DEFAULT_TEMPLATE, 'fbgroup2');

        $this->assertStringContainsString($listing->code, $post);
        $this->assertStringContainsString('/r/' . $listing->code . '?src=fbgroup2', $post);
        $this->assertStringNotContainsString('{', $post);
    }
}