<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_links_to_reading_and_review(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('reading.index'));
        $response->assertSee(route('pull-requests.index'));
    }
}
