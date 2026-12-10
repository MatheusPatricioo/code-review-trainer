<?php

declare(strict_types=1);

namespace App\Http\Controllers\TrainingCodebase;

use App\Infrastructure\TrainingCodebase\TrainingCodebaseFiles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One file of the training codebase, for the file browser of the review (spec 5.5).
 */
final class TrainingCodebaseFileController
{
    public function __invoke(Request $request, TrainingCodebaseFiles $files): JsonResponse
    {
        $path = (string) $request->query('path', '');

        // A path outside the project gets the same answer as a missing file: nothing about the machine leaks.
        abort_unless($files->isInsideTheProject($path), 404);
        $content = $files->read($path);
        abort_if($content === null, 404);

        return response()->json(['path' => $path, 'content' => $content]);
    }
}
