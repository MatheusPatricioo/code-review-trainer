<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Contracts\LlmClient;
use App\Enums\ConceptAnswerStatus;
use App\Enums\LlmTask;
use App\Enums\WhyVerdict;
use App\Events\ConceptAnswerEvaluated;
use App\Exceptions\ChallengeAlreadyAnsweredException;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\EvaluateConceptAnswerJob;
use App\Models\ConceptAnswer;
use App\Models\ConceptChallenge;
use App\UseCases\Challenges\AnswerConceptChallenge;
use App\UseCases\Challenges\AnswerWhyQuestion;
use App\UseCases\Challenges\EvaluateConceptAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ConceptChallengeExamples;
use Tests\TestCase;

class ConceptAnswerTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private ConceptChallenge $challenge;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        config(['scoring.passing_score' => 7.0, 'tracks.ai.concept_scoring' => ['answer_weight' => 0.7, 'why_weight' => 0.3, 'max_score_with_wrong_statement' => 4.0]]);
        $this->challenge = ConceptChallengeExamples::readyChallenge();
    }

    public function test_answering_saves_the_answer_and_waits_for_the_why(): void
    {
        $answer = app(AnswerConceptChallenge::class)->execute($this->challenge, 'O modelo escolhe a ferramenta e o código executa.');

        $this->assertSame([ConceptAnswerStatus::AwaitingWhyAnswer, 'O modelo escolhe a ferramenta e o código executa.'], [$answer->status, $answer->answer]);
    }

    public function test_a_challenge_is_answered_only_once(): void
    {
        app(AnswerConceptChallenge::class)->execute($this->challenge, 'First answer.');

        $this->expectException(ChallengeAlreadyAnsweredException::class);

        app(AnswerConceptChallenge::class)->execute($this->challenge->refresh(), 'Second answer.');
    }

    public function test_answering_the_why_starts_the_evaluation(): void
    {
        $answer = $this->answer();

        app(AnswerWhyQuestion::class)->execute($answer, 'Porque a saída do modelo não é confiável.');

        $this->assertSame(ConceptAnswerStatus::Evaluating, $answer->refresh()->status);
        Queue::assertPushed(EvaluateConceptAnswerJob::class);
    }

    public function test_the_why_is_answered_only_once(): void
    {
        $answer = $this->answer();
        app(AnswerWhyQuestion::class)->execute($answer, 'First.');

        $this->expectException(ChallengeAlreadyAnsweredException::class);

        app(AnswerWhyQuestion::class)->execute($answer->refresh(), 'Second.');
    }

    public function test_the_evaluation_is_done_by_the_validator_with_the_numbered_answer_key(): void
    {
        $this->evaluate([1, 2, 3]);

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::EvaluateConceptAnswer, $request->task);
        $this->assertStringContainsString('3. Serve para dados atuais ou ações no sistema que o modelo não tem.', $request->userPrompt);
        $this->assertStringContainsString('Porque a saída do modelo não é confiável.', $request->userPrompt);
    }

    public function test_covering_every_key_point_with_a_correct_why_passes_with_ten(): void
    {
        $answer = $this->evaluate([1, 2, 3]);

        $this->assertSame([ConceptAnswerStatus::Evaluated, 10.0, true], [$answer->status, $answer->final_score, $answer->passed]);
    }

    public function test_the_key_points_written_from_one_are_saved_from_zero(): void
    {
        $this->assertSame([0, 2], $this->evaluate([1, 3])->covered_key_points);
    }

    public function test_covering_one_key_point_of_three_fails(): void
    {
        $answer = $this->evaluate([1], whyVerdict: 'partial');

        $this->assertSame([WhyVerdict::Partial, false], [$answer->why_verdict, $answer->passed]);
    }

    public function test_a_wrong_statement_fails_even_with_every_key_point(): void
    {
        $answer = $this->evaluate([1, 2, 3], wrongStatements: ['The model runs the tool itself.']);

        $this->assertSame([['The model runs the tool itself.'], false], [$answer->wrong_statements, $answer->passed]);
    }

    public function test_the_feedback_and_the_judge_are_saved(): void
    {
        $answer = $this->evaluate([1, 2, 3]);

        $this->assertSame('Você explicou bem quem executa a ferramenta.', $answer->feedback);
        $this->assertNotNull($answer->evaluated_by);
    }

    public function test_an_evaluated_answer_announces_it(): void
    {
        Event::fake([ConceptAnswerEvaluated::class]);

        $this->evaluate([1, 2, 3]);

        Event::assertDispatched(ConceptAnswerEvaluated::class);
    }

    public function test_a_key_point_number_outside_the_answer_key_is_refused(): void
    {
        $answer = $this->answeredWithWhy();
        $outsideTheKey = ConceptChallengeExamples::evaluationPayload([1, 9]);
        $this->llmClient->queueJsonResponse($outsideTheKey)->queueJsonResponse($outsideTheKey);

        $this->expectException(InvalidLlmResponseException::class);

        app(EvaluateConceptAnswer::class)->execute($answer);
    }

    public function test_a_failed_evaluation_keeps_the_error_to_try_again(): void
    {
        $answer = $this->answeredWithWhy();

        (new EvaluateConceptAnswerJob($answer->id))->failed(new InvalidLlmResponseException('Not JSON.'));

        $this->assertSame([ConceptAnswerStatus::Failed, 'Not JSON.'], [$answer->refresh()->status, $answer->evaluation_error]);
    }

    private function answer(): ConceptAnswer
    {
        return app(AnswerConceptChallenge::class)->execute($this->challenge, 'O modelo devolve a ferramenta e os argumentos; o código executa depois de validar.');
    }

    private function answeredWithWhy(): ConceptAnswer
    {
        $answer = $this->answer();
        app(AnswerWhyQuestion::class)->execute($answer, 'Porque a saída do modelo não é confiável.');

        return $answer->refresh();
    }

    /**
     * @param  list<int>  $coveredKeyPoints
     * @param  list<string>  $wrongStatements
     */
    private function evaluate(array $coveredKeyPoints, string $whyVerdict = 'correct', array $wrongStatements = []): ConceptAnswer
    {
        $answer = $this->answeredWithWhy();
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::evaluationPayload($coveredKeyPoints, $whyVerdict, $wrongStatements));

        app(EvaluateConceptAnswer::class)->execute($answer);

        return $answer->refresh();
    }
}
