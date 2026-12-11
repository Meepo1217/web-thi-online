<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNotificationRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'string', Rule::in([
                'Sự cố máy chủ & Khẩn cấp',
                'Bảo trì hệ thống',
                'Quy chế & Quy định',
                'Lịch thi & Ca thi',
                'Phúc khảo & Kết quả',
                'Tính năng',
                'Hướng dẫn kỹ thuật',
            ])],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string', 'max:65535'],
            'greeting' => ['sometimes', 'nullable', 'string'],
            'body' => ['sometimes', 'nullable', 'string'],
            'is_read' => ['sometimes', 'boolean'],
            'hasSchedule' => ['sometimes', 'boolean'],
            'startTime' => ['sometimes', 'nullable', 'string', 'max:255'],
            'endTime' => ['sometimes', 'nullable', 'string', 'max:255'],
            'impact' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Vui lòng chọn loại thông báo.',
            'title.required' => 'Vui lòng nhập tiêu đề thông báo.',
            'content.required' => 'Vui lòng nhập nội dung thông báo.',
        ];
    }
}
