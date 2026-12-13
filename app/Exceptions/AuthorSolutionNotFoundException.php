<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * There is no pull request against the base branch of the exercise, or it does not change the answer file. The
 * message is shown to me.
 */
final class AuthorSolutionNotFoundException extends RuntimeException {}
