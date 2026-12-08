<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The exercise is over (right or out of attempts) or my last answer is still being corrected.
 */
final class ExerciseNotAnswerableException extends RuntimeException {}
