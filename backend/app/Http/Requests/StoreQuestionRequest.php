<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'format' => ['required', 'string', Rule::in(['single-choice', 'true-false', 'short-answer', 'essay'])],
            'stem' => ['required', 'string', 'max:20000'],
            'options' => ['nullable', 'array', 'max:10'],
            'options.*' => ['required', 'string', 'max:2000'],
            'answer' => [
                'nullable',
                'string',
                'max:5000',
                Rule::when($this->input('format') === 'true-false', ['required', Rule::in(['Đúng', 'Sai'])]),
            ],
            'explanation' => ['nullable', 'string', 'max:20000'],
            'difficulty' => ['sometimes', 'string', Rule::in(['easy', 'medium', 'hard'])],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('format') !== 'single-choice') {
                    return;
                }

                $options = $this->input('options');
                $answer = $this->input('answer');

                if (! is_array($options) || count($options) < 2) {
                    $validator->errors()->add('options', 'Câu hỏi trắc nghiệm cần ít nhất 2 lựa chọn.');

                    return;
                }

                if (! is_string($answer) || ! in_array($answer, $options, true)) {
                    $validator->errors()->add('answer', 'Đáp án đúng phải trùng với một lựa chọn.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'format.required' => 'Vui lòng chọn dạng câu hỏi.',
            'stem.required' => 'Vui lòng nhập nội dung câu hỏi.',
        ];
    }
}
