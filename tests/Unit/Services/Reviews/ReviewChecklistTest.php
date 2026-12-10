<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\ChecklistItem;
use App\Data\DomainOutcome;
use App\Enums\Level;
use App\Services\Reviews\ReviewChecklist;
use Tests\TestCase;

class ReviewChecklistTest extends TestCase
{
    private ReviewChecklist $checklist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checklist = new ReviewChecklist([
            'security' => ['label' => 'Segurança', 'hint' => 'A entrada do usuário é validada?', 'domains' => ['security']],
            'tests' => ['label' => 'Testes', 'hint' => 'A mudança tem teste?', 'domains' => ['testing', 'ci_cd']],
        ], streakToHide: 3);
    }

    public function test_dev_1_sees_every_item_with_its_hint(): void
    {
        $this->assertEquals([
            new ChecklistItem('Segurança', 'A entrada do usuário é validada?'),
            new ChecklistItem('Testes', 'A mudança tem teste?'),
        ], $this->checklist->for(Level::Dev1, []));
    }

    public function test_dev_2_sees_only_the_names_of_the_items(): void
    {
        $this->assertEquals([
            new ChecklistItem('Segurança', null),
            new ChecklistItem('Testes', null),
        ], $this->checklist->for(Level::Dev2, []));
    }

    public function test_dev_3_has_no_checklist(): void
    {
        $this->assertSame([], $this->checklist->for(Level::Dev3, []));
    }

    public function test_an_ai_track_level_has_no_checklist(): void
    {
        $this->assertSame([], $this->checklist->for(Level::AiFundamentals, []));
    }

    public function test_an_item_disappears_after_three_reviews_in_a_row_without_a_mistake_in_its_area(): void
    {
        $items = $this->checklist->for(Level::Dev1, $this->outcomes('security', [true, true, true]));

        $this->assertEquals([new ChecklistItem('Testes', 'A mudança tem teste?')], $items);
    }

    public function test_an_item_stays_with_only_two_reviews_without_a_mistake(): void
    {
        $items = $this->checklist->for(Level::Dev1, $this->outcomes('security', [true, true]));

        $this->assertCount(2, $items);
    }

    public function test_an_item_comes_back_after_a_mistake_in_its_area(): void
    {
        // Newest first: the latest security review failed after three right ones.
        $items = $this->checklist->for(Level::Dev1, $this->outcomes('security', [false, true, true, true]));

        $this->assertCount(2, $items);
    }

    public function test_reviews_of_another_area_do_not_hide_an_item(): void
    {
        $items = $this->checklist->for(Level::Dev1, $this->outcomes('database', [true, true, true]));

        $this->assertCount(2, $items);
    }

    public function test_every_domain_of_an_item_counts_for_its_streak(): void
    {
        $outcomes = [new DomainOutcome('testing', true), new DomainOutcome('ci_cd', true), new DomainOutcome('testing', true)];

        $this->assertEquals([new ChecklistItem('Segurança', 'A entrada do usuário é validada?')], $this->checklist->for(Level::Dev1, $outcomes));
    }

    /**
     * @param  list<bool>  $passedNewestFirst
     * @return list<DomainOutcome>
     */
    private function outcomes(string $domain, array $passedNewestFirst): array
    {
        return array_map(fn (bool $passed): DomainOutcome => new DomainOutcome($domain, $passed), $passedNewestFirst);
    }
}
