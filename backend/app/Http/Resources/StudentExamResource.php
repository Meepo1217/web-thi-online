<?php

namespace App\Http\Resources;

use App\Models\ExamSession;
use App\Services\StudentExamSessionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExamSession
 */
class StudentExamResource extends JsonResource
{
    /**
     * Default university name shown on exam cards when no institution override exists.
     */
    private const string DEFAULT_SCHOOL_NAME = 'Đại học Kinh doanh và Công nghệ Hà Nội';

    /**
     * Transform the exam session resource into a student-facing card payload.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ExamSession $session */
        $session = $this->resource;
        $exam = $session->relationLoaded('exam') ? $session->exam : null;
        $state = StudentExamSessionService::buildStudentSessionState($session);

        $questionsCount = $exam !== null
            ? (int) ($exam->questions_count ?? $exam->total_questions ?? 0)
            : 0;

        $authorName = null;
        if ($session->relationLoaded('creator') && $session->creator !== null) {
            $authorName = $session->creator->name;
        } elseif ($exam !== null && $exam->relationLoaded('creator')) {
            $authorName = $exam->creator?->name;
        }

        return [
            'id' => $session->id,
            'exam_id' => $session->exam_id,
            'exam_code' => $exam?->code,
            'title' => $session->title !== '' ? $session->title : ($exam?->title ?? ''),
            'room_code' => $session->room,
            'department' => $session->department,
            'shift_label' => null,
            'mode' => $session->session_type,
            'mode_label' => $this->resolveModeLabel($session->session_type),
            'school_name' => self::DEFAULT_SCHOOL_NAME,
            'duration_minutes' => $session->effectiveDurationMinutes(),
            'is_unlimited_time' => $session->is_unlimited_time,
            'questions_count' => $questionsCount,
            'max_attempts' => $session->max_attempts > 0 ? $session->max_attempts : null,
            'starts_at' => $session->start_time?->toISOString(),
            'ends_at' => $session->end_time?->toISOString(),
            'availability_status' => $state['availability_status'],
            'category' => $state['category'],
            'attempts_used' => $state['attempts_used'],
            'completed_attempts_count' => $state['completed_attempts_count'],
            'attempts_remaining' => $state['attempts_remaining'],
            'has_in_progress_attempt' => $state['has_in_progress_attempt'],
            'can_start' => $state['can_start'],
            'subject' => $exam !== null && $exam->relationLoaded('subject') && $exam->subject !== null ? [
                'id' => $exam->subject->id,
                'code' => $exam->subject->code,
                'name' => $exam->subject->name,
                'description' => $exam->subject->description,
            ] : null,
            'author_name' => $authorName,
        ];
    }

    /**
     * Map an exam session type key to its Vietnamese display label.
     */
    protected function resolveModeLabel(string $sessionType): string
    {
        return match ($sessionType) {
            'practice' => 'Thi thử',
            'survey' => 'Khảo sát',
            default => 'Thi chính thức',
        };
    }
}
