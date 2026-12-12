<?php

namespace App\Http\Requests\Api\V1\Student;

use App\Enums\ViolationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordViolationRequest extends FormRequest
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
            'type' => [
                'required',
                'string',
                Rule::in([
                    ViolationType::TabSwitch->value,
                    ViolationType::ExitFullscreen->value,
                    ViolationType::WindowBlur->value,
                    ViolationType::CopyPaste->value,
                    ViolationType::ScreenshotAttempt->value,
                    ViolationType::DevtoolsOpen->value,
                    ViolationType::IpChanged->value,
                ]),
            ],
            'detail' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Loại vi phạm là bắt buộc.',
            'type.in' => 'Loại vi phạm không hợp lệ.',
            'detail.max' => 'Mô tả chi tiết tối đa 500 ký tự.',
        ];
    }
}
