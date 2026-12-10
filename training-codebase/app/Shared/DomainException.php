<?php

declare(strict_types=1);

namespace App\Shared;

use RuntimeException;

/**
 * A business rule was broken. The exception handler answers 422 with the message.
 */
abstract class DomainException extends RuntimeException {}
