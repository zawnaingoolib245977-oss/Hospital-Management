<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingContactMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_contact_shows_contact_details_and_the_hospital_map(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('GantGaw Street, Yangon, Myanmar (Burma)')
            ->assertSeeText('+959797978035')
            ->assertSeeText('zenvora.hospital@gmail.com')
            ->assertSee('href="tel:+959797978035"', false)
            ->assertSee('href="mailto:zenvora.hospital@gmail.com"', false)
            ->assertSee('class="absolute inset-0 h-full w-full border-0"', false)
            ->assertSeeText('Open during hospital hours')
            ->assertSee('src="https://maps.google.com/maps?q=16.92188,96.16378&z=16&output=embed"', false)
            ->assertSee('https://maps.apple/p/u7PSzxI~uNR6BG')
            ->assertDontSeeText('Hospital Location')
            ->assertDontSeeText('Request an appointment')
            ->assertDontSeeText('Open booking form');
    }
}
