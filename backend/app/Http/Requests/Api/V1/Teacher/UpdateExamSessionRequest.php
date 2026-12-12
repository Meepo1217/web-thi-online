<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\ExamSessionStatus;
use App\Enums\LateSubmitPolicy;
use App\Enums\ViolationPenaltyMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamSessionRequest extends FormRequest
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
        $session = $this->route('examSession');

        return [
            'exam_id' => ['sometimes', 'required', 'integer', 'exists:exams,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:150'],
            'session_type' => ['sometimes', 'string', Rule::in(['official', 'practice'])],
            'visibility' => ['sometimes', 'string', Rule::in(['public', 'private', 'pin'])],
            'access_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('exam_sessions', 'access_code')->ignore($session),
            ],
            'duration' => ['sometimes', 'required', 'integer', 'min:1', 'max:600'],
            'is_unlimited_time' => ['sometimes', 'boolean'],
            'start_time' => ['nullable', 'date'],
            'end_time' => ['nullable', 'date'],
            'max_attempts' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_answers' => ['sometimes', 'boolean'],
            'full_screen_lock' => ['sometimes', 'boolean'],
            'block_tab_switch' => ['sometimes', 'boolean'],
            'max_violations' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'auto_submit_on_violation' => ['sometimes', 'boolean'],
            'late_submit_policy' => ['sometimes', 'string', Rule::enum(LateSubmitPolicy::class)],
            'violation_penalty_mode' => ['sometimes', 'string', Rule::enum(ViolationPenaltyMode::class)],
            'score_publish_rule' => ['sometimes', 'string', Rule::in(['immediate', 'after_session', 'manual'])],
            'allow_review_questions' => ['sometimes', 'boolean'],
            'allow_review_solutions' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', Rule::enum(ExamSessionStatus::class)],
        ];
    }
}
