<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_redirects_to_home_photos_and_dining_keeps_its_existing_url(): void
    {
        $this->get(route('gallery'))->assertMovedPermanently()
            ->assertRedirect(route('home').'#resort-grounds');

        $this->get(route('home'))->assertOk()
            ->assertSee('id="resort-grounds"', false)
            ->assertSee('Aerial view of the resort')
            ->assertDontSee('href="'.route('gallery').'"', false);

        $this->get(route('restaurant'))->assertOk()->assertSee('Dining');
    }
}
