<?php

namespace App\Http\Requests\Api\V1\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class ExtendExamSessionRequest extends FormRequest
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
            'extra_minutes' => ['required', 'integer', 'min:1', 'max:180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'extra_minutes.required' => 'Vui lòng nhập số phút cần gia hạn.',
            'extra_minutes.min' => 'Số phút gia hạn tối thiểu là 1 phút.',
            'extra_minutes.max' => 'Số phút gia hạn tối đa mỗi lần là 180 phút.',
        ];
    }
}
