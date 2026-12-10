<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The fix of a real bug could not be read: an unsupported link, or GitHub did not answer.
 */
final class RealBugSourceUnavailableException extends RuntimeException {}
