<?php

declare(strict_types=1);

namespace Tests\Feature\Frontend;

use App\Enums\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ScreenNamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_domain_of_both_tracks_has_a_screen_name(): void
    {
        $domains = [...Track::Main->domains(), ...Track::Ai->domains()];

        $this->assertSame([], array_values(array_diff($domains, array_keys(config('domain_labels')))));
    }

    public function test_every_reading_construct_has_a_screen_name(): void
    {
        $this->assertSame(array_keys(config('reading.constructs')), array_keys(config('reading.construct_labels')));
    }

    public function test_every_page_receives_the_domain_names(): void
    {
        Queue::fake();

        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('domainLabels.database', 'Banco de dados')
            ->etc());
    }
}
