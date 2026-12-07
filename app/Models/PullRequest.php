<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\AnswerKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $domain
 * @property string $title
 * @property string $description
 * @property string $file_path
 * @property string $code
 * @property bool $has_issues
 * @property array{issues: list<array<string, mixed>>, acceptable_alternatives: list<array<string, mixed>>} $answer_key
 * @property string $generated_by
 * @property string $validated_by
 */
#[Fillable(['domain', 'title', 'description', 'file_path', 'code', 'has_issues', 'answer_key', 'generated_by', 'validated_by'])]
#[Hidden(['answer_key'])]
class PullRequest extends Model
{
    protected function casts(): array
    {
        return [
            'has_issues' => 'boolean',
            'answer_key' => 'array',
        ];
    }

    public function answerKey(): AnswerKey
    {
        return AnswerKey::fromArray($this->answer_key);
    }
}
