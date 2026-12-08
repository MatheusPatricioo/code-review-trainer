<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The run does not give one clear answer to the question, so the exercise is discarded.
 */
final class AmbiguousReadingExerciseException extends RuntimeException {}
