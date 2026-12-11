<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'exam_result_id',
    'question_id',
    'score',
    'order',
    'shuffled_answer_ids',
    'is_flagged',
])]
class ExamResultQuestion extends Model
{
    /**
     * Default attribute values mirrored from the database schema.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'score' => 1.00,
        'order' => 0,
        'is_flagged' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'float',
            'order' => 'integer',
            'shuffled_answer_ids' => 'array',
            'is_flagged' => 'boolean',
        ];
    }

    /**
     * Get the exam result that owns this assigned question.
     *
     * @return BelongsTo<ExamResult, $this>
     */
    public function examResult(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class);
    }

    /**
     * Get the question referenced by this assignment.
     *
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
