<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\CodeRunner;
use App\Contracts\GitHostingClient;
use App\Contracts\LlmClient;
use App\Contracts\TopicSelector;
use App\Data\LevelCriteria;
use App\Data\ScoringWeights;
use App\Exceptions\GitHostingException;
use App\Infrastructure\CodeRunner\HttpCodeRunner;
use App\Infrastructure\Git\GitHubClient;
use App\Infrastructure\Git\GitLabClient;
use App\Infrastructure\Llm\OllamaLlmClient;
use App\Infrastructure\Llm\RemoteLlmClient;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Audit\ReviewAuditComparator;
use App\Services\Challenges\ConceptAnswerScorer;
use App\Services\Challenges\TrainingFormatDraw;
use App\Services\Git\AuthorWorkflowEvaluator;
use App\Services\Levels\DifficultyAdjuster;
use App\Services\Levels\ExamUnlockEvaluator;
use App\Services\Levels\LevelEvaluator;
use App\Services\Levels\LevelExamComposer;
use App\Services\Levels\LevelExamGrader;
use App\Services\Levels\ReadingExamComposer;
use App\Services\Levels\ReadingExamGrader;
use App\Services\Levels\ReadingReinforcementChecker;
use App\Services\Llm\LlmCallContext;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\LlmRouter;
use App\Services\Llm\PromptLoader;
use App\Services\Llm\ProviderRateLimiter;
use App\Services\Placement\AiTechnologyFilter;
use App\Services\Placement\PlacementRules;
use App\Services\Profile\SkillProfileCalculator;
use App\Services\Profile\TitleResolver;
use App\Services\Profile\XpCalculator;
use App\Services\Progress\SpacedRepetitionScheduler;
use App\Services\PullRequests\DomainInterleaver;
use App\Services\PullRequests\IssuePresenceDraw;
use App\Services\PullRequests\LineMatcher;
use App\Services\PullRequests\PrioritizedTopicSelector;
use App\Services\PullRequests\RandomTopicSelector;
use App\Services\PullRequests\TopicPicker;
use App\Services\PullRequests\WeakAreaDraw;
use App\Services\RealBugs\RealBugDraw;
use App\Services\Reviews\CommentMatcher;
use App\Services\Reviews\DepthScoreCalculator;
use App\Services\Reviews\ReferenceTimeCalculator;
use App\Services\Reviews\ReviewChecklist;
use App\Services\Reviews\ReviewScoreCalculator;
use App\Services\Reviews\VerdictJudge;
use App\Services\TrainingCodebase\PullRequestScopeDraw;
use App\UseCases\Progress\FindPreferredTopics;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use Prism\Prism\Prism;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PromptLoader::class, fn (): PromptLoader => new PromptLoader(resource_path('prompts')));

        $this->app->bind(RandomTopicSelector::class, fn (Application $app): RandomTopicSelector => new RandomTopicSelector(
            $app->make(PullRequestRepository::class),
            $app->make(TopicPicker::class),
            config('domains'),
            (int) config('review.recent_pull_requests_to_avoid'),
        ));

        $this->app->bind(TopicSelector::class, fn (Application $app): PrioritizedTopicSelector => new PrioritizedTopicSelector(
            $app->make(FindPreferredTopics::class),
            $app->make(RandomTopicSelector::class),
            $app->make(PullRequestRepository::class),
            config('domains'),
            (int) config('review.recent_pull_requests_to_avoid'),
        ));

        $this->app->bind(AiTechnologyFilter::class, fn (): AiTechnologyFilter => new AiTechnologyFilter(config('tracks.ai.placement_technology_keywords')));

        $this->app->bind(ReviewChecklist::class, fn (): ReviewChecklist => new ReviewChecklist(config('review.checklist'), (int) config('review.checklist_streak_to_hide')));
        $this->app->bind(WeakAreaDraw::class, fn (): WeakAreaDraw => new WeakAreaDraw((int) config('progress.radar_unknown_area_score')));
        $this->app->bind(TrainingFormatDraw::class, fn (): TrainingFormatDraw => new TrainingFormatDraw(config('tracks.ai.format_proportions')));

        $this->app->bind(ConceptAnswerScorer::class, fn (): ConceptAnswerScorer => new ConceptAnswerScorer(
            (float) config('tracks.ai.concept_scoring.answer_weight'),
            (float) config('tracks.ai.concept_scoring.why_weight'),
            (float) config('scoring.passing_score'),
            (float) config('tracks.ai.concept_scoring.max_score_with_wrong_statement'),
        ));

        $this->app->bind(SpacedRepetitionScheduler::class, fn (): SpacedRepetitionScheduler => new SpacedRepetitionScheduler(
            config('progress.review_intervals_days'),
        ));

        $this->app->bind(ReviewAuditComparator::class, fn (): ReviewAuditComparator => new ReviewAuditComparator(
            (float) config('scoring.passing_score'),
            (float) config('audit.score_tolerance'),
        ));

        $this->app->bind(DifficultyAdjuster::class, fn (): DifficultyAdjuster => new DifficultyAdjuster(
            (int) config('training.difficulty.raise_after_passes'),
            (int) config('training.difficulty.lower_after_failures'),
            (int) config('training.difficulty.min'),
            (int) config('training.difficulty.max'),
        ));

        $this->app->bind(LevelEvaluator::class, fn (): LevelEvaluator => new LevelEvaluator(new LevelCriteria(
            promotionWindow: (int) config('training.promotion.window'),
            promotionMinAverage: (float) config('training.promotion.min_average'),
            promotionMinDomainAverage: (float) config('training.promotion.min_domain_average'),
            promotionMaxFalsePositiveRate: (float) config('training.promotion.max_false_positive_rate'),
            demotionWindow: (int) config('training.demotion.window'),
            demotionMaxAverage: (float) config('training.demotion.max_average'),
            demotionFailedLessonRounds: (int) config('training.demotion.failed_lesson_rounds'),
            stagnationReviews: (int) config('training.demotion.stagnation_reviews'),
        )));

        $this->app->bind(LevelExamComposer::class, fn (): LevelExamComposer => new LevelExamComposer(
            (int) config('training.exam.core_size'),
            (int) config('training.exam.adaptive_size'),
        ));

        $this->app->bind(LevelExamGrader::class, fn (): LevelExamGrader => new LevelExamGrader(
            (float) config('training.exam.min_total'),
            (float) config('training.exam.min_adaptive'),
        ));

        $this->app->bind(SkillProfileCalculator::class, fn (): SkillProfileCalculator => new SkillProfileCalculator(
            (float) config('profile.skills.recency_half_life_days'),
            (float) config('profile.skills.level_exam_weight'),
        ));

        $this->app->bind(PlacementRules::class, fn (): PlacementRules => new PlacementRules(
            (float) config('placement.rules.most_right_ratio'),
            (float) config('placement.rules.partly_right_ratio'),
            (int) config('placement.rules.difficulty_when_most_right'),
            (int) config('training.difficulty.min'),
        ));

        $this->app->bind(XpCalculator::class, fn (): XpCalculator => new XpCalculator(
            config('xp.review'),
            config('xp.difficulty'),
            config('xp.bonuses'),
            config('xp.exercise_format_multipliers'),
        ));

        $this->app->bind(TitleResolver::class, fn (): TitleResolver => new TitleResolver(
            config('themes.themes'),
            (int) config('themes.late_from_difficulty'),
        ));

        $this->app->bind(ExamUnlockEvaluator::class, fn (): ExamUnlockEvaluator => new ExamUnlockEvaluator(
            (int) config('training.exam_unlock.min_reviews'),
            (int) config('training.exam_unlock.early_reviews'),
            (float) config('training.exam_unlock.early_min_average'),
        ));

        $this->app->bind(ReadingExamComposer::class, fn (): ReadingExamComposer => new ReadingExamComposer(
            (int) config('reading.exam.core_size'),
            (int) config('reading.exam.adaptive_size'),
        ));

        $this->app->bind(ReadingExamGrader::class, fn (): ReadingExamGrader => new ReadingExamGrader(
            (float) config('reading.exam.min_total_accuracy'),
            (float) config('reading.exam.min_adaptive_accuracy'),
        ));

        $this->app->bind(ReadingReinforcementChecker::class, fn (): ReadingReinforcementChecker => new ReadingReinforcementChecker(
            (int) config('reading.reinforcement.window'),
            (int) config('reading.reinforcement.min_correct'),
        ));

        $this->app->bind(DomainInterleaver::class, fn (): DomainInterleaver => new DomainInterleaver((int) config('review.max_same_domain_in_a_row')));
        $this->app->bind(IssuePresenceDraw::class, fn (): IssuePresenceDraw => new IssuePresenceDraw((float) config('review.clean_pull_request_ratio')));
        $this->app->bind(RealBugDraw::class, fn (): RealBugDraw => new RealBugDraw((float) config('real_bugs.share')));
        $this->app->bind(PullRequestScopeDraw::class, fn (): PullRequestScopeDraw => new PullRequestScopeDraw(
            config('training_codebase.share_by_level'),
            config('training_codebase.modules_by_domain'),
        ));

        $this->app->singleton(LineMatcher::class, fn (): LineMatcher => new LineMatcher((int) config('review.line_tolerance')));

        $this->app->bind(CommentMatcher::class, fn (): CommentMatcher => new CommentMatcher(new LineMatcher((int) config('review.comment_line_tolerance'))));

        $this->app->singleton(ReviewScoreCalculator::class, fn (): ReviewScoreCalculator => new ReviewScoreCalculator(
            ScoringWeights::fromArray(config('scoring.weights')),
            (float) config('scoring.false_positive_penalty'),
            (float) config('scoring.noise_multiplier_with_serious_issues'),
            (float) config('scoring.passing_score'),
            (float) config('scoring.deep_dive.weight'),
        ));

        $this->app->singleton(DepthScoreCalculator::class, fn (): DepthScoreCalculator => new DepthScoreCalculator(
            (float) config('scoring.deep_dive.components.coverage'),
            (float) config('scoring.deep_dive.components.technical_accuracy'),
            (float) config('scoring.deep_dive.components.trade_offs'),
            (float) config('scoring.deep_dive.components.follow_ups'),
        ));

        $this->app->singleton(ReferenceTimeCalculator::class, fn (): ReferenceTimeCalculator => new ReferenceTimeCalculator(
            (int) config('scoring.reference_time.base_seconds'),
            (int) config('scoring.reference_time.seconds_per_changed_line'),
            (int) config('scoring.reference_time.seconds_per_file'),
            config('scoring.reference_time.level_multipliers'),
            (float) config('scoring.reference_time.difficulty_step'),
        ));

        $this->app->singleton(VerdictJudge::class, fn (): VerdictJudge => new VerdictJudge(config('review.correct_actions')));

        $this->app->singleton(LlmModelResolver::class, fn (): LlmModelResolver => new LlmModelResolver(
            config('llm.tasks'),
            config('llm.providers'),
            config('llm.local_provider'),
        ));

        $this->app->singleton(LlmCallContext::class);

        $this->app->bind(ProviderRateLimiter::class, fn (Application $app): ProviderRateLimiter => new ProviderRateLimiter(
            $app->make(RateLimiter::class),
            config('llm.providers'),
        ));

        $this->app->bind(RemoteLlmClient::class, fn (Application $app): RemoteLlmClient => new RemoteLlmClient(
            $app->make(Prism::class),
            $app->make(LlmModelResolver::class),
            $app->make(ProviderRateLimiter::class),
            array_map(fn (array $provider): ?string => $provider['api_key'] ?? null, config('prism.providers')),
            (int) config('llm.timeout_seconds'),
            (int) config('llm.max_rate_limit_wait_seconds'),
        ));

        $this->app->bind(OllamaLlmClient::class, fn (Application $app): OllamaLlmClient => new OllamaLlmClient(
            $app->make(Prism::class),
            $app->make(LlmModelResolver::class),
            (int) config('llm.timeout_seconds'),
        ));

        $this->app->bind(LlmClient::class, fn (Application $app): LlmRouter => new LlmRouter(
            $app->make(LlmModelResolver::class),
            $app->make(RemoteLlmClient::class),
            $app->make(OllamaLlmClient::class),
            $app->make(LlmCallContext::class),
        ));

        $this->app->bind(CodeRunner::class, fn (Application $app): HttpCodeRunner => new HttpCodeRunner(
            $app->make(HttpFactory::class),
            (string) config('code_runner.url'),
            (int) config('code_runner.request_timeout_seconds'),
        ));

        $this->app->bind(AuthorWorkflowEvaluator::class, fn (): AuthorWorkflowEvaluator => new AuthorWorkflowEvaluator(
            config('git.types'),
            (int) config('git.max_commit_header_length'),
            (int) config('git.max_commits'),
            (int) config('git.max_commit_lines'),
        ));

        $this->app->bind(GitHostingClient::class, function (Application $app): GitHostingClient {
            // The settings page can change the provider and the repository; the token only lives in .env.
            $settings = $app->make(TrainingSettingsRepository::class)->current();
            $repository = (string) ($settings->git_repository ?? config('git.repository'));

            if ($repository === '') {
                throw new GitHostingException('Set GIT_REPOSITORY in .env to use the Git mode.');
            }

            return match ($settings->git_provider ?? config('git.provider')) {
                'github' => new GitHubClient($repository),
                'gitlab' => new GitLabClient($repository),
                default => throw new GitHostingException('GIT_PROVIDER must be github or gitlab.'),
            };
        });
    }
}
