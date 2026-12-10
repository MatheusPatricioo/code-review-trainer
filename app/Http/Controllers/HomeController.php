<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\ReadingExerciseRepository;
use Inertia\Inertia;
use Inertia\Response;

final class HomeController extends Controller
{
    public function __invoke(ReadingExerciseRepository $readingRepository): Response
    {
        return Inertia::render('Home', [
            'readingPassedOn' => $readingRepository->latestPassage()?->created_at->format('d/m/Y'),
            'readingUrl' => route('reading.index'),
            'reviewUrl' => route('pull-requests.index'),
            'nextUrl' => route('training.next'),
        ]);
    }
}
