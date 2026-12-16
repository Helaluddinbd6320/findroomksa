<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeListRoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_whatsapp_link_for_room_owners(): void
    {
        config(['site.whatsapp' => '+966 50 000 0000']);

        $this->get('/')
            ->assertOk()
            ->assertSee('List your room')
            ->assertSee('Have a room to rent out?')
            ->assertSee('https://wa.me/966500000000', false);
    }

    public function test_list_room_section_is_hidden_without_a_number(): void
    {
        config(['site.whatsapp' => '']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('List your room')
            ->assertDontSee('Have a room to rent out?');
    }
}