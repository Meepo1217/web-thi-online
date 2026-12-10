<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'student_code' => $this->student_code,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'gender' => $this->gender,
            'status' => $this->status?->value ?? $this->status,
            'exam_results_count' => $this->whenCounted('examResults'),
            'avg_score' => $this->when(
                isset($this->exam_results_avg_score),
                fn () => $this->exam_results_avg_score !== null ? round((float) $this->exam_results_avg_score, 2) : null
            ),
            'recent_results' => ExamResultResource::collection($this->whenLoaded('examResults')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
