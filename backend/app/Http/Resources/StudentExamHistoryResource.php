<?php

namespace App\Http\Resources;

use App\Models\ExamResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExamResult
 */
class StudentExamHistoryResource extends JsonResource
{
    /**
     * Transform a completed exam attempt into a student history table row.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ExamResult $result */
        $result = $this->resource;
        $session = $result->relationLoaded('examSession') ? $result->examSession : null;
        $exam = $result->relationLoaded('exam') ? $result->exam : null;
        $subject = $exam !== null && $exam->relationLoaded('subject') ? $exam->subject : null;

        $mode = $session?->session_type ?? 'official';
        $modeLabel = match ($mode) {
            'practice' => 'Thi thử',
            'survey' => 'Khảo sát',
            default => 'Chính thức',
        };

        $score = $result->score !== null ? round((float) $result->score, 2) : 0.0;
        $passingScore = $exam?->pass_score !== null ? round((float) $exam->pass_score, 2) : null;
        $isPassed = $passingScore !== null ? $score >= $passingScore : null;

        $statusLabel = match (true) {
            $result->status === 'auto_submitted' => 'Hết giờ (Tự nộp)',
            $isPassed === true => 'Đạt kết quả',
            $isPassed === false => 'Chưa đạt',
            default => 'Đã nộp bài',
        };

        $assignedCount = (int) ($result->getAttribute('result_questions_count') ?? 0);
        $totalQuestions = $assignedCount > 0 ? $assignedCount : (int) ($exam?->total_questions ?? 0);
        $correctCount = (int) ($result->getAttribute('correct_answers_count') ?? 0);

        return [
            'id' => $result->id,
            'attempt_id' => $result->id,
            'exam_session_id' => $result->exam_session_id,
            'exam_id' => $result->exam_id,
            'attempt_number' => $result->attempt_number,
            'title' => $session !== null && $session->title !== '' ? $session->title : ($exam?->title ?? ''),
            'room_code' => $session?->room ?? 'ONLINE',
            'exam_code' => $exam?->code,
            'subject' => $subject !== null ? [
                'id' => $subject->id,
                'code' => $subject->code,
                'name' => $subject->name,
            ] : null,
            'mode' => $mode,
            'mode_label' => $modeLabel,
            'score' => $score,
            'passing_score' => $passingScore,
            'is_passed' => $isPassed,
            'correct_count' => $correctCount,
            'total_questions' => $totalQuestions,
            'duration_seconds' => $result->durationSeconds(),
            'status' => $result->status,
            'status_label' => $statusLabel,
            'started_at' => $result->started_at?->toISOString(),
            'submitted_at' => $result->submitted_at?->toISOString(),
            'allow_review_questions' => (bool) ($session?->allow_review_questions ?? true),
        ];
    }
}

