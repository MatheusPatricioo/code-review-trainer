<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LevelExamStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One attempt at the reading level exam (passage to dev_1).
 *
 * @property int $id
 * @property LevelExamStatus $status
 * @property bool $early
 * @property float|null $total_accuracy
 * @property float|null $adaptive_accuracy
 * @property list<string>|null $failed_constructs
 * @property Carbon|null $finished_at
 * @property Carbon $created_at
 * @property-read Collection<int, ReadingExamItem> $items
 */
#[Fillable(['status', 'early', 'total_accuracy', 'adaptive_accuracy', 'failed_constructs', 'finished_at'])]
class ReadingExamAttempt extends Model
{
    protected function casts(): array
    {
        return [
            'status' => LevelExamStatus::class,
            'early' => 'boolean',
            'total_accuracy' => 'float',
            'adaptive_accuracy' => 'float',
            'failed_constructs' => 'array',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<ReadingExamItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReadingExamItem::class)->orderBy('position');
    }

    public function isFinished(): bool
    {
        return $this->status !== LevelExamStatus::InProgress;
    }
}
