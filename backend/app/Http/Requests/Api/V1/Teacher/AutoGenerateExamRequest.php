<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\ExamStatus;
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
            'target_subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'code' => ['nullable', 'string', 'max:50', 'unique:exams,code'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration' => ['required', 'integer', 'min:1', 'max:600'],
            'pass_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', Rule::in([ExamStatus::Draft->value, ExamStatus::Published->value])],
            'variant_count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_answers' => ['nullable', 'boolean'],
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*.chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'criteria.*.difficulty' => ['nullable', 'string', Rule::enum(QuestionDifficulty::class)],
            'criteria.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'criteria.*.score_per_question' => ['nullable', 'numeric', 'min:0.05', 'max:100'],
        ];
    }
}
