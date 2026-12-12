<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_id' => $this->exam_id,
            'created_by' => $this->created_by,
            'title' => $this->title,
            'room' => $this->room,
            'department' => $this->department,
            'session_type' => $this->session_type,
            'visibility' => $this->visibility,
            'access_code' => $this->access_code,
            'duration' => $this->duration,
            'is_unlimited_time' => (bool) $this->is_unlimited_time,
            'start_time' => $this->start_time?->toISOString(),
            'end_time' => $this->end_time?->toISOString(),
            'max_attempts' => $this->max_attempts,
            'shuffle_questions' => (bool) $this->shuffle_questions,
            'shuffle_answers' => (bool) $this->shuffle_answers,
            'full_screen_lock' => (bool) $this->full_screen_lock,
            'block_tab_switch' => (bool) $this->block_tab_switch,
            'max_violations' => $this->max_violations,
            'auto_submit_on_violation' => (bool) $this->auto_submit_on_violation,
            'late_submit_policy' => $this->late_submit_policy,
            'violation_penalty_mode' => $this->violation_penalty_mode,
            'score_publish_rule' => $this->score_publish_rule,
            'allow_review_questions' => (bool) $this->allow_review_questions,
            'allow_review_solutions' => (bool) $this->allow_review_solutions,
            'status' => $this->status,
            'results_count' => $this->whenCounted('results'),
            'in_progress_count' => $this->when(isset($this->in_progress_count), (int) $this->in_progress_count),
            'submitted_count' => $this->when(isset($this->submitted_count), (int) $this->submitted_count),
            'exam' => $this->whenLoaded('exam', fn () => [
                'id' => $this->exam->id,
                'code' => $this->exam->code,
                'title' => $this->exam->title,
                'duration' => $this->exam->duration,
                'total_questions' => $this->exam->total_questions,
                'status' => $this->exam->status,
                'subject' => $this->exam->relationLoaded('subject') && $this->exam->subject ? [
                    'id' => $this->exam->subject->id,
                    'code' => $this->exam->subject->code,
                    'name' => $this->exam->subject->name,
                ] : null,
            ]),
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
