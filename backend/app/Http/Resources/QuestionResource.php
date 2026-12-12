<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $choiceFormat = in_array($this->type, ['single_choice', 'true_false'], true);
        $answers = $this->answers;

        return [
            'id' => $this->id,
            'chapter_id' => $this->chapter_id,
            'format' => str_replace('_', '-', $this->type),
            'stem' => $this->content,
            'options' => $choiceFormat ? $answers->pluck('content')->values()->all() : [],
            'answer' => $answers->firstWhere('is_correct', true)?->content,
            'explanation' => $this->explanation,
            'difficulty' => $this->difficulty,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
