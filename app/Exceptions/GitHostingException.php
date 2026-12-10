<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * GitHub or GitLab refused or did not answer (bad token, missing repository, network).
 */
final class GitHostingException extends RuntimeException {}
