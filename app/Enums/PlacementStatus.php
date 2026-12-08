<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The steps of a placement (spec, section 4.4, screen 9).
 */
enum PlacementStatus: string
{
    // The local model reads the resume.
    case Extracting = 'extracting';
    case ExtractionFailed = 'extraction_failed';
    // I check and edit the technical list (or type it in).
    case ReviewingTechnologies = 'reviewing_technologies';
    case GeneratingQuestions = 'generating_questions';
    case Answering = 'answering';
    case Evaluating = 'evaluating';
    case Completed = 'completed';
    case Skipped = 'skipped';
    // Generating or evaluating the questions failed: it can be asked again.
    case Failed = 'failed';
}
