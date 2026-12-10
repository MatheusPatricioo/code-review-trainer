<?php

declare(strict_types=1);

namespace App\Http\Controllers\PullRequests;

use App\Data\ChecklistItem;
use App\Data\PullRequestTopic;
use App\Enums\Confidence;
use App\Enums\PullRequestStatus;
use App\Enums\ReviewAction;
use App\Enums\Severity;
use App\Enums\Track;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Git\GitPullRequestPresenter;
use App\Http\Presenters\PullRequests\PullRequestPresenter;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\PullRequests\FindPullRequestForTraining;
use App\UseCases\PullRequests\RequestPullRequestForTraining;
use App\UseCases\Reviews\BuildReviewChecklist;
use App\UseCases\Teaching\FindPendingLesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PullRequestController extends Controller
{
    public const string WAITING_SINCE = 'pull_request_waiting_since';

    public const string WAITING_TOPIC = 'pull_request_waiting_topic';

    public function index(PullRequestRepository $repository, PullRequestPresenter $presenter): Response
    {
        return Inertia::render('PullRequests/Index', [
            'pullRequests' => $repository->latestWithReviews(30)->map($presenter->presentInList(...))->values()->all(),
            'newPullRequestUrl' => route('pull-requests.store'),
        ]);
    }

    public function store(Request $request, RequestPullRequestForTraining $requestPullRequest, FindPendingLesson $findPendingLesson, TrainingSettingsRepository $settings): RedirectResponse
    {
        // The lesson is mandatory: after a failed review, the next pull request comes only when the topic is mastered.
        $pendingLesson = $findPendingLesson->execute();

        if ($pendingLesson !== null) {
            return redirect()->route('lessons.show', $pendingLesson);
        }

        $topic = $this->requestedTopic($request, $settings->current()->track);
        $pullRequest = $requestPullRequest->execute($topic);

        if ($pullRequest !== null) {
            return redirect()->route('pull-requests.show', $pullRequest);
        }

        $request->session()->put(self::WAITING_SINCE, now()->getTimestamp());
        $request->session()->put(self::WAITING_TOPIC, $topic === null ? null : [$topic->domain, $topic->topic]);

        return redirect()->route('pull-requests.waiting');
    }

    public function waiting(Request $request, FindPullRequestForTraining $findPullRequest): Response|RedirectResponse
    {
        $waitingTopic = $request->session()->get(self::WAITING_TOPIC);
        $pullRequest = $findPullRequest->execute(is_array($waitingTopic) ? new PullRequestTopic(...$waitingTopic) : null);

        if ($pullRequest !== null) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_TOPIC]);

            return redirect()->route('pull-requests.show', $pullRequest);
        }

        $waitingSince = Carbon::createFromTimestamp((int) $request->session()->get(self::WAITING_SINCE, now()->getTimestamp()));

        if ($waitingSince->diffInMinutes(now()) >= (int) config('review.on_demand_wait_minutes')) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_TOPIC]);

            return redirect()->route('pull-requests.index')
                ->with('error', 'Nenhum PR passou na validação a tempo. Tente gerar de novo; os rejeitados ficam registrados no banco.');
        }

        return Inertia::render('PullRequests/Waiting');
    }

    public function show(PullRequest $pullRequest, PullRequestPresenter $presenter, GitPullRequestPresenter $gitPresenter, TrainingSettingsRepository $settings, BuildReviewChecklist $checklist): Response|RedirectResponse
    {
        if ($pullRequest->review !== null) {
            return redirect()->route('reviews.show', $pullRequest->review);
        }

        // Still being validated, or rejected by the validator: not a pull request to review.
        abort_unless($pullRequest->status === PullRequestStatus::Ready, 404);

        // The answer key never reaches this page: only the pull request itself. The domain and the topic only show
        // after the review (interleaving, feature 13), so I find the problem without a hint.
        return Inertia::render('PullRequests/Show', [
            'pullRequest' => Arr::except($presenter->present($pullRequest), ['domain', 'topic']),
            'severities' => array_map(fn (Severity $severity): string => $severity->value, Severity::cases()),
            'actions' => array_map(fn (ReviewAction $action): array => ['value' => $action->value, 'label' => $action->label()], ReviewAction::cases()),
            'confidences' => array_map(fn (Confidence $confidence): array => ['value' => $confidence->value, 'label' => $confidence->label()], Confidence::cases()),
            'checklist' => array_map(fn (ChecklistItem $item): array => ['label' => $item->label, 'hint' => $item->hint], $checklist->execute($pullRequest)),
            'submitUrl' => route('reviews.store', $pullRequest),
            'idleLimitSeconds' => (int) config('review.idle_limit_seconds'),
            'git' => $gitPresenter->present($pullRequest, $settings->current()),
        ]);
    }

    /**
     * "Treinar este tópico" (dashboard): a domain and a topic of the active track (config/domains.php), or nothing for the usual next pull request.
     */
    private function requestedTopic(Request $request, Track $track): ?PullRequestTopic
    {
        $validated = $request->validate([
            'domain' => ['nullable', 'required_with:topic', 'string', Rule::in($track->domains())],
            'topic' => ['nullable', 'string', Rule::in(config("domains.{$track->value}.".$request->string('domain'), []))],
        ]);

        if (! isset($validated['topic'])) {
            return null;
        }

        return new PullRequestTopic($validated['domain'], $validated['topic']);
    }
}
