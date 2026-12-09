<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Contracts\LlmClient;
use App\Enums\ConceptAnswerStatus;
use App\Enums\Level;
use App\Enums\SkillArea;
use App\Enums\Track;
use App\Enums\XpSource;
use App\Models\ConceptAnswer;
use App\Models\SkillProfileSnapshot;
use App\Models\XpTransaction;
use App\Repositories\TrainingRecordRepository;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Challenges\EvaluateConceptAnswer;
use App\UseCases\Profile\BuildProfilePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ConceptChallengeExamples;
use Tests\TestCase;

class ConceptAnswerConsequencesTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private TrainingSettingsRepository $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        config([
            'training.defaults' => ['mode' => 'recommended', 'level' => 'dev_1', 'difficulty' => 1],
            'training.difficulty.raise_after_passes' => 1,
            'scoring.passing_score' => 7.0,
        ]);
        $this->settings = new TrainingSettingsRepository;
        $this->settings->switchTrack($this->settings->current(), Track::Ai);
    }

    public function test_a_passed_answer_of_my_level_raises_the_difficulty_in_the_recommended_mode(): void
    {
        $this->answerAndEvaluate(passed: true);

        $this->assertSame(2, $this->settings->current()->difficulty);
    }

    public function test_a_passed_answer_gains_xp_on_the_ai_level_bar(): void
    {
        $this->answerAndEvaluate(passed: true);

        $transaction = XpTransaction::query()->sole();
        $this->assertSame([XpSource::ConceptAnswer, Track::Ai, Level::AiFundamentals, 50], [$transaction->source, $transaction->track, $transaction->level, $transaction->amount]);
    }

    public function test_an_evaluated_answer_feeds_the_ai_area_of_the_radar(): void
    {
        $this->answerAndEvaluate(passed: true);

        $this->assertSame(100, SkillProfileSnapshot::query()->sole()->profile()->valueOf(SkillArea::Ai));
    }

    public function test_an_evaluated_answer_counts_for_the_level_rules_of_its_level(): void
    {
        $this->answerAndEvaluate(passed: true);

        $records = app(TrainingRecordRepository::class)->ofLevel(Track::Ai, Level::AiFundamentals, null);
        $this->assertSame([1, 10.0, 0], [count($records), $records[0]->finalScore, $records[0]->falsePositiveCount]);
    }

    public function test_an_ai_answer_does_not_count_for_the_main_track_levels(): void
    {
        $this->answerAndEvaluate(passed: true);

        $this->assertSame([], app(TrainingRecordRepository::class)->ofLevel(Track::Main, Level::Dev1, null));
    }

    public function test_the_ai_progress_does_not_change_the_main_track_difficulty(): void
    {
        $this->answerAndEvaluate(passed: true);

        $this->settings->switchTrack($this->settings->current(), Track::Main);

        $this->assertSame([Level::Dev1, 1], [$this->settings->current()->currentLevel(), $this->settings->current()->difficulty]);
    }

    public function test_an_answer_evaluated_after_switching_to_the_main_track_does_not_move_the_main_difficulty(): void
    {
        $answer = $this->answeredChallenge();
        $this->settings->switchTrack($this->settings->current(), Track::Main);

        $this->evaluate($answer, passed: true);

        $this->assertSame(1, $this->settings->current()->difficulty);
    }

    public function test_the_profile_counts_the_answers_with_the_reviews_of_their_level(): void
    {
        $this->answerAndEvaluate(passed: true);
        $this->answerAndEvaluate(passed: false);

        $aiFundamentals = app(BuildProfilePage::class)->execute(null, null)->activities[0];

        $this->assertSame([Level::AiFundamentals, 2, 1], [$aiFundamentals->level, $aiFundamentals->reviews, $aiFundamentals->passedReviews]);
    }

    private function answerAndEvaluate(bool $passed): void
    {
        $this->evaluate($this->answeredChallenge(), $passed);
    }

    private function answeredChallenge(): ConceptAnswer
    {
        return ConceptChallengeExamples::readyChallenge()->answer()->create([
            'answer' => 'O modelo escolhe a ferramenta; o código valida e executa.',
            'why_answer' => 'Porque a saída do modelo não é confiável.',
            'status' => ConceptAnswerStatus::Evaluating,
        ]);
    }

    private function evaluate(ConceptAnswer $answer, bool $passed): void
    {
        $this->llmClient->queueJsonResponse(ConceptChallengeExamples::evaluationPayload($passed ? [1, 2, 3] : [], $passed ? 'correct' : 'wrong'));

        app(EvaluateConceptAnswer::class)->execute($answer);
    }
}
