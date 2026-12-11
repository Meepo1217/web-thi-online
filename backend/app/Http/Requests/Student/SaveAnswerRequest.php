<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveAnswerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize option_id / answer_id aliases before validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->exists('option_id') && $this->exists('answer_id')) {
            $this->merge([
                'option_id' => $this->input('answer_id'),
            ]);
        }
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
            'option_id' => ['nullable', 'integer', 'min:1'],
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
            'question_id.required' => 'Vui lòng chọn câu hỏi cần lưu đáp án.',
            'question_id.integer' => 'Mã câu hỏi không hợp lệ.',
            'question_id.min' => 'Mã câu hỏi không hợp lệ.',
            'option_id.integer' => 'Mã phương án trả lời không hợp lệ.',
            'option_id.min' => 'Mã phương án trả lời không hợp lệ.',
        ];
    }
}
