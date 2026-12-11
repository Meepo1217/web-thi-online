<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNotificationRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required_without:category', 'string', 'max:255'],
            'category' => ['sometimes', 'string', Rule::in([
                'Sự cố máy chủ & Khẩn cấp',
                'Bảo trì hệ thống',
                'Quy chế & Quy định',
                'Lịch thi & Ca thi',
                'Phúc khảo & Kết quả',
                'Tính năng',
                'Hướng dẫn kỹ thuật',
            ])],
            'content' => ['required_without_all:greeting,body', 'string', 'max:65535'],
            'greeting' => ['sometimes', 'nullable', 'string'],
            'body' => ['sometimes', 'nullable', 'string'],
            'target' => ['required', 'string', Rule::in([
                'Toàn bộ người dùng',
                'Thí sinh',
                'Giảng viên',
            ])],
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
            'title.required' => 'Vui lòng nhập tiêu đề thông báo.',
            'type.required' => 'Vui lòng chọn loại thông báo.',
            'content.required' => 'Vui lòng nhập nội dung thông báo.',
            'target.in' => 'Đối tượng nhận thông báo không hợp lệ.',
        ];
    }
}
