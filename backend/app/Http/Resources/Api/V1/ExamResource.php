<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject_id' => $this->subject_id,
            'chapter_id' => $this->chapter_id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'duration' => $this->duration,
            'total_questions' => $this->total_questions,
            'pass_score' => (float) $this->pass_score,
            'shuffle_questions' => (bool) $this->shuffle_questions,
            'shuffle_answers' => (bool) $this->shuffle_answers,
            'status' => $this->status,
            'created_by' => $this->created_by,
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'chapter' => new ChapterResource($this->whenLoaded('chapter')),
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email,
            ]),
            'questions' => QuestionResource::collection($this->whenLoaded('questions')),
            'criteria' => ExamCriterionResource::collection($this->whenLoaded('criteria')),
            'exam_questions_count' => $this->whenCounted('examQuestions'),
            'criteria_count' => $this->whenCounted('criteria'),
            'sessions_count' => $this->whenCounted('sessions'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
