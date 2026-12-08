<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\DeepDive;
use App\Models\FollowUpQuestion;
use App\Repositories\DeepDiveRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\PullRequestFilesText;

/**
 * The deep dive model (task evaluate_deep_dive) asks the next follow-up question, one at a time, like an interview with
 * a specialist (spec, section 4.1). It sees the pull request, the expected concepts, my deep dive and the earlier answers.
 */
final class AskFollowUpQuestion
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly PullRequestFilesText $filesText,
        private readonly DeepDiveRepository $deepDives,
    ) {}

    public function execute(DeepDive $deepDive): ?FollowUpQuestion
    {
        $asked = $deepDive->followUpQuestions()->count();
        $total = (int) config('review.deep_dive.follow_up_questions');

        // Already asked (a repeated job) or the last one is still waiting for my answer.
        if ($asked >= $total || $deepDive->followUpQuestions()->whereNull('answer')->exists()) {
            return null;
        }

        $response = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::EvaluateDeepDive, $this->promptLoader->load('ask_follow_up_question', [
                'position' => (string) ($asked + 1),
                'total' => (string) $total,
            ]), $this->userPrompt($deepDive)),
            ['question' => ['required', 'string', 'min:10', 'max:1000']],
        );

        return $this->deepDives->addQuestion($deepDive, trim((string) $response->payload['question']), $response->answeredBy());
    }

    private function userPrompt(DeepDive $deepDive): string
    {
        $pullRequest = $deepDive->review->pullRequest;
        $answerKey = $pullRequest->answerKey();
        $earlier = $deepDive->followUpQuestions()->get()
            ->map(fn (FollowUpQuestion $question): string => "Question {$question->position}: {$question->question}\nAnswer: {$question->answer}")
            ->implode("\n\n");

        return "Pull request ({$pullRequest->domain} / {$pullRequest->topic}):\n{$pullRequest->title}\n{$pullRequest->description}"
            ."\n\nCode:\n".$this->filesText->format($pullRequest->files())
            ."\n\nExpected deep dive concepts (never reveal this list):\n- ".implode("\n- ", $answerKey->expectedDeepDiveConcepts)
            ."\n\nTrainee deep dive:\n{$deepDive->text}"
            ."\n\nEarlier follow-up questions:\n".($earlier === '' ? '(none)' : $earlier);
    }
}
