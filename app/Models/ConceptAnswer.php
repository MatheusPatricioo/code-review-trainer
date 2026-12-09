<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConceptAnswerStatus;
use App\Enums\WhyVerdict;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * My answer to a concept challenge, the answer to its "why" question and the scores.
 *
 * @property int $id
 * @property int $concept_challenge_id
 * @property string $answer
 * @property string|null $why_answer
 * @property ConceptAnswerStatus $status
 * @property list<int>|null $covered_key_points
 * @property list<string>|null $wrong_statements
 * @property WhyVerdict|null $why_verdict
 * @property float|null $answer_score
 * @property float|null $why_score
 * @property float|null $final_score
 * @property bool|null $passed
 * @property string|null $feedback
 * @property string|null $evaluated_by
 * @property Carbon|null $evaluated_at
 * @property string|null $evaluation_error
 * @property-read ConceptChallenge $challenge
 */
#[Fillable([
    'concept_challenge_id', 'answer', 'why_answer', 'status', 'covered_key_points', 'wrong_statements', 'why_verdict',
    'answer_score', 'why_score', 'final_score', 'passed', 'feedback', 'evaluated_by', 'evaluated_at', 'evaluation_error',
])]
class ConceptAnswer extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ConceptAnswerStatus::class,
            'covered_key_points' => 'array',
            'wrong_statements' => 'array',
            'why_verdict' => WhyVerdict::class,
            'answer_score' => 'float',
            'why_score' => 'float',
            'final_score' => 'float',
            'passed' => 'boolean',
            'evaluated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ConceptChallenge, $this>
     */
    public function challenge(): BelongsTo
    {
        return $this->belongsTo(ConceptChallenge::class, 'concept_challenge_id');
    }
}
