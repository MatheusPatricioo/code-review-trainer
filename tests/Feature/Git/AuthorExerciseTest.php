<?php

declare(strict_types=1);

namespace Tests\Feature\Git;

use App\Contracts\CodeRunner;
use App\Contracts\GitHostingClient;
use App\Contracts\LlmClient;
use App\Data\AuthorGitCommit;
use App\Data\AuthorGitPullRequest;
use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseFormat;
use App\Enums\ExerciseType;
use App\Exceptions\GitHostingException;
use App\Jobs\EvaluateAuthorSubmissionJob;
use App\Jobs\EvaluateExerciseAnswerJob;
use App\Models\AuthorSubmission;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\Fakes\FakeCodeRunner;
use Tests\Fakes\FakeGitHostingClient;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

/**
 * Spec 3.2.1: with the Git mode on, I answer a code exercise with a pull request.
 */
class AuthorExerciseTest extends TestCase
{
    use RefreshDatabase;

    private FakeGitHostingClient $git;

    private FakeCodeRunner $codeRunner;

    private FakeLlmClient $llmClient;

    private Lesson $lesson;

    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['git.token' => 'secret-token', 'git.provider' => 'github', 'git.repository' => 'me/training']);
        $this->app->instance(GitHostingClient::class, $this->git = new FakeGitHostingClient);
        $this->app->instance(CodeRunner::class, $this->codeRunner = new FakeCodeRunner);
        $this->app->instance(LlmClient::class, $this->llmClient = new FakeLlmClient);
        $this->turnGitMode(on: true);

        $this->lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        $this->exercise = $this->codeExercise();
    }

    public function test_preparing_creates_the_base_branch_with_the_code_to_fix(): void
    {
        $this->prepare()->assertRedirect(route('exercises.show', $this->exercise));

        $branch = "exercise/{$this->exercise->id}";
        $this->assertSame([$branch => ["exercises/{$this->exercise->id}/answer.php" => TeachingExamples::BUGGY_CODE]], array_map(fn (array $sent): array => $sent['files'], $this->git->exerciseBranches));
        $this->assertSame([$branch, ExerciseFormat::Free], [$this->exercise->fresh()->git_branch, $this->exercise->fresh()->format]);
    }

    public function test_to_write_a_test_the_buggy_code_goes_in_its_own_file(): void
    {
        $this->exercise->update(['type' => ExerciseType::WriteTest, 'solution' => TeachingExamples::HIDDEN_TESTS, 'fixed_code' => TeachingExamples::FIXED_CODE]);

        $this->prepare();

        $files = $this->git->exerciseBranches["exercise/{$this->exercise->id}"]['files'];
        $this->assertSame(TeachingExamples::BUGGY_CODE, $files["exercises/{$this->exercise->id}/code.php"]);
        $this->assertStringContainsString('Write your test here', $files["exercises/{$this->exercise->id}/answer.php"]);
    }

    public function test_nothing_of_the_answer_key_is_sent(): void
    {
        $this->exercise->update([
            'solution' => '<?php // SECRET solution', 'hidden_tests' => '<?php // SECRET tests', 'fixed_code' => '<?php // SECRET fixed',
            'skeleton_code' => '<?php // SECRET skeleton', 'hint' => 'SECRET hint', 'parsons_blocks' => ['SECRET block'],
        ]);

        $this->prepare();

        $this->assertStringNotContainsString('SECRET', $this->git->everythingSent());
    }

    public function test_preparing_twice_keeps_the_branch_as_it_is(): void
    {
        $this->prepare();
        $this->git->exerciseBranches = [];

        $this->prepare();

        $this->assertSame([], $this->git->exerciseBranches);
    }

    public function test_an_exercise_already_started_in_the_editor_stays_there(): void
    {
        $this->exercise->update(['attempts' => 1, 'is_correct' => false, 'answer_status' => ExerciseAnswerStatus::Evaluated]);

        $this->prepare()->assertNotFound();
        $this->page()->assertInertia(fn (AssertableInertia $page) => $page->where('git', null)->etc());
    }

    public function test_a_concept_question_is_not_answered_with_a_pull_request(): void
    {
        $this->exercise->update(['type' => ExerciseType::Concept]);

        $this->prepare()->assertNotFound();
    }

    public function test_with_the_git_mode_off_the_exercise_stays_in_the_editor(): void
    {
        $this->turnGitMode(on: false);

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page->where('git', null)->etc());
        $this->prepare()->assertNotFound();
        $this->submit()->assertNotFound();
        $this->assertSame([], $this->git->exerciseBranches);
    }

    public function test_with_the_git_mode_on_the_page_waits_for_my_pull_request(): void
    {
        $this->prepare();

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('git.active', true)
            ->where('git.branch', "exercise/{$this->exercise->id}")
            ->where('git.answerPath', "exercises/{$this->exercise->id}/answer.php")
            ->where('git.submission', null)
            ->etc());
    }

    public function test_a_provider_error_while_preparing_is_shown(): void
    {
        $this->git->failWith(new GitHostingException('GitHub answered 401'));

        $this->prepare()->assertSessionHasErrors('git');

        $this->assertNull($this->exercise->fresh()->git_branch);
    }

    public function test_sending_runs_the_hidden_tests_with_the_code_of_my_branch(): void
    {
        $this->prepare();
        $this->openPullRequest();
        $this->checkPasses();

        $this->submit()->assertRedirect(route('exercises.show', $this->exercise));

        $exercise = $this->exercise->fresh();
        $this->assertSame([TeachingExamples::FIXED_CODE, 1, ExerciseAnswerStatus::Evaluating], [$exercise->answer, $exercise->attempts, $exercise->answer_status]);
        Queue::assertPushed(EvaluateExerciseAnswerJob::class, 1);
        Queue::assertPushed(EvaluateAuthorSubmissionJob::class, 1);
    }

    public function test_code_that_fails_the_hidden_tests_is_a_wrong_attempt(): void
    {
        $this->prepare();
        $this->openPullRequest();
        $this->checkFails();

        $this->submit();

        $this->assertSame([1, false], [$this->exercise->fresh()->attempts, $this->exercise->fresh()->is_correct]);
    }

    public function test_without_my_pull_request_nothing_counts_as_an_attempt(): void
    {
        $this->prepare();

        $this->submit()->assertSessionHasErrors('git');

        $this->assertSame([0, 0], [$this->exercise->fresh()->attempts, AuthorSubmission::query()->count()]);
    }

    public function test_a_pull_request_that_does_not_change_the_answer_is_refused(): void
    {
        $this->prepare();
        $this->openPullRequest(files: ['README.md' => 'Hello']);

        $this->submit()->assertSessionHasErrors('git');

        $this->assertSame(0, $this->exercise->fresh()->attempts);
    }

    public function test_the_author_side_is_judged_and_scored(): void
    {
        $this->sendAndJudge();

        $submission = AuthorSubmission::query()->sole();
        $this->assertSame(
            [ExerciseAnswerStatus::Evaluated, 10.0, 10.0, 8.0, 'Diga como testar.'],
            [$submission->status, $submission->branch_score, $submission->commits_score, $submission->pull_request_score, $submission->feedback],
        );
    }

    public function test_the_judge_sees_the_texts_but_not_the_reference_solution(): void
    {
        $this->exercise->update(['solution' => '<?php // SECRET solution']);

        $this->sendAndJudge();

        $prompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('fix(charges): skip orders already charged', $prompt);
        $this->assertStringContainsString('A retry charged twice.', $prompt);
        $this->assertStringNotContainsString('SECRET', $prompt);
    }

    public function test_merge_commits_made_by_git_are_not_judged(): void
    {
        $this->sendAndJudge(commits: [new AuthorGitCommit('fix(charges): skip orders already charged', 3, 1), new AuthorGitCommit("Merge branch 'main' into fix/x", 900, 30)]);

        $this->assertCount(1, AuthorSubmission::query()->sole()->commits);
    }

    public function test_the_page_shows_the_scores_and_the_problems(): void
    {
        $this->sendAndJudge(branch: 'my-fix', commits: [new AuthorGitCommit('fixed it', 3, 1)]);

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('git.submission.status', 'evaluated')
            ->where('git.submission.scores', ['branch' => 0, 'commits' => 5, 'pullRequest' => 8])
            ->where('git.submission.branchProblem', fn (string $problem): bool => str_contains($problem, 'tipo/descricao-curta'))
            ->where('git.submission.commits.0.problem', fn (string $problem): bool => str_contains($problem, 'tipo(escopo)'))
            ->etc());
    }

    public function test_sending_again_after_a_new_commit_is_a_new_evaluation(): void
    {
        $this->sendAndJudge(branch: 'my-fix');
        $this->exercise->fresh()->update(['answer_status' => ExerciseAnswerStatus::Evaluated, 'is_correct' => false]);
        $this->openPullRequest(files: [$this->answerPath() => TeachingExamples::FIXED_CODE."// again\n"]);
        $this->checkPasses();

        $this->submit();

        $submission = AuthorSubmission::query()->sole();
        $this->assertSame([2, ExerciseAnswerStatus::Evaluating, null], [$submission->attempts, $submission->status, $submission->branch_score]);
        $this->assertSame(2, $this->exercise->fresh()->attempts);
    }

    public function test_sending_the_same_code_again_does_not_spend_an_attempt(): void
    {
        $this->sendAndJudge(branch: 'my-fix');
        $this->exercise->fresh()->update(['answer_status' => ExerciseAnswerStatus::Evaluated, 'is_correct' => false]);
        $this->openPullRequest();

        $this->submit();

        $this->assertSame([1, 2], [$this->exercise->fresh()->attempts, AuthorSubmission::query()->sole()->attempts]);
    }

    public function test_a_finished_exercise_still_takes_a_better_author_side(): void
    {
        $this->sendAndJudge(branch: 'my-fix');
        $this->exercise->fresh()->update(['answer_status' => ExerciseAnswerStatus::Evaluated, 'is_correct' => true]);
        $this->openPullRequest();

        $this->submit();

        $this->assertSame([1, true], [$this->exercise->fresh()->attempts, $this->exercise->fresh()->is_correct]);
        $this->assertSame('fix/skip-charged-orders', AuthorSubmission::query()->sole()->branch);
    }

    public function test_a_double_click_sends_only_once(): void
    {
        $this->prepare();
        $this->openPullRequest();
        $this->checkPasses();

        $this->submit();
        $this->submit();

        $this->assertSame(1, $this->exercise->fresh()->attempts);
        Queue::assertPushed(EvaluateAuthorSubmissionJob::class, 1);
    }

    public function test_an_invalid_judgement_twice_marks_it_as_failed(): void
    {
        $this->prepare();
        $this->openPullRequest();
        $this->checkPasses();
        $this->submit();
        $this->llmClient->queueJsonResponse(['feedback' => '']);
        $this->llmClient->queueJsonResponse(['feedback' => '']);

        $this->judge();

        $this->assertSame(ExerciseAnswerStatus::EvaluationFailed, AuthorSubmission::query()->sole()->status);
    }

    public function test_the_dashboard_shows_the_author_averages_apart(): void
    {
        $this->sendAndJudge();

        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('authorWorkflow', ['count' => 1, 'branch' => 10, 'commits' => 10, 'pullRequest' => 8])
            ->etc());
    }

    public function test_the_dashboard_has_no_author_box_without_a_pull_request(): void
    {
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('authorWorkflow', null)->etc());
    }

    public function test_the_profile_counts_the_pull_requests_i_opened(): void
    {
        $this->sendAndJudge();

        $this->get('/profile')->assertInertia(fn (AssertableInertia $page) => $page->where('activities.1.authorPullRequests', 1)->etc());
    }

    /**
     * @param  list<AuthorGitCommit>|null  $commits
     */
    private function sendAndJudge(string $branch = 'fix/skip-charged-orders', ?array $commits = null): void
    {
        $this->prepare();
        $this->openPullRequest($branch, $commits);
        $this->checkPasses();
        $this->submit();
        $this->llmClient->queueJsonResponse([
            'commits' => [['describes_change' => true]], 'title_clear' => true, 'says_what' => true, 'says_why' => true, 'says_how_to_test' => false,
            'feedback' => 'Diga como testar.',
        ]);
        $this->judge();
    }

    private function judge(): void
    {
        $this->app->call([new EvaluateAuthorSubmissionJob(AuthorSubmission::query()->sole()->id), 'handle']);
    }

    /**
     * @param  list<AuthorGitCommit>|null  $commits
     * @param  array<string, string>|null  $files
     */
    private function openPullRequest(string $branch = 'fix/skip-charged-orders', ?array $commits = null, ?array $files = null): void
    {
        $this->git->authorPullRequestOn("exercise/{$this->exercise->id}", new AuthorGitPullRequest(
            9, 'https://github.com/me/training/pull/9', 'Skip orders already charged', 'A retry charged twice.', $branch,
            $commits ?? [new AuthorGitCommit('fix(charges): skip orders already charged', 3, 1)],
            $files ?? [$this->answerPath() => TeachingExamples::FIXED_CODE],
        ));
    }

    private function checkPasses(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
    }

    private function checkFails(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueError('FAILURES!', 1);
    }

    /**
     * @return TestResponse<Response>
     */
    private function prepare(): TestResponse
    {
        return $this->post(route('exercises.git.prepare', $this->exercise));
    }

    /**
     * @return TestResponse<Response>
     */
    private function submit(): TestResponse
    {
        return $this->post(route('exercises.git.submit', $this->exercise));
    }

    /**
     * @return TestResponse<Response>
     */
    private function page(): TestResponse
    {
        return $this->get(route('exercises.show', $this->exercise));
    }

    private function answerPath(): string
    {
        return "exercises/{$this->exercise->id}/answer.php";
    }

    private function codeExercise(): Exercise
    {
        return TeachingExamples::exercise($this->lesson, [
            'starting_code' => TeachingExamples::BUGGY_CODE, 'hidden_tests' => TeachingExamples::HIDDEN_TESTS, 'solution' => TeachingExamples::FIXED_CODE,
        ]);
    }

    private function turnGitMode(bool $on): void
    {
        $settings = new TrainingSettingsRepository;
        $settings->updateGitMode($settings->current(), $on, 'github', 'me/training');
    }
}
