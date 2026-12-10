<?php

declare(strict_types=1);

namespace App\Http\Controllers\Git;

use App\Enums\PullRequestStatus;
use App\Exceptions\GitHostingException;
use App\Http\Controllers\Controller;
use App\Models\PullRequest;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Git\PublishPullRequestToGit;
use Illuminate\Http\RedirectResponse;

final class GitPullRequestController extends Controller
{
    public function publish(PullRequest $pullRequest, PublishPullRequestToGit $publish, TrainingSettingsRepository $settings): RedirectResponse
    {
        abort_unless($settings->current()->git_enabled && $pullRequest->status === PullRequestStatus::Ready && $pullRequest->review === null, 404);

        try {
            $publish->execute($pullRequest);
        } catch (GitHostingException $exception) {
            return back()->withErrors(['git' => 'Não deu para abrir o PR no repositório de treino: '.$exception->getMessage()]);
        }

        return redirect()->route('pull-requests.show', $pullRequest);
    }
}
