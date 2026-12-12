<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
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
            'content' => $this->content,
            'type' => $this->type,
            'difficulty' => $this->difficulty,
            'image' => $this->image,
            'image_url' => $this->resolveImageUrl($this->image),
            'explanation' => $this->explanation,
            'created_by' => $this->created_by,
            'status' => $this->status,
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'chapter' => new ChapterResource($this->whenLoaded('chapter')),
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email,
            ]),
            'answers' => AnswerResource::collection($this->whenLoaded('answers')),
            'exam_questions_count' => $this->whenCounted('examQuestions'),
            'student_answers_count' => $this->whenCounted('studentAnswers'),
            'correct_answers_count' => $this->when(
                isset($this->correct_answers_count),
                fn () => (int) $this->correct_answers_count
            ),
            'exam_score' => $this->whenPivotLoaded('exam_questions', fn () => (float) $this->pivot->score),
            'exam_order' => $this->whenPivotLoaded('exam_questions', fn () => (int) $this->pivot->order),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function resolveImageUrl(?string $image): ?string
    {
        if ($image === null || $image === '') {
            return null;
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }

        return url('storage/'.ltrim($image, '/'));
    }
}
