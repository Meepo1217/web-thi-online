<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListStudentExamsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize query parameters before validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('search'))) {
            $trimmed = trim($this->input('search'));
            $this->merge([
                'search' => $trimmed === '' ? null : $trimmed,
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
            'search' => ['nullable', 'string', 'max:255'],
            'filter' => ['nullable', 'string', Rule::in(['all', 'ongoing', 'upcoming', 'trial', 'completed'])],
            'availability' => ['nullable', 'string', Rule::in(['all', 'open', 'upcoming'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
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
            'search.max' => 'Từ khóa tìm kiếm không được vượt quá 255 ký tự.',
            'filter.in' => 'Bộ lọc danh mục bài thi không hợp lệ.',
            'availability.in' => 'Bộ lọc trạng thái mở phòng không hợp lệ.',
            'page.integer' => 'Số trang phải là số nguyên dương.',
            'page.min' => 'Số trang phải lớn hơn hoặc bằng 1.',
            'per_page.integer' => 'Số lượng bài thi mỗi trang phải là số nguyên.',
            'per_page.min' => 'Số lượng bài thi mỗi trang tối thiểu là 1.',
            'per_page.max' => 'Số lượng bài thi mỗi trang không được vượt quá 50.',
        ];
    }
}
