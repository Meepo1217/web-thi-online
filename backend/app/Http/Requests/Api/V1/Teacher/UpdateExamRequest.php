<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\ExamStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamRequest extends FormRequest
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
        $exam = $this->route('exam');

        return [
            'subject_id' => ['sometimes', 'required', 'integer', 'exists:subjects,id'],
            'chapter_id' => ['sometimes', 'nullable', 'integer', 'exists:chapters,id'],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('exams', 'code')->ignore($exam),
            ],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration' => ['sometimes', 'required', 'integer', 'min:1', 'max:600'],
            'pass_score' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_answers' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'required', 'string', Rule::enum(ExamStatus::class)],
        ];
    }
}
