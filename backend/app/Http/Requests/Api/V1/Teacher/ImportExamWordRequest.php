<?php

namespace App\Http\Requests\Api\V1\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportExamWordRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:docx', 'max:10240'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'mode' => ['nullable', 'string', Rule::in(['append', 'replace'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Vui lòng chọn file Word (.docx) cần nhập.',
            'file.mimes' => 'File không đúng định dạng. Chỉ hỗ trợ file Word (.docx).',
            'file.max' => 'Dung lượng file Word tối đa là 10MB.',
            'chapter_id.exists' => 'Chương đã chọn không tồn tại.',
        ];
    }
}
