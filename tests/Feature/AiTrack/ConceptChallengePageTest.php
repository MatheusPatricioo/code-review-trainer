<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Contracts\LlmClient;
use App\Enums\ConceptAnswerStatus;
use App\Enums\PullRequestStatus;
use App\Enums\Track;
use App\Enums\WhyVerdict;
use App\Jobs\EvaluateConceptAnswerJob;
use App\Models\ConceptAnswer;
use App\Models\ConceptChallenge;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ConceptChallengeExamples;
use Tests\Support\InspectsInertiaPages;
use Tests\TestCase;

class ConceptChallengePageTest extends TestCase
{
    use InspectsInertiaPages;
    use RefreshDatabase;

    private ConceptChallenge $challenge;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $settings = new TrainingSettingsRepository;
        $settings->switchTrack($settings->current(), Track::Ai);
        $this->challenge = ConceptChallengeExamples::readyChallenge();
    }

    public function test_the_challenge_page_shows_the_statement_and_asks_for_the_answer(): void
    {
        $this->get(route('challenges.show', $this->challenge))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Challenges/Show')
            ->where('challenge.statement', $this->challenge->statement)
            ->where('step', 'answer')
            ->etc());
    }

    public function test_the_answer_key_is_not_in_the_page_before_the_answer(): void
    {
        $response = $this->get(route('challenges.show', $this->challenge));

        $this->assertPageDoesNotContain($response, 'Os argumentos precisam ser validados');
        $this->assertPageDoesNotContain($response, 'Com tool calling o modelo escolhe');
        $this->assertPageDoesNotContain($response, 'Por que validar os argumentos');
    }

    public function test_answering_saves_the_answer_and_shows_the_why_question(): void
    {
        $this->post(route('challenges.answer', $this->challenge), ['answer' => 'O modelo escolhe a ferramenta e o código executa.'])
            ->assertRedirect(route('challenges.show', $this->challenge));

        $this->get(route('challenges.show', $this->challenge))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('step', 'why')
            ->where('answer.whyQuestion', 'Por que validar os argumentos que o modelo devolve?')
            ->etc());
    }

    public function test_the_answer_is_required(): void
    {
        $this->post(route('challenges.answer', $this->challenge), ['answer' => ''])->assertSessionHasErrors('answer');
    }

    public function test_a_second_answer_keeps_the_first(): void
    {
        $this->post(route('challenges.answer', $this->challenge), ['answer' => 'First answer.']);

        $this->post(route('challenges.answer', $this->challenge), ['answer' => 'Second answer.'])->assertRedirect(route('challenges.show', $this->challenge));

        $this->assertSame('First answer.', $this->challenge->answer->answer);
    }

    public function test_the_key_points_stay_hidden_while_the_why_is_pending(): void
    {
        $this->answer();

        $this->assertPageDoesNotContain($this->get(route('challenges.show', $this->challenge)), 'Os argumentos precisam ser validados');
    }

    public function test_answering_the_why_starts_the_evaluation(): void
    {
        $answer = $this->answer();

        $this->post(route('concept-answers.why', $answer), ['why_answer' => 'Porque a saída do modelo não é confiável.'])
            ->assertRedirect(route('challenges.show', $this->challenge));

        $this->assertSame(ConceptAnswerStatus::Evaluating, $answer->refresh()->status);
        Queue::assertPushed(EvaluateConceptAnswerJob::class);
    }

    public function test_the_why_answer_is_required(): void
    {
        $this->post(route('concept-answers.why', $this->answer()), ['why_answer' => ''])->assertSessionHasErrors('why_answer');
    }

    public function test_the_page_waits_while_the_answer_is_evaluated(): void
    {
        $this->answer(['why_answer' => 'Porque sim.', 'status' => ConceptAnswerStatus::Evaluating]);

        $this->get(route('challenges.show', $this->challenge))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('step', 'evaluating')
            ->where('result', null)
            ->etc());
    }

    public function test_the_result_shows_the_scores_and_which_key_points_i_covered(): void
    {
        $this->evaluatedAnswer();

        $this->get(route('challenges.show', $this->challenge))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('step', 'evaluated')
            ->where('result.finalScore', 6.2)
            ->where('result.passed', false)
            ->where('result.keyPoints.0.covered', true)
            ->where('result.keyPoints.1.covered', false)
            ->where('result.whyVerdict', 'Parcial')
            ->where('result.explanation', 'Com tool calling o modelo escolhe uma ferramenta declarada e devolve os argumentos em JSON.')
            ->etc());
    }

    public function test_a_failed_evaluation_can_be_tried_again(): void
    {
        $answer = $this->answer(['why_answer' => 'Porque sim.', 'status' => ConceptAnswerStatus::Failed, 'evaluation_error' => 'Invalid JSON.']);

        $this->post(route('concept-answers.evaluate-again', $answer))->assertRedirect(route('challenges.show', $this->challenge));

        $this->assertSame([ConceptAnswerStatus::Evaluating, null], [$answer->refresh()->status, $answer->evaluation_error]);
        Queue::assertPushed(EvaluateConceptAnswerJob::class);
    }

    public function test_an_evaluated_answer_is_not_evaluated_again(): void
    {
        $answer = $this->evaluatedAnswer();

        $this->post(route('concept-answers.evaluate-again', $answer));

        Queue::assertNotPushed(EvaluateConceptAnswerJob::class);
    }

    public function test_a_challenge_that_is_not_ready_is_not_shown(): void
    {
        $rejected = ConceptChallengeExamples::readyChallenge(['status' => PullRequestStatus::Rejected]);

        $this->get(route('challenges.show', $rejected))->assertNotFound();
    }

    public function test_the_whole_flow_reaches_the_result_without_a_real_llm(): void
    {
        $this->app->instance(LlmClient::class, (new FakeLlmClient)->queueJsonResponse(ConceptChallengeExamples::evaluationPayload([1, 2, 3])));
        $this->post(route('challenges.answer', $this->challenge), ['answer' => 'O modelo escolhe e o código executa.']);
        $answer = $this->challenge->answer;

        $this->post(route('concept-answers.why', $answer), ['why_answer' => 'Porque a saída não é confiável.']);
        app()->call([new EvaluateConceptAnswerJob($answer->id), 'handle']);

        $this->get(route('challenges.show', $this->challenge))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('step', 'evaluated')
            ->where('result.passed', true)
            ->etc());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function answer(array $attributes = []): ConceptAnswer
    {
        return $this->challenge->answer()->create([
            'answer' => 'O modelo escolhe a ferramenta e o código executa.',
            'status' => ConceptAnswerStatus::AwaitingWhyAnswer,
            ...$attributes,
        ]);
    }

    private function evaluatedAnswer(): ConceptAnswer
    {
        return $this->answer([
            'why_answer' => 'Porque pode vir errado.',
            'status' => ConceptAnswerStatus::Evaluated,
            'covered_key_points' => [0, 2],
            'wrong_statements' => [],
            'why_verdict' => WhyVerdict::Partial,
            'answer_score' => 6.7,
            'why_score' => 5.0,
            'final_score' => 6.2,
            'passed' => false,
            'feedback' => 'Faltou falar da validação.',
            'evaluated_by' => 'groq/groq-model',
            'evaluated_at' => now(),
        ]);
    }
}
