<?php

namespace App\Http\Requests\Student;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListStudentResultsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize query parameters (including dd/mm/yyyy date input) before validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('search'))) {
            $trimmed = trim($this->input('search'));
            $this->merge([
                'search' => $trimmed === '' ? null : $trimmed,
            ]);
        }

        if (is_string($this->input('from_date'))) {
            $rawDate = trim($this->input('from_date'));

            if ($rawDate === '') {
                $this->merge(['from_date' => null]);

                return;
            }

            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $rawDate) === 1) {
                $parsed = CarbonImmutable::createFromFormat('!d/m/Y', $rawDate);
                $errors = CarbonImmutable::getLastErrors();
                $hasWarnings = is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);

                if ($parsed !== false && ! $hasWarnings) {
                    $this->merge(['from_date' => $parsed->format('Y-m-d')]);
                }
            }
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
            'mode' => ['nullable', 'string', Rule::in(['all', 'official', 'practice', 'survey'])],
            'score_range' => ['nullable', 'string', Rule::in(['all', 'high', 'good', 'medium', 'fail'])],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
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
            'mode.in' => 'Bộ lọc chế độ thi không hợp lệ.',
            'score_range.in' => 'Bộ lọc mức điểm không hợp lệ.',
            'from_date.date_format' => 'Ngày bắt đầu lọc phải có định dạng dd/mm/yyyy hoặc YYYY-MM-DD.',
            'page.integer' => 'Số trang phải là số nguyên dương.',
            'page.min' => 'Số trang phải lớn hơn hoặc bằng 1.',
            'per_page.integer' => 'Số lượng kết quả mỗi trang phải là số nguyên.',
            'per_page.min' => 'Số lượng kết quả mỗi trang tối thiểu là 1.',
            'per_page.max' => 'Số lượng kết quả mỗi trang không được vượt quá 50.',
        ];
    }
}

