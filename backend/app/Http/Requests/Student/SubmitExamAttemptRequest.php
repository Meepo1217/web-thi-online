<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitExamAttemptRequest extends FormRequest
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
            'force_submit' => ['nullable', 'boolean'],
            'answers' => ['nullable', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'min:1'],
            'answers.*.option_id' => ['nullable', 'integer', 'min:1'],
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
            'force_submit.boolean' => 'Cờ xác nhận nộp bài không hợp lệ.',
            'answers.array' => 'Danh sách câu trả lời nộp kèm không hợp lệ.',
            'answers.*.question_id.required' => 'Thiếu mã câu hỏi trong dữ liệu nộp bài.',
            'answers.*.question_id.integer' => 'Mã câu hỏi trong dữ liệu nộp bài không hợp lệ.',
            'answers.*.option_id.integer' => 'Mã đáp án trong dữ liệu nộp bài không hợp lệ.',
        ];
    }
}
