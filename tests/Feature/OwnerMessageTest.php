<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Flat;
use App\Models\FlatContact;
use App\Support\OwnerMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerMessageTest extends TestCase
{
    use RefreshDatabase;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $city = City::forceCreate(['name' => 'Riyadh', 'slug' => 'riyadh', 'is_active' => true]);
        $this->area = Area::forceCreate(['city_id' => $city->id, 'name' => 'Al Jaradiyah', 'slug' => 'al-jaradiyah', 'lat' => 24.7, 'lng' => 46.7, 'is_active' => true]);
    }

    private function flat(string $supply): Flat
    {
        return Flat::forceCreate([
            'area_id' => $this->area->id,
            'label' => 'Flat 3',
            'supply_type' => $supply,
            'total_rooms' => 3,
            'total_bathrooms' => 2,
        ]);
    }

    private function contact(Flat $flat, string $role, string $name, string $phone): FlatContact
    {
        return FlatContact::forceCreate(['flat_id' => $flat->id, 'role' => $role, 'name' => $name, 'phone' => $phone]);
    }

    public function test_sublet_asks_the_main_tenant_first(): void
    {
        $flat = $this->flat('sublet_from_tenant');
        $this->contact($flat, 'owner', 'Owner', '+966500000001');
        $this->contact($flat, 'main_tenant', 'Tenant', '+966500000002');

        $this->assertStringContainsString('wa.me/966500000002', OwnerMessage::forFlat($flat->fresh('contacts', 'area')));
    }

    public function test_direct_flat_asks_the_owner_first(): void
    {
        $flat = $this->flat('direct_from_owner');
        $this->contact($flat, 'main_tenant', 'Tenant', '+966500000002');
        $this->contact($flat, 'owner', 'Owner', '+966500000001');

        $this->assertStringContainsString('wa.me/966500000001', OwnerMessage::forFlat($flat->fresh('contacts', 'area')));
    }

    public function test_message_names_the_flat_and_area(): void
    {
        $flat = $this->flat('direct_from_owner');
        $this->contact($flat, 'owner', 'Owner', '+966500000001');

        $url = OwnerMessage::forFlat($flat->fresh('contacts', 'area'));

        $this->assertStringContainsString(rawurlencode('Flat 3'), $url);
        $this->assertStringContainsString(rawurlencode('Al Jaradiyah'), $url);
    }

    public function test_no_link_without_a_phone_number(): void
    {
        $flat = $this->flat('direct_from_owner');

        $this->assertNull(OwnerMessage::forFlat($flat->fresh('contacts', 'area')));
        $this->assertNull(OwnerMessage::describe($flat->fresh('contacts')));
    }
}