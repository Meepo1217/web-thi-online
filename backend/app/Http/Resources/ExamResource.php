<?php

namespace App\Http\Resources;

use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Exam
 */
class ExamResource extends JsonResource
{
    private const STATUS_LABELS = [
        'draft' => 'Bản nháp',
        'active' => 'Đang diễn ra',
        'upcoming' => 'Sắp tới',
        'locked' => 'Bị khóa',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $startsAt = $this->starts_at;
        $endsAt = $this->ends_at;
        $createdAt = $this->created_at;
        $subjectName = $this->subject?->name ?? $this->subject_name;
        $ownerName = $this->createdBy?->name;
        $questionItems = $this->question_items ?? [];

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name ?? $this->title,
            'subject_id' => $this->subject_id,
            'subject' => $subjectName,
            'created_by' => $this->created_by,
            'created_by_name' => $ownerName,
            'owner' => $ownerName,
            'description' => $this->description,
            'duration' => $this->duration_minutes ?? $this->duration,
            'duration_minutes' => $this->duration_minutes ?? $this->duration,
            'questions' => $this->question_count ?? $this->total_questions,
            'question_count' => $this->question_count ?? $this->total_questions,
            'attempts' => $this->attempts,
            'status' => $this->status,
            'statusLabel' => self::STATUS_LABELS[$this->status] ?? ucfirst($this->status),
            'privacy' => $this->privacy,
            'passwordEnabled' => $this->password_enabled,
            'password' => ! $request->routeIs('admin.exams.index') && $this->password_enabled
                ? $this->password
                : null,
            'settings' => $this->settings ?? [],
            'questionItems' => $questionItems,
            'question_items' => $questionItems,
            'starts_at' => $startsAt?->toISOString(),
            'ends_at' => $endsAt?->toISOString(),
            'startDate' => $startsAt?->format('H:i d/m/Y'),
            'endDate' => $endsAt?->format('H:i d/m/Y'),
            'created_at' => $createdAt?->toISOString(),
            'createdDate' => $createdAt?->format('d/m/Y'),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
