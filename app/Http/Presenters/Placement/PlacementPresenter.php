<?php

declare(strict_types=1);

namespace App\Http\Presenters\Placement;

use App\Data\TechnologyExperience;
use App\Enums\DeclaredLevel;
use App\Enums\Level;
use App\Enums\PlacementStatus;
use App\Models\PlacementQuestion;
use App\Models\PlacementTest;

/**
 * The props of the placement pages (screen 9): the three ways in, and one placement through its steps. The answer keys
 * only travel once the placement is completed.
 */
final class PlacementPresenter
{
    /** Blank rows added after the extracted technologies, to type the missing ones. */
    private const int BLANK_TECHNOLOGY_ROWS = 5;

    /**
     * @param  list<Level>  $levels
     * @return array<string, mixed>
     */
    public function index(?PlacementTest $latest, array $levels): array
    {
        $inProgress = $latest !== null && ! in_array($latest->status, [PlacementStatus::Completed, PlacementStatus::Skipped], true);

        return [
            'inProgressUrl' => $inProgress ? route('placement.show', $latest) : null,
            'levels' => array_map(fn (Level $level): array => ['value' => $level->value, 'label' => $level->label()], $levels),
            'defaultLevel' => in_array(Level::Reading, $levels, true) ? Level::Reading->value : $levels[0]->value,
            'maxKilobytes' => (int) config('placement.resume.max_kilobytes'),
            'urls' => ['resume' => route('placement.resume'), 'manual' => route('placement.manual'), 'skip' => route('placement.skip')],
        ];
    }

    /**
     * @param  list<PlacementQuestion>  $currentQuestions
     * @param  list<PlacementQuestion>  $evaluatedQuestions
     * @return array<string, mixed>
     */
    public function show(PlacementTest $test, array $currentQuestions, array $evaluatedQuestions): array
    {
        $completed = $test->status === PlacementStatus::Completed;

        return [
            'status' => $test->status->value,
            'waiting' => in_array($test->status, [PlacementStatus::Extracting, PlacementStatus::GeneratingQuestions, PlacementStatus::Evaluating], true),
            'error' => $test->error,
            'round' => $test->current_round,
            'roundLevel' => $test->current_level?->label(),
            'technologies' => $test->status === PlacementStatus::ReviewingTechnologies ? $this->technologies($test) : null,
            'questions' => array_map(fn (PlacementQuestion $question): array => [
                'id' => $question->id,
                'position' => $question->position,
                'statement' => $question->statement,
                'code' => $question->code,
            ], $currentQuestions),
            'evaluated' => $test->status === PlacementStatus::Answering ? [] : array_map(fn (PlacementQuestion $question): array => [
                'id' => $question->id,
                'round' => $question->round,
                'level' => $question->level->label(),
                'domain' => $question->domain,
                'isCorrect' => (bool) $question->is_correct,
                'statement' => $question->statement,
                'answer' => $question->answer,
                'feedback' => $question->feedback,
                'answerKey' => $completed ? $question->answer_key : null,
            ], $evaluatedQuestions),
            'result' => ! $completed ? null : [
                'startingLevel' => $test->starting_level?->label(),
                'difficulty' => $test->starting_difficulty,
                'readingUrl' => $test->starting_level === Level::Reading ? route('reading.index') : null,
                'reason' => $test->reason,
                'strengths' => $test->strengths ?? [],
                'weaknesses' => $test->weaknesses ?? [],
                'profileUrl' => route('profile.show', ['layer' => 'placement']),
            ],
            'skippedLevel' => $test->status === PlacementStatus::Skipped ? $test->starting_level?->label() : null,
            'urls' => [
                'technologies' => route('placement.technologies', $test),
                'answers' => route('placement.answers', $test),
                'retry' => route('placement.retry', $test),
                'manual' => route('placement.manual'),
                'index' => route('placement.index'),
                'home' => route('home'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function technologies(PlacementTest $test): array
    {
        $profile = $test->technicalProfile();

        return [
            'rows' => [
                ...array_map(fn (TechnologyExperience $technology): array => $technology->toArray(), $profile->technologies),
                ...array_fill(0, self::BLANK_TECHNOLOGY_ROWS, ['name' => '', 'years' => null]),
            ],
            'declaredLevel' => $profile->declaredLevel?->value ?? '',
            'roles' => implode(', ', $profile->roles),
            'declaredLevels' => array_map(fn (DeclaredLevel $level): array => ['value' => $level->value, 'label' => $level->label()], DeclaredLevel::cases()),
        ];
    }
}
