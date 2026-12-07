<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The LLM answered with valid JSON, but the content breaks a rule checked in PHP.
 */
final class InvalidGeneratedContentException extends RuntimeException {}
