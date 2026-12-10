<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'exam_result_id',
    'type',
    'detail',
    'ip_address',
    'user_agent',
    'occurred_at',
])]
class ExamViolation extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * Get the exam result associated with this violation event.
     *
     * @return BelongsTo<ExamResult, $this>
     */
    public function examResult(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class);
    }
}
