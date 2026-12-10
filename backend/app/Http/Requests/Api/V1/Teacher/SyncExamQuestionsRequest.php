<?php

namespace App\Http\Requests\Api\V1\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class SyncExamQuestionsRequest extends FormRequest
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
            'questions' => ['required', 'array'],
            'questions.*.question_id' => ['required', 'integer', 'distinct', 'exists:questions,id'],
            'questions.*.score' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'questions.*.order' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
