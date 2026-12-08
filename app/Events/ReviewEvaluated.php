<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Review;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A review got its score. Features 5 (teaching) and 6 (metrics) listen to it.
 */
final class ReviewEvaluated
{
    use Dispatchable;

    public function __construct(public readonly Review $review) {}
}
