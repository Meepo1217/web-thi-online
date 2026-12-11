<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize frontend field names and subject codes before validation.
     */
    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        if (is_string($code)) {
            $this->merge(['code' => mb_strtoupper(trim($code), 'UTF-8')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $subjectId = $this->route('id') ?? $this->route('subject');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($subjectId)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:65535'],
            'created_by' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Mã môn học đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên môn học.',
            'created_by.required' => 'Vui lòng chọn người sở hữu môn học.',
            'created_by.exists' => 'Người sở hữu đã chọn không tồn tại.',
        ];
    }
}
