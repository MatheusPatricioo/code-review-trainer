<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class AnswerConceptQuestionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['answer' => ['required', 'string', 'max:5000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['answer' => 'resposta'];
    }

    public function answer(): string
    {
        return mb_scrub(trim((string) $this->validated('answer')), 'UTF-8');
    }
}
