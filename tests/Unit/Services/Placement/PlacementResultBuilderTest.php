<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Placement;

use App\Data\PlacementAnswerResult;
use App\Data\PlacementDecision;
use App\Enums\Level;
use App\Enums\PlacementOutcome;
use App\Enums\SkillArea;
use App\Enums\Track;
use App\Services\Placement\PlacementResultBuilder;
use App\Services\Profile\SkillProfileCalculator;
use Tests\TestCase;

class PlacementResultBuilderTest extends TestCase
{
    private PlacementResultBuilder $builder;

    private PlacementDecision $decision;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder = new PlacementResultBuilder(new SkillProfileCalculator(halfLifeDays: 30, levelExamWeight: 2.0));
        $this->decision = PlacementDecision::startAt(PlacementOutcome::PartlyRight, Level::Dev2, 1);
    }

    public function test_each_area_gets_its_share_of_right_answers(): void
    {
        $result = $this->builder->build(Track::Main, [$this->answer('database', true), $this->answer('database', false)], $this->decision);

        $this->assertSame(50, $result->skillProfile->valueOf(SkillArea::Database));
    }

    public function test_areas_mostly_right_are_strengths(): void
    {
        $result = $this->builder->build(Track::Main, [$this->answer('security', true), $this->answer('database', false)], $this->decision);

        $this->assertSame(['Segurança'], $result->strengths);
    }

    public function test_areas_mostly_wrong_are_weaknesses(): void
    {
        $result = $this->builder->build(Track::Main, [$this->answer('security', true), $this->answer('database', false)], $this->decision);

        $this->assertSame(['Banco de dados'], $result->weaknesses);
    }

    public function test_the_reason_lists_each_round_and_the_decision(): void
    {
        $answers = [
            $this->answer('database', false, round: 1, level: Level::Dev3),
            $this->answer('security', true, round: 2, level: Level::Dev2),
        ];

        $this->assertSame(
            "Rodada 1 (dev_3): 0 de 1 certas.\nRodada 2 (dev_2): 1 de 1 certas.\nComeça no dev_2, dificuldade 1: acertou parte: começa no início do nível, com a dificuldade mais leve.",
            $this->builder->build(Track::Main, $answers, $this->decision)->reason,
        );
    }

    private function answer(string $domain, bool $isCorrect, int $round = 1, Level $level = Level::Dev2): PlacementAnswerResult
    {
        return new PlacementAnswerResult($round, $level, $domain, $isCorrect);
    }
}
