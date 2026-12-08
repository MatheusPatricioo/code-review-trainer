<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The lesson is not at the point where this step can happen (e.g. the final pull request before mastering the exercises).
 */
final class LessonStepNotAllowedException extends RuntimeException {}
