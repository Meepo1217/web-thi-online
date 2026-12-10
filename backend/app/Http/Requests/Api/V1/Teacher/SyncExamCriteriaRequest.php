<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\QuestionDifficulty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncExamCriteriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'criteria' => ['required', 'array'],
            'criteria.*.chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'criteria.*.difficulty' => ['required', 'string', Rule::enum(QuestionDifficulty::class)],
            'criteria.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'criteria.*.score_per_question' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ];
    }
}
