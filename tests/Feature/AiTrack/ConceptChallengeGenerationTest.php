<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Contracts\LlmClient;
use App\Data\PullRequestTopic;
use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Enums\PullRequestStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\GenerateConceptChallengeJob;
use App\Models\ConceptChallenge;
use App\UseCases\Challenges\GenerateConceptChallenge;
use App\UseCases\Challenges\RequestConceptChallenge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ConceptChallengeExamples;
use Tests\TestCase;

class ConceptChallengeGenerationTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequestTopic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->topic = new PullRequestTopic('tool_calling', 'validating tool arguments');
    }

    public function test_an_approved_challenge_is_ready_with_its_hidden_answer_key(): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::generatedPayload())->queueJsonResponse(['approved' => true, 'problems' => null]);

        $challenge = $this->generate();

        $this->assertSame([PullRequestStatus::Ready, 3], [$challenge->status, count($challenge->answerKey()->keyPoints)]);
        $this->assertArrayNotHasKey('answer_key', $challenge->toArray());
    }

    public function test_the_challenge_keeps_the_track_level_topic_type_and_difficulty_asked(): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::generatedPayload())->queueJsonResponse(['approved' => true, 'problems' => null]);

        $challenge = $this->generate();

        $this->assertSame(
            ['ai', Level::AiApplied, 'tool_calling', 'validating tool arguments', ChallengeType::Scenario, 3],
            [$challenge->track->value, $challenge->level, $challenge->domain, $challenge->topic, $challenge->type, $challenge->difficulty],
        );
    }

    public function test_the_generator_writes_and_the_independent_validator_checks(): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::generatedPayload())->queueJsonResponse(['approved' => true, 'problems' => null]);

        $this->generate();

        $tasks = array_map(fn ($request) => $request->task, $this->llmClient->receivedRequests());
        $this->assertSame([LlmTask::GenerateConceptChallenge, LlmTask::CheckConceptChallenge], $tasks);
    }

    public function test_the_validator_receives_the_answer_key_to_check_it(): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::generatedPayload())->queueJsonResponse(['approved' => true, 'problems' => null]);

        $this->generate();

        $this->assertStringContainsString('2. Os argumentos precisam ser validados antes de executar.', $this->llmClient->receivedRequests()[1]->userPrompt);
    }

    public function test_a_challenge_the_validator_does_not_approve_is_rejected_with_the_reason(): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::generatedPayload())->queueJsonResponse(['approved' => false, 'problems' => 'Key point 3 is wrong.']);

        $challenge = $this->generate();

        $this->assertSame([PullRequestStatus::Rejected, 'The validator did not approve: Key point 3 is wrong.'], [$challenge->status, $challenge->rejection_reason]);
    }

    public function test_an_invalid_validator_answer_rejects_the_challenge(): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::generatedPayload())->queueResponse('not json')->queueResponse('still not json');

        $this->assertSame(PullRequestStatus::Rejected, $this->generate()->status);
    }

    public function test_a_challenge_with_a_single_key_point_is_refused(): void
    {
        $payload = [...ConceptChallengeExamples::generatedPayload(), 'key_points' => ['Only one point.']];
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->generate();
    }

    public function test_the_job_tries_again_after_a_rejected_challenge(): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::generatedPayload())->queueJsonResponse(['approved' => false, 'problems' => 'Trivial.']);

        (new GenerateConceptChallengeJob(Level::AiApplied, ChallengeType::Scenario, 3, $this->topic))->handle(app(GenerateConceptChallenge::class));

        Queue::assertPushed(GenerateConceptChallengeJob::class, fn (GenerateConceptChallengeJob $job): bool => $job->attempt === 2);
    }

    public function test_requesting_a_challenge_gives_a_ready_one_i_have_not_answered(): void
    {
        $ready = ConceptChallengeExamples::readyChallenge();

        $this->assertTrue($ready->is(app(RequestConceptChallenge::class)->execute(Level::AiFundamentals, ChallengeType::Concept, 1)));
    }

    public function test_requesting_a_challenge_without_a_ready_one_starts_the_generation(): void
    {
        $this->assertNull(app(RequestConceptChallenge::class)->execute(Level::AiFundamentals, ChallengeType::Concept, 1));

        Queue::assertPushed(GenerateConceptChallengeJob::class, fn (GenerateConceptChallengeJob $job): bool => $job->level === Level::AiFundamentals && $job->topic->domain !== '');
    }

    public function test_requesting_again_while_one_is_being_generated_does_not_start_another(): void
    {
        ConceptChallengeExamples::readyChallenge(['status' => PullRequestStatus::Validating]);

        app(RequestConceptChallenge::class)->execute(Level::AiFundamentals, ChallengeType::Concept, 1);

        Queue::assertNotPushed(GenerateConceptChallengeJob::class);
    }

    public function test_a_rejected_challenge_is_never_offered(): void
    {
        ConceptChallengeExamples::readyChallenge(['status' => PullRequestStatus::Rejected]);

        $this->assertNull(app(RequestConceptChallenge::class)->execute(Level::AiFundamentals, ChallengeType::Concept, 1));
    }

    private function generate(): ConceptChallenge
    {
        return app(GenerateConceptChallenge::class)->execute(Level::AiApplied, ChallengeType::Scenario, 3, $this->topic);
    }
}
