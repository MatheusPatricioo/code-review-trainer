<?php

declare(strict_types=1);

namespace App\UseCases\Git;

use App\Contracts\GitHostingClient;
use App\Data\AuthorGitCommit;
use App\Enums\ExerciseAnswerStatus;
use App\Exceptions\AuthorSolutionNotFoundException;
use App\Exceptions\ExerciseNotAnswerableException;
use App\Exceptions\GitHostingException;
use App\Jobs\EvaluateAuthorSubmissionJob;
use App\Models\Exercise;
use App\Repositories\AuthorSubmissionRepository;
use App\Services\Git\ExerciseRepositoryFiles;
use App\UseCases\Teaching\AnswerExercise;

/**
 * Spec 3.2.1, "Enviar solução": the code of my branch is answered like code from the editor (hidden tests and
 * correction), and the branch, the commits and the pull request get their own evaluation.
 */
final class SubmitAuthorSolution
{
    /** The same limit of the editor. */
    private const int MAX_ANSWER_CHARACTERS = 20000;

    public function __construct(
        private readonly GitHostingClient $git,
        private readonly ExerciseRepositoryFiles $files,
        private readonly AnswerExercise $answerExercise,
        private readonly AuthorSubmissionRepository $submissions,
    ) {}

    /**
     * @throws GitHostingException
     * @throws AuthorSolutionNotFoundException
     * @throws ExerciseNotAnswerableException
     */
    public function execute(Exercise $exercise): void
    {
        if ($exercise->answer_status === ExerciseAnswerStatus::Evaluating || $exercise->authorSubmission?->status === ExerciseAnswerStatus::Evaluating) {
            throw new ExerciseNotAnswerableException("Exercise {$exercise->id} is still being corrected.");
        }

        $pullRequest = $this->git->findAuthorPullRequest((string) $exercise->git_branch)
            ?? throw new AuthorSolutionNotFoundException("Não encontrei um PR aberto contra a branch {$exercise->git_branch}.");

        $path = $this->files->answerPath($exercise);
        $code = mb_scrub($pullRequest->changedFiles[$path] ?? '', 'UTF-8');

        if (trim($code) === '') {
            throw new AuthorSolutionNotFoundException("O seu PR não altera o arquivo {$path}.");
        }

        if (mb_strlen($code) > self::MAX_ANSWER_CHARACTERS) {
            throw new AuthorSolutionNotFoundException("O arquivo {$path} passa de ".self::MAX_ANSWER_CHARACTERS.' caracteres.');
        }

        // Sending again only to fix a message or the description is not another attempt at the code.
        if (! $exercise->isOver() && $code !== $exercise->answer) {
            $this->answerExercise->execute($exercise, $code);
        }

        // Merge commits are made by Git, with its own message.
        $commits = array_values(array_filter($pullRequest->commits, fn (AuthorGitCommit $commit): bool => ! str_starts_with($commit->message, 'Merge ')));
        EvaluateAuthorSubmissionJob::dispatch($this->submissions->record($exercise, $pullRequest, $commits)->id);
    }
}
