<?php

namespace App\Models;

use Database\Factories\ExamResultFactory;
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
    /** @use HasFactory<ExamResultFactory> */
    use HasFactory;

    /**
     * Default attribute values mirrored from the database schema.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'attempt_number' => 1,
        'status' => 'in_progress',
        'violation_count' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'score' => 'float',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'violation_count' => 'integer',
        ];
    }

    /**
     * Get the exam session associated with this result.
     *
     * @return BelongsTo<ExamSession, $this>
     */
    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    /**
     * Get the exam template associated with this result.
     *
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Get the student who took this exam attempt.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the assigned question snapshots for this attempt.
     *
     * @return HasMany<ExamResultQuestion, $this>
     */
    public function resultQuestions(): HasMany
    {
        return $this->hasMany(ExamResultQuestion::class)->orderBy('order');
    }

    /**
     * Get the per-question answers recorded for this attempt.
     *
     * @return HasMany<StudentAnswer, $this>
     */
    public function studentAnswers(): HasMany
    {
        return $this->hasMany(StudentAnswer::class);
    }

    /**
     * Get the anti-cheat violation logs recorded for this attempt.
     *
     * @return HasMany<ExamViolation, $this>
     */
    public function violations(): HasMany
    {
        return $this->hasMany(ExamViolation::class);
    }

    /**
     * Determine whether this attempt has finished (submitted or auto-submitted).
     */
    public function isCompleted(): bool
    {
        return in_array($this->status, ['submitted', 'auto_submitted'], true);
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
