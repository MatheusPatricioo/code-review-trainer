<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Enums\Track;
use App\Data\TechnicalProfile;
use App\Services\Placement\AiTechnologyFilter;
use App\Data\LlmRequest;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Enums\PlacementStatus;
use App\Enums\QuestionFormat;
use App\Enums\QuestionOrigin;
use App\Exceptions\InvalidGeneratedContentException;
use App\Models\PlacementTest;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\PlacementTestRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The questions of the current round (spec, section 4.4), written by the remote generator from the technical list only:
 * no resume, no personal data. Part of them are about the declared technologies and part are fixed fundamentals;
 * below dev_1 they are code reading questions.
 */
final class GeneratePlacementQuestions
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly PlacementQuestionRepository $questions,
        private readonly PlacementTestRepository $placements,
        private readonly AiTechnologyFilter $aiTechnologyFilter,
    ) {}

    public function execute(PlacementTest $test): void
    {
        $level = $test->current_level ?? $test->track->startingLevel();
        $count = (int) $test->current_round_size;
        $profile = $this->technicalProfileFor($test);
        $resumeCount = $this->resumeQuestions($test, $profile, $level, $count);
        $domains = $test->track->domains();
        $formats = $this->formatsOf($level);

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::GeneratePlacementQuestions,
                $this->promptLoader->load('generate_placement_questions', [
                    'level' => $level->value,
                    'level_guidelines' => $level->hasPullRequests() ? $level->generationGuidelines() : $this->readingGuidelines(),
                    'count' => $count,
                    'resume_count' => $resumeCount,
                    'fundamentals_count' => $count - $resumeCount,
                    'formats' => implode(', ', array_map(fn (QuestionFormat $format): string => '"'.$format->value.'"', $formats)),
                    'domains' => implode(', ', $domains),
                    'technical_profile' => json_encode($profile->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]),
                "Write the {$count} placement questions of level {$level->value} now.",
            ),
            [
                'questions' => ['required', 'array', 'size:'.$count],
                'questions.*' => ['required', 'array:origin,domain,format,statement,code,answer_key'],
                'questions.*.origin' => ['required', Rule::enum(QuestionOrigin::class)],
                'questions.*.domain' => ['required', Rule::in($domains)],
                'questions.*.format' => ['required', Rule::in(array_map(fn (QuestionFormat $format): string => $format->value, $formats))],
                'questions.*.statement' => ['required', 'string'],
                'questions.*.code' => ['present', 'nullable', 'string'],
                'questions.*.answer_key' => ['required', 'string'],
            ],
        );

        $generated = $response->payload['questions'];
        $generatedResumeCount = count(array_filter($generated, fn (array $question): bool => $question['origin'] === QuestionOrigin::Resume->value));

        if ($generatedResumeCount !== $resumeCount) {
            throw new InvalidGeneratedContentException("Expected {$resumeCount} questions about the resume, got {$generatedResumeCount}.");
        }

        DB::transaction(function () use ($test, $level, $generated): void {
            foreach (array_values($generated) as $index => $question) {
                $this->questions->create($test, $test->current_round, $index + 1, $level, [
                    'domain' => $question['domain'],
                    'origin' => $question['origin'],
                    'format' => $question['format'],
                    'statement' => trim($question['statement']),
                    'code' => $question['code'] === null || trim($question['code']) === '' ? null : rtrim($question['code']),
                    'answer_key' => trim($question['answer_key']),
                ]);
            }

            $this->placements->markStatus($test, PlacementStatus::Answering);
        });
    }

    /**
     * The AI track placement only sees the AI experience of the list.
     */
    private function technicalProfileFor(PlacementTest $test): TechnicalProfile
    {
        $profile = $test->technicalProfile();

        return $test->track === Track::Ai ? $this->aiTechnologyFilter->keepAiTechnologies($profile) : $profile;
    }

    /**
     * Without technologies, or in the code reading round, every question is a fundamental.
     */
    private function resumeQuestions(PlacementTest $test, TechnicalProfile $profile, Level $level, int $count): int
    {
        if (! $level->hasPullRequests() || $profile->technologies === []) {
            return 0;
        }

        $configured = $test->current_round === 1
            ? (int) config('placement.rounds.first_resume_questions')
            : (int) config('placement.rounds.follow_up_resume_questions');

        return min($configured, $count);
    }

    /**
     * @return list<QuestionFormat>
     */
    private function formatsOf(Level $level): array
    {
        return $level->hasPullRequests()
            ? [QuestionFormat::CodeReview, QuestionFormat::Why, QuestionFormat::Scenario]
            : [QuestionFormat::CodeReading];
    }

    private function readingGuidelines(): string
    {
        return 'Below dev_1: the trainee failed the junior questions. Check whether they can read and trace plain PHP code: '
            .'short functions (5 to 15 lines) with conditionals, loops and arrays, asking exactly what they return or print.';
    }
}
