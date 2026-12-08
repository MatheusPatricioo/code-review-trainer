<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\ReadingExerciseRepository;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(ReadingExerciseRepository $readingRepository): View
    {
        return view('home', ['readingPassage' => $readingRepository->latestPassage()]);
    }
}
