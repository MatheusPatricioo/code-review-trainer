<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ReadingIndexPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_offers_every_exercise_type_with_a_label(): void
    {
        $this->get(route('reading.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('types.0', ['value' => 'predict_output', 'label' => 'Prever a saída'])
            ->where('types', fn (Collection $types): bool => $types->count() === 6)
            ->etc());
    }

    public function test_it_lists_the_three_criteria_to_pass_to_dev_1_and_whether_each_is_met(): void
    {
        $this->get(route('reading.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('criteria', 3)
            ->where('criteria.0.label', 'Acerto nos últimos 30')
            ->where('criteria.0.met', false)
            ->etc());
    }

    public function test_it_shows_the_stage_and_the_right_answers_so_far(): void
    {
        $this->get(route('reading.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary', ['stage' => 1, 'correct' => 0, 'answered' => 0])
            ->etc());
    }
}
