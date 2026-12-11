<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BookmarkQuestionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attempt_id' => ['nullable', 'integer', 'min:1'],
            'question_id' => ['required', 'integer', 'min:1'],
            'is_flagged' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attempt_id.integer' => 'Mã phiên làm bài không hợp lệ.',
            'attempt_id.min' => 'Mã phiên làm bài không hợp lệ.',
            'question_id.required' => 'Vui lòng chọn câu hỏi cần đánh dấu.',
            'question_id.integer' => 'Mã câu hỏi không hợp lệ.',
            'question_id.min' => 'Mã câu hỏi không hợp lệ.',
            'is_flagged.boolean' => 'Trạng thái đánh dấu câu hỏi không hợp lệ.',
        ];
    }
}
