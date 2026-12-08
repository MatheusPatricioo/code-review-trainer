<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $attempts_count
 * @property float $recent_accuracy
 * @property array<string, float> $construct_accuracies
 * @property float|null $explanation_average
 * @property Carbon $created_at
 */
#[Fillable(['attempts_count', 'recent_accuracy', 'construct_accuracies', 'explanation_average'])]
class ReadingLevelPassage extends Model
{
    protected function casts(): array
    {
        return [
            'recent_accuracy' => 'float',
            'construct_accuracies' => 'array',
            'explanation_average' => 'float',
        ];
    }
}
