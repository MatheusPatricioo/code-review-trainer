<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\ExecutedValue;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $construct
 * @property string $function_code
 * @property string $call_expression
 * @property string $expected_export
 * @property string $expected_json
 * @property string $generated_by
 * @property string|null $user_answer
 * @property bool|null $is_correct
 * @property Carbon|null $answered_at
 */
#[Fillable([
    'construct', 'function_code', 'call_expression', 'expected_export', 'expected_json',
    'generated_by', 'user_answer', 'is_correct', 'answered_at',
])]
class ReadingExercise extends Model
{
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'answered_at' => 'datetime',
        ];
    }

    public function isAnswered(): bool
    {
        return $this->answered_at !== null;
    }

    public function expectedValue(): ExecutedValue
    {
        return new ExecutedValue($this->expected_export, $this->expected_json);
    }
}
