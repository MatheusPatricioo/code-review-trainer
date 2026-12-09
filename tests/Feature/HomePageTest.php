<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ReadingLevelPassage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_links_to_reading_and_review(): void
    {
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Home')
            ->where('readingUrl', route('reading.index'))
            ->where('reviewUrl', route('pull-requests.index'))
            ->etc());
    }

    public function test_before_passing_the_reading_level_there_is_no_passage_date(): void
    {
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('readingPassedOn', null)
            ->etc());
    }

    public function test_after_passing_the_reading_level_the_home_shows_the_date(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        ReadingLevelPassage::query()->create(['attempts_count' => 30, 'recent_accuracy' => 0.9, 'construct_accuracies' => [], 'explanation_average' => 8.0]);

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('readingPassedOn', '01/12/2026')
            ->etc());
    }
}
