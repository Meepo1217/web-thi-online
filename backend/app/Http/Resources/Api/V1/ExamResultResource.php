<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $durationSpentSeconds = ($this->started_at && $this->submitted_at)
            ? max(0, (int) $this->started_at->diffInSeconds($this->submitted_at))
            : null;

        return [
            'id' => $this->id,
            'exam_session_id' => $this->exam_session_id,
            'exam_id' => $this->exam_id,
            'user_id' => $this->user_id,
            'attempt_number' => $this->attempt_number,
            'raw_score' => $this->raw_score !== null ? (float) $this->raw_score : null,
            'penalty_percent' => $this->penalty_percent !== null ? (float) $this->penalty_percent : 0.0,
            'score' => $this->score !== null ? (float) $this->score : null,
            'status' => $this->status,
            'started_at' => $this->started_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'duration_spent_seconds' => $durationSpentSeconds,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'violation_count' => $this->violation_count,
            'violations_count' => $this->whenCounted('violations'),
            'total_questions' => $this->whenCounted('resultQuestions'),
            'correct_count' => $this->whenCounted('correct_answers_count'),
            'wrong_count' => $this->whenCounted('wrong_answers_count'),
            'student' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'student_code' => $this->user->student_code,
                'class_room' => $this->user->class_room,
            ]),
            'exam' => $this->whenLoaded('exam', fn () => [
                'id' => $this->exam->id,
                'code' => $this->exam->code,
                'title' => $this->exam->title,
                'pass_score' => $this->exam->pass_score !== null ? (float) $this->exam->pass_score : null,
            ]),
            'session' => $this->whenLoaded('session', fn () => [
                'id' => $this->session->id,
                'title' => $this->session->title,
                'room' => $this->session->room,
            ]),
            'violations' => ExamViolationResource::collection($this->whenLoaded('violations')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
