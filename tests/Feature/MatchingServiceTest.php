<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Country;
use App\Models\Flat;
use App\Models\Listing;
use App\Models\ListingMatch;
use App\Models\RoomRequest;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MatchingServiceTest extends TestCase
{
    use RefreshDatabase;

    private City $city;
    private int $codeCounter = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        // The AI explanation must never be needed for matching to work.
        Http::fake(['api.anthropic.com/*' => Http::response([], 500)]);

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

    private function country(string $name): Country
    {
        return Country::forceCreate(['name' => $name, 'is_active' => true]);
    }

    private function neighbors(Area $a, Area $b, string $level): void
    {
        DB::table('area_neighbors')->insert([
            ['area_id' => $a->id, 'neighbor_id' => $b->id, 'level' => $level],
            ['area_id' => $b->id, 'neighbor_id' => $a->id, 'level' => $level],
        ]);
    }

    private function listing(Area $area, array $overrides = []): Listing
    {
        $flat = Flat::forceCreate([
            'area_id' => $area->id,
            'label' => 'Flat '.Str::random(4),
            'supply_type' => 'sublet_from_tenant',
            'total_rooms' => 3,
            'total_bathrooms' => 2,
        ]);

        return Listing::forceCreate(array_merge([
            'code' => 'R-'.(++$this->codeCounter),
            'flat_id' => $flat->id,
            'area_id' => $area->id,
            'offer_type' => 'private_room',
            'gender_policy' => 'any',
            'price' => 1500,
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

    private function request(array $areas, array $overrides = []): RoomRequest
    {
        $request = RoomRequest::forceCreate(array_merge([
            'whatsapp' => '+9665'.random_int(10000000, 99999999),
            'include_nearby' => false,
            'max_budget' => 2000,
            'term' => 'six_months',
            'offer_type' => 'private_room',
            'gender' => 'male',
            'people_count' => 1,
            'country_id' => null,
            'status' => 'new',
            'consent_at' => now(),
        ], $overrides));

        $request->areas()->sync(collect($areas)->pluck('id')->all());

        return $request;
    }

    private function run_match(RoomRequest $request)
    {
        app(MatchingService::class)->matchRequest($request);

        return ListingMatch::where('request_id', $request->id)->get();
    }

    private function level(ListingMatch $match): string
    {
        return (string) ($match->level->value ?? $match->level);
    }

    public function test_same_area_with_everything_matching_scores_100_strong(): void
    {
        $area = $this->area('Al Jaradiyah');
        $this->listing($area);

        $matches = $this->run_match($this->request([$area]));

        $this->assertCount(1, $matches);
        $this->assertSame(100, $matches->first()->score);
        $this->assertSame('strong', $this->level($matches->first()));
    }

    public function test_price_above_budget_is_not_matched(): void
    {
        $area = $this->area('Batha');
        $this->listing($area, ['price' => 2500]);

        $this->assertCount(0, $this->run_match($this->request([$area])));
    }

    public function test_listing_that_is_not_available_is_not_matched(): void
    {
        $area = $this->area('Malaz');
        $this->listing($area, ['status' => 'rented']);

        $this->assertCount(0, $this->run_match($this->request([$area])));
    }

    public function test_adjacent_area_needs_include_nearby_and_scores_80_good(): void
    {
        $wanted = $this->area('Sulay');
        $adjacent = $this->area('Naseem');
        $this->neighbors($wanted, $adjacent, 'adjacent');
        $this->listing($adjacent);

        $this->assertCount(0, $this->run_match($this->request([$wanted], ['include_nearby' => false])));

        $matches = $this->run_match($this->request([$wanted], ['include_nearby' => true]));

        $this->assertCount(1, $matches);
        $this->assertSame(80, $matches->first()->score);
        $this->assertSame('good', $this->level($matches->first()));
    }

    public function test_nearby_area_scores_65_possible(): void
    {
        $wanted = $this->area('Olaya');
        $nearby = $this->area('Al Wurud');
        $this->neighbors($wanted, $nearby, 'nearby');
        $this->listing($nearby);

        $matches = $this->run_match($this->request([$wanted], ['include_nearby' => true]));

        $this->assertCount(1, $matches);
        $this->assertSame(65, $matches->first()->score);
        $this->assertSame('possible', $this->level($matches->first()));
    }

    public function test_gender_rules(): void
    {
        $area = $this->area('Al Yarmouk');
        $this->listing($area, ['gender_policy' => 'male']);

        $this->assertCount(1, $this->run_match($this->request([$area], ['gender' => 'male'])));
        $this->assertCount(0, $this->run_match($this->request([$area], ['gender' => 'female'])));
        $this->assertCount(0, $this->run_match($this->request([$area], ['gender' => 'family'])));
    }

    public function test_family_request_matches_family_and_any_only(): void
    {
        $area = $this->area('Uraidh');
        $this->listing($area, ['gender_policy' => 'any']);

        $this->assertCount(1, $this->run_match($this->request([$area], ['gender' => 'family'])));
    }

    public function test_bed_space_capacity_is_enforced(): void
    {
        $area = $this->area('Dirab');
        $this->listing($area, ['offer_type' => 'bed_space', 'beds_available' => 2]);

        $this->assertCount(1, $this->run_match($this->request([$area], ['offer_type' => 'bed_space', 'people_count' => 2])));
        $this->assertCount(0, $this->run_match($this->request([$area], ['offer_type' => 'bed_space', 'people_count' => 3])));
    }

    public function test_nationality_rule(): void
    {
        $area = $this->area('Al Hazm');
        $philippines = $this->country('Philippines');
        $bangladesh = $this->country('Bangladesh');

        $listing = $this->listing($area);
        $listing->countries()->attach($philippines->id);

        // Different nationality: hard no.
        $this->assertCount(0, $this->run_match($this->request([$area], ['country_id' => $bangladesh->id])));

        // Same nationality: match.
        $this->assertCount(1, $this->run_match($this->request([$area], ['country_id' => $philippines->id])));

        // Unknown nationality: kept (admin sees a warning chip).
        $this->assertCount(1, $this->run_match($this->request([$area], ['country_id' => null])));
    }

    public function test_ai_failure_falls_back_to_a_template_reason(): void
    {
        $area = $this->area('Al Munsiyah');
        $this->listing($area);

        $match = $this->run_match($this->request([$area]))->first();

        $this->assertNotEmpty($match->reason);
    }

    public function test_running_twice_does_not_create_duplicate_matches(): void
    {
        $area = $this->area('Al Arid');
        $this->listing($area);
        $request = $this->request([$area]);

        $this->run_match($request);
        $this->run_match($request);

        $this->assertSame(1, ListingMatch::where('request_id', $request->id)->count());
    }
}