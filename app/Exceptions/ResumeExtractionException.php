<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ResumeExtractionException extends RuntimeException
{
    public static function unsupported(string $extension): self
    {
        return new self("Resumes must be PDF or DOCX, not \"{$extension}\".");
    }

    public static function unreadable(string $reason): self
    {
        return new self("The resume could not be read: {$reason}");
    }

    public static function withoutText(): self
    {
        return new self('The resume has no text to read (it may be a scanned image).');
    }
}
