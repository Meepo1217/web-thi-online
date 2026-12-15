<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'exam_session_id',
    'exam_id',
    'user_id',
    'attempt_number',
    'raw_score',
    'penalty_percent',
    'score',
    'status',
    'started_at',
    'submitted_at',
    'ip_address',
    'user_agent',
    'violation_count',
])]
class ExamResult extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'raw_score' => 'decimal:2',
            'penalty_percent' => 'decimal:2',
            'score' => 'decimal:2',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'violation_count' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resultQuestions(): HasMany
    {
        return $this->hasMany(ExamResultQuestion::class)->orderBy('order');
    }

    public function studentAnswers(): HasMany
    {
        return $this->hasMany(StudentAnswer::class);
    }

    public function violations(): HasMany
    {
        return $this->hasMany(ExamViolation::class)->orderBy('occurred_at');
    }

    /**
     * Determine whether this attempt has finished (submitted or auto-submitted).
     */
    public function isCompleted(): bool
    {
        return in_array($this->status, ['submitted', 'auto_submitted', 'graded', 'disqualified'], true);
    }

    /**
     * Compute elapsed duration in seconds from started_at to submitted_at.
     */
    public function durationSeconds(): int
    {
        if ($this->started_at === null || $this->submitted_at === null) {
            return 0;
        }

        return max(0, (int) $this->started_at->diffInSeconds($this->submitted_at));
    }
}
