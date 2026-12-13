<?php

declare(strict_types=1);

use App\Http\Controllers\Audit\AuditController;
use App\Http\Controllers\Challenges\ConceptChallengeController;
use App\Http\Controllers\Challenges\TrainingController;
use App\Http\Controllers\Git\GitExerciseController;
use App\Http\Controllers\Git\GitPullRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Levels\LevelChangeController;
use App\Http\Controllers\Levels\LevelExamController;
use App\Http\Controllers\Levels\TrainingSettingsController;
use App\Http\Controllers\Placement\PlacementController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Profile\ProfileSettingsController;
use App\Http\Controllers\Progress\DashboardController;
use App\Http\Controllers\Progress\ReportController;
use App\Http\Controllers\PullRequests\PullRequestController;
use App\Http\Controllers\Reading\ReadingExamController;
use App\Http\Controllers\Reading\ReadingExerciseController;
use App\Http\Controllers\Reviews\ReviewController;
use App\Http\Controllers\Teaching\ExerciseController;
use App\Http\Controllers\Teaching\LessonController;
use App\Http\Controllers\Teaching\MistakeController;
use App\Http\Controllers\TrainingCodebase\TrainingCodebaseFileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/dashboard', DashboardController::class)->name('dashboard');

Route::controller(ReadingExamController::class)->prefix('reading/exams')->name('reading.exams.')->group(function (): void {
    Route::post('/', 'store')->name('store');
    Route::get('/{attempt}', 'show')->name('show');
});

Route::controller(ReadingExerciseController::class)->prefix('reading')->name('reading.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('/waiting', 'waiting')->name('waiting');
    Route::post('/warm-up', 'warmUp')->name('warm-up');
    Route::get('/{exercise}', 'show')->name('show');
    Route::post('/{exercise}/answer', 'answer')->name('answer');
    Route::post('/{exercise}/evaluate-again', 'evaluateAgain')->name('evaluate-again');
});

Route::controller(PullRequestController::class)->prefix('pull-requests')->name('pull-requests.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('/waiting', 'waiting')->name('waiting');
    Route::get('/{pullRequest}', 'show')->name('show');
});

Route::post('/training/next', [TrainingController::class, 'next'])->name('training.next');
Route::get('/challenges/waiting', [TrainingController::class, 'waiting'])->name('challenges.waiting');

Route::controller(ConceptChallengeController::class)->group(function (): void {
    Route::get('/challenges/{challenge}', 'show')->name('challenges.show');
    Route::post('/challenges/{challenge}/answer', 'answer')->name('challenges.answer');
    Route::post('/concept-answers/{answer}/why', 'answerWhy')->name('concept-answers.why');
    Route::post('/concept-answers/{answer}/evaluate-again', 'evaluateAgain')->name('concept-answers.evaluate-again');
});

Route::post('/pull-requests/{pullRequest}/review', [ReviewController::class, 'store'])->name('reviews.store');
Route::post('/pull-requests/{pullRequest}/git', [GitPullRequestController::class, 'publish'])->name('pull-requests.git.publish');
Route::post('/pull-requests/{pullRequest}/git/review', [GitPullRequestController::class, 'fetchReview'])->name('pull-requests.git.review');

// The file browser of the review: any file of the training codebase (feature 10).
Route::get('/training-codebase/file', TrainingCodebaseFileController::class)->name('training-codebase.file');
Route::get('/reviews/{review}', [ReviewController::class, 'show'])->name('reviews.show');
Route::post('/reviews/{review}/concept-answer', [ReviewController::class, 'answerConceptQuestion'])->name('reviews.concept-answer');
Route::post('/reviews/{review}/evaluate-again', [ReviewController::class, 'evaluateAgain'])->name('reviews.evaluate-again');
Route::post('/reviews/{review}/deep-dive', [ReviewController::class, 'submitDeepDive'])->name('reviews.deep-dive');
Route::post('/follow-ups/{followUpQuestion}/answer', [ReviewController::class, 'answerFollowUp'])->name('follow-ups.answer');
Route::post('/deep-dives/{deepDive}/ask-again', [ReviewController::class, 'askFollowUpAgain'])->name('deep-dives.ask-again');

Route::controller(LessonController::class)->name('lessons.')->group(function (): void {
    Route::post('/reviews/{review}/lesson', 'start')->name('start');
    Route::get('/lessons/{lesson}', 'show')->name('show');
    Route::post('/lessons/{lesson}/prepare-again', 'prepareAgain')->name('prepare-again');
    Route::post('/lessons/{lesson}/final-pull-request', 'finalPullRequest')->name('final-pull-request');
    Route::get('/lessons/{lesson}/final-waiting', 'finalWaiting')->name('final-waiting');
    Route::post('/lessons/{lesson}/next-round', 'nextRound')->name('next-round');
});

Route::controller(ExerciseController::class)->prefix('exercises')->name('exercises.')->group(function (): void {
    Route::get('/{exercise}', 'show')->name('show');
    Route::post('/{exercise}/check', 'check')->name('check');
    Route::post('/{exercise}/help', 'help')->name('help');
    Route::post('/{exercise}/easier-format', 'easierFormat')->name('easier-format');
    Route::post('/{exercise}/answer', 'answer')->name('answer');
    Route::post('/{exercise}/evaluate-again', 'evaluateAgain')->name('evaluate-again');
});

Route::controller(GitExerciseController::class)->prefix('exercises/{exercise}/git')->name('exercises.git.')->group(function (): void {
    Route::post('/', 'prepare')->name('prepare');
    Route::post('/submit', 'submit')->name('submit');
});

Route::get('/mistakes', [MistakeController::class, 'index'])->name('mistakes.index');

Route::controller(ReportController::class)->prefix('reports')->name('reports.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('/{report}', 'show')->name('show');
    Route::post('/{report}/write-again', 'writeAgain')->name('write-again');
    Route::get('/{report}/markdown', 'markdown')->name('markdown');
    Route::get('/{report}/pdf', 'pdf')->name('pdf');
});

Route::controller(AuditController::class)->prefix('audits')->name('audits.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/export', 'export')->name('export');
    Route::post('/import', 'import')->name('import');
});

Route::get('/settings', [TrainingSettingsController::class, 'edit'])->name('settings.edit');
Route::put('/settings', [TrainingSettingsController::class, 'update'])->name('settings.update');
Route::put('/settings/track', [TrainingSettingsController::class, 'switchTrack'])->name('settings.track');
Route::put('/settings/git', [TrainingSettingsController::class, 'updateGitMode'])->name('settings.git');
Route::get('/level-changes/{levelChange}', [LevelChangeController::class, 'show'])->name('level-changes.show');

Route::controller(LevelExamController::class)->prefix('level-exams')->name('level-exams.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('/{attempt}', 'show')->name('show');
    Route::post('/{attempt}/promote', 'promote')->name('promote');
});

Route::controller(ProfileSettingsController::class)->prefix('profile')->name('profile.')->group(function (): void {
    Route::get('/edit', 'edit')->name('edit');
    Route::put('/', 'update')->name('update');
    Route::get('/avatar', 'avatar')->name('avatar');
    Route::put('/theme', 'theme')->name('theme');
});

Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
Route::post('/profile/areas/{area}/train', [ProfileController::class, 'trainArea'])->name('profile.areas.train');

Route::controller(PlacementController::class)->prefix('placement')->name('placement.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/resume', 'uploadResume')->name('resume');
    Route::post('/manual', 'manual')->name('manual');
    Route::post('/skip', 'skip')->name('skip');
    Route::delete('/technical-lists', 'deleteTechnicalLists')->name('technical-lists.destroy');
    Route::get('/{placementTest}', 'show')->name('show');
    Route::put('/{placementTest}/technologies', 'saveTechnologies')->name('technologies');
    Route::post('/{placementTest}/answers', 'answer')->name('answers');
    Route::post('/{placementTest}/retry', 'retry')->name('retry');
});
