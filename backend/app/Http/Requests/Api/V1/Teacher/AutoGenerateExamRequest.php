<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\QuestionDifficulty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AutoGenerateExamRequest extends FormRequest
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
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'code' => ['nullable', 'string', 'max:50', 'unique:exams,code'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration' => ['required', 'integer', 'min:1', 'max:600'],
            'pass_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_answers' => ['nullable', 'boolean'],
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*.chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'criteria.*.difficulty' => ['required', 'string', Rule::enum(QuestionDifficulty::class)],
            'criteria.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'criteria.*.score_per_question' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ];
    }
}
