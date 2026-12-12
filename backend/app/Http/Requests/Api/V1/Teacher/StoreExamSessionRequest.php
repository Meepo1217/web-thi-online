<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\ExamSessionStatus;
use App\Enums\LateSubmitPolicy;
use App\Enums\ViolationPenaltyMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamSessionRequest extends FormRequest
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
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'title' => ['required', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:150'],
            'session_type' => ['nullable', 'string', Rule::in(['official', 'practice'])],
            'visibility' => ['nullable', 'string', Rule::in(['public', 'private', 'pin'])],
            'access_code' => ['nullable', 'string', 'max:50', 'unique:exam_sessions,access_code'],
            'duration' => ['required', 'integer', 'min:1', 'max:600'],
            'is_unlimited_time' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'date'],
            'end_time' => ['nullable', 'date', 'after:start_time'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_answers' => ['nullable', 'boolean'],
            'full_screen_lock' => ['nullable', 'boolean'],
            'block_tab_switch' => ['nullable', 'boolean'],
            'max_violations' => ['nullable', 'integer', 'min:0', 'max:50'],
            'auto_submit_on_violation' => ['nullable', 'boolean'],
            'late_submit_policy' => ['nullable', 'string', Rule::enum(LateSubmitPolicy::class)],
            'violation_penalty_mode' => ['nullable', 'string', Rule::enum(ViolationPenaltyMode::class)],
            'score_publish_rule' => ['nullable', 'string', Rule::in(['immediate', 'after_session', 'manual'])],
            'allow_review_questions' => ['nullable', 'boolean'],
            'allow_review_solutions' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', Rule::enum(ExamSessionStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exam_id.required' => 'Vui lòng chọn đề thi cho ca thi.',
            'exam_id.exists' => 'Đề thi đã chọn không tồn tại.',
            'title.required' => 'Vui lòng nhập tên ca thi.',
            'access_code.unique' => 'Mã PIN / Mã phòng thi này đã được sử dụng, vui lòng chọn mã khác.',
            'end_time.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
        ];
    }
}
