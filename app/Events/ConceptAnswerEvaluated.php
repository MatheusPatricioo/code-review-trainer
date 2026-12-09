<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ConceptAnswer;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An answer to a concept challenge of the AI track got its scores. Difficulty, levels, XP and the skill profile listen to it.
 */
final class ConceptAnswerEvaluated
{
    use Dispatchable;

    public function __construct(public readonly ConceptAnswer $answer) {}
}
