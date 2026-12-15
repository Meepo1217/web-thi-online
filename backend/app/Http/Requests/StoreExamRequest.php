<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $aliases = [
            'subject_id' => 'subjectId',
            'duration_minutes' => 'duration',
            'question_count' => 'questionCount',
            'created_by' => 'createdBy',
            'password_enabled' => 'passwordEnabled',
            'question_items' => 'questionItems',
            'starts_at' => 'startsAt',
            'ends_at' => 'endsAt',
        ];
        $normalized = [];

        foreach ($aliases as $field => $alias) {
            if (! $this->exists($field) && $this->exists($alias)) {
                $normalized[$field] = $this->input($alias);
            }
        }

        $code = $this->input('code');
        if (is_string($code)) {
            $normalized['code'] = mb_strtoupper(trim($code), 'UTF-8');
        }

        $settings = $this->input('settings');
        if (is_array($settings)) {
            if (! $this->exists('starts_at') && ! $this->exists('startsAt')
                && isset($settings['startDate'], $settings['startTime'])) {
                $normalized['starts_at'] = $settings['startDate'].' '.$settings['startTime'];
            }
            if (! $this->exists('ends_at') && ! $this->exists('endsAt')
                && isset($settings['endDate'], $settings['endTime'])) {
                $normalized['ends_at'] = $settings['endDate'].' '.$settings['endTime'];
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('exams', 'code')],
            'name' => ['required', 'string', 'max:180'],
            'subject_id' => ['required_without:subject', 'nullable', 'integer', 'exists:subjects,id'],
            'subject' => ['required_without:subject_id', 'string', 'max:255'],
            'created_by' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'question_count' => ['required', 'integer', 'min:1', 'max:200'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'active', 'upcoming', 'locked'])],
            'privacy' => ['sometimes', 'string', Rule::in(['private', 'public'])],
            'password_enabled' => ['sometimes', 'boolean'],
            'password' => ['required_if:password_enabled,true', 'nullable', 'string', 'max:255'],
            'settings' => ['sometimes', 'array'],
            'settings.startDate' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'settings.startTime' => ['sometimes', 'nullable', 'date_format:H:i'],
            'settings.endDate' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'settings.endTime' => ['sometimes', 'nullable', 'date_format:H:i'],
            'settings.maxAttempts' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'settings.maxViolations' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'settings.selectedChapters' => ['sometimes', 'array'],
            'settings.selectedChapters.*' => ['integer', 'min:0', 'max:200'],
            'settings.difficultyMatrix' => ['sometimes', 'array'],
            'settings.difficultyMatrix.*' => ['integer', 'min:0', 'max:200'],
            'settings.allowRetake' => ['sometimes', 'boolean'],
            'settings.autoSubmit' => ['sometimes', 'boolean'],
            'settings.randomizeQuestions' => ['sometimes', 'boolean'],
            'settings.randomizeAnswers' => ['sometimes', 'boolean'],
            'settings.blockCopyPaste' => ['sometimes', 'boolean'],
            'settings.requireFullscreen' => ['sometimes', 'boolean'],
            'settings.detectTabSwitch' => ['sometimes', 'boolean'],
            'settings.cameraMonitoring' => ['sometimes', 'boolean'],
            'settings.disableContextMenu' => ['sometimes', 'boolean'],
            'settings.matrixEnabled' => ['sometimes', 'boolean'],
            'settings.allowReview' => ['sometimes', 'boolean'],
            'settings.showCorrectAnswers' => ['sometimes', 'boolean'],
            'settings.showExplanations' => ['sometimes', 'boolean'],
            'question_items' => ['sometimes', 'array', 'max:200'],
            'question_items.*' => ['array'],
            'question_items.*.stem' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'question_items.*.options' => ['sometimes', 'array', 'size:4'],
            'question_items.*.options.*' => ['nullable', 'string', 'max:2000'],
            'question_items.*.answerIndex' => ['sometimes', 'integer', 'min:0', 'max:3'],
            'question_items.*.explanation' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'question_items.*.difficulty' => ['sometimes', 'string', Rule::in(['Nhận biết', 'Thông hiểu', 'Vận dụng', 'Vận dụng cao'])],
            'question_items.*.score' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny([
                    'starts_at',
                    'ends_at',
                    'settings.startDate',
                    'settings.startTime',
                    'settings.endDate',
                    'settings.endTime',
                ])) {
                    return;
                }

                $startsAt = $this->input('starts_at');
                $endsAt = $this->input('ends_at');

                if ($startsAt && $endsAt && Carbon::parse($endsAt)->lessThanOrEqualTo(Carbon::parse($startsAt))) {
                    $validator->errors()->add('ends_at', 'Thời gian đóng đề phải sau thời gian mở đề.');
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
            'code.required' => 'Vui lòng nhập mã đề thi.',
            'code.unique' => 'Mã đề thi đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên đề thi.',
            'subject_id.exists' => 'Môn học đã chọn không tồn tại.',
            'created_by.exists' => 'Người tạo đề thi không tồn tại.',
            'duration_minutes.required' => 'Vui lòng nhập thời lượng làm bài.',
            'duration_minutes.min' => 'Thời lượng làm bài phải ít nhất 1 phút.',
            'question_count.required' => 'Vui lòng nhập số câu hỏi.',
            'question_count.min' => 'Đề thi phải có ít nhất 1 câu hỏi.',
            'password.required_if' => 'Vui lòng nhập mật khẩu khi bật bảo vệ đề thi.',
            'settings.startDate.date_format' => 'Ngày mở đề không hợp lệ.',
            'settings.endDate.date_format' => 'Ngày đóng đề không hợp lệ.',
            'settings.startTime.date_format' => 'Giờ mở đề không hợp lệ.',
            'settings.endTime.date_format' => 'Giờ đóng đề không hợp lệ.',
            'question_items.*.score.numeric' => 'Điểm câu hỏi phải là một số.',
        ];
    }
}
