<?php

declare(strict_types=1);

namespace Tests\Unit\UseCases\Reviews;

use App\Contracts\LlmClient;
use App\Data\CommentMatch;
use App\Data\LineRange;
use App\Data\PullRequestFile;
use App\Data\ReviewJudgement;
use App\Data\SubmittedComment;
use App\Enums\LlmTask;
use App\Enums\Severity;
use App\Exceptions\InvalidLlmResponseException;
use App\UseCases\Reviews\AskValidatorToJudgeReview;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class AskValidatorToJudgeReviewTest extends TestCase
{
    private FakeLlmClient $llmClient;

    private AskValidatorToJudgeReview $askValidator;

    /** @var list<PullRequestFile> */
    private array $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->askValidator = $this->app->make(AskValidatorToJudgeReview::class);
        $this->files = [new PullRequestFile(PullRequestExamples::FILE_PATH, 'modified', "<?php\n", PullRequestExamples::code())];
    }

    public function test_it_turns_the_scores_from_zero_to_ten_into_rates(): void
    {
        $this->llmClient->queueJsonResponse($this->validAnswer());

        $judgement = $this->judge();

        $this->assertTrue($judgement->comments[0]->explanationCorrect);
        $this->assertSame(0.8, $judgement->comments[0]->quality);
        $this->assertSame(0.7, $judgement->prioritizationScore);
        $this->assertSame(0.6, $judgement->conceptAnswerScore);
        $this->assertSame('Faltou falar da chave de idempotência.', $judgement->conceptAnswerFeedback);
        $this->assertSame('Bom review.', $judgement->feedback);
    }

    public function test_it_reads_the_judgement_of_the_self_explanation(): void
    {
        $this->llmClient->queueJsonResponse($this->validAnswer());

        $judgement = $this->judge();

        $this->assertSame([false, 'O problema não é a validação.'], [$judgement->selfExplanationCorrect, $judgement->selfExplanationFeedback]);
    }

    public function test_the_validator_sees_the_self_explanation(): void
    {
        $this->llmClient->queueJsonResponse($this->validAnswer());

        $this->judge();

        $this->assertStringContainsString('It lacks input validation, so I request changes.', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_it_refuses_an_answer_without_the_self_explanation_judgement(): void
    {
        $answer = $this->validAnswer();
        unset($answer['self_explanation']);
        $this->llmClient->queueJsonResponse($answer)->queueJsonResponse($answer);

        $this->expectException(InvalidLlmResponseException::class);

        $this->judge();
    }

    public function test_it_uses_the_review_evaluation_task(): void
    {
        $this->llmClient->queueJsonResponse($this->validAnswer());

        $this->judge();

        $this->assertSame(LlmTask::JudgeReviewExplanations, $this->llmClient->receivedRequests()[0]->task);
    }

    public function test_the_validator_sees_the_comment_and_the_answer_key_item_it_matched(): void
    {
        $this->llmClient->queueJsonResponse($this->validAnswer());

        $this->judge();

        $prompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('A retry charges the customer twice.', $prompt);
        $this->assertStringContainsString('"type": "issue"', $prompt);
        $this->assertStringContainsString('Charge is not idempotent', $prompt);
    }

    public function test_the_validator_sees_the_code_the_general_comment_and_the_concept_answer(): void
    {
        $this->llmClient->queueJsonResponse($this->validAnswer());

        $this->judge();

        $prompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('File: '.PullRequestExamples::FILE_PATH.' (modified)', $prompt);
        $this->assertStringContainsString('Fix the double charge first.', $prompt);
        $this->assertStringContainsString('Why must a charging job be idempotent?', $prompt);
        $this->assertStringContainsString('Jobs can run more than once.', $prompt);
        $this->assertStringContainsString('Because it may run twice.', $prompt);
    }

    public function test_it_refuses_an_answer_without_one_judgement_per_comment(): void
    {
        $answer = $this->validAnswer();
        $answer['comments'] = [];
        $this->llmClient->queueJsonResponse($answer)->queueJsonResponse($answer);

        $this->expectException(InvalidLlmResponseException::class);

        $this->judge();
    }

    public function test_it_refuses_a_score_above_ten(): void
    {
        $answer = $this->validAnswer();
        $answer['prioritization_score'] = 11;
        $this->llmClient->queueJsonResponse($answer)->queueJsonResponse($answer);

        $this->expectException(InvalidLlmResponseException::class);

        $this->judge();
    }

    private function judge(): ReviewJudgement
    {
        return $this->askValidator->execute(
            $this->files,
            PullRequestExamples::answerKeyWithOneIssue(),
            'Fix the double charge first.',
            [new CommentMatch(new SubmittedComment(PullRequestExamples::FILE_PATH, new LineRange(6, 6), Severity::Blocker, 'A retry charges the customer twice.', null), issueIndex: 0, isAlternative: false)],
            'Because it may run twice.',
            'It lacks input validation, so I request changes.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validAnswer(): array
    {
        return [
            'comments' => [['comment_index' => 0, 'explanation_correct' => true, 'quality' => 8, 'feedback' => 'Certo.']],
            'prioritization_score' => 7,
            'concept_answer' => ['score' => 6, 'feedback' => 'Faltou falar da chave de idempotência.'],
            'self_explanation' => ['correct' => false, 'feedback' => 'O problema não é a validação.'],
            'feedback' => 'Bom review.',
        ];
    }
}
