<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The constructs of the reading exam: the core goes through every unlocked construct, the adaptive part takes the weakest.
 */
final readonly class ReadingExamPlan
{
    /**
     * @param  list<string>  $coreConstructs
     * @param  list<string>  $adaptiveConstructs
     */
    public function __construct(
        public array $coreConstructs,
        public array $adaptiveConstructs,
    ) {}
}
