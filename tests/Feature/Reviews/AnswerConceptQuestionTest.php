<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Data\ReviewSubmission;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Exceptions\ConceptQuestionAlreadyAnsweredException;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class AnswerConceptQuestionTest extends TestCase
{
    use RefreshDatabase;

    private Review $review;

    private AnswerConceptQuestion $answerConceptQuestion;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');
        $this->review = $this->app->make(SubmitReview::class)->execute($pullRequest, new ReviewSubmission(ReviewAction::RequestChanges, 'Fix it.', [], 60));
        $this->answerConceptQuestion = $this->app->make(AnswerConceptQuestion::class);
    }

    public function test_it_saves_the_answer(): void
    {
        $this->answerConceptQuestion->execute($this->review, 'Because a job can run more than once.');

        $question = $this->review->conceptQuestion()->sole();
        $this->assertSame('Because a job can run more than once.', $question->answer);
        $this->assertNotNull($question->answered_at);
    }

    public function test_after_the_answer_the_review_is_evaluated(): void
    {
        $this->answerConceptQuestion->execute($this->review, 'Because a job can run more than once.');

        $this->assertSame(ReviewStatus::Evaluating, $this->review->fresh()->status);
    }

    public function test_the_question_is_answered_only_once(): void
    {
        $this->answerConceptQuestion->execute($this->review, 'First answer.');

        $this->expectException(ConceptQuestionAlreadyAnsweredException::class);

        $this->answerConceptQuestion->execute($this->review->fresh(), 'Second answer.');
    }
}
