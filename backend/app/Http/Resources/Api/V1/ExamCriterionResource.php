<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamCriterionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_id' => $this->exam_id,
            'chapter_id' => $this->chapter_id,
            'difficulty' => $this->difficulty,
            'quantity' => $this->quantity,
            'score_per_question' => (float) $this->score_per_question,
            'chapter' => new ChapterResource($this->whenLoaded('chapter')),
        ];
    }
}
