<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TitlePosition;

/**
 * The title next to my name (spec, section 8.7), in the chosen theme. The icon only exists in themes that have one.
 */
final readonly class Title
{
    public function __construct(
        public TitlePosition $position,
        public string $name,
        public ?string $icon,
    ) {}
}
