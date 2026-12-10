<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ExamSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'exam_id',
    'created_by',
    'title',
    'room',
    'department',
    'session_type',
    'visibility',
    'access_code',
    'duration',
    'is_unlimited_time',
    'start_time',
    'end_time',
    'max_attempts',
    'shuffle_questions',
    'shuffle_answers',
    'full_screen_lock',
    'block_tab_switch',
    'max_violations',
    'auto_submit_on_violation',
    'score_publish_rule',
    'allow_review_questions',
    'allow_review_solutions',
    'status',
])]
class ExamSession extends Model
{
    /** @use HasFactory<ExamSessionFactory> */
    use HasFactory;

    /**
     * Default attribute values mirrored from the database schema.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'session_type' => 'official',
        'visibility' => 'public',
        'is_unlimited_time' => false,
        'max_attempts' => 1,
        'shuffle_questions' => true,
        'shuffle_answers' => true,
        'full_screen_lock' => true,
        'block_tab_switch' => true,
        'max_violations' => 3,
        'auto_submit_on_violation' => true,
        'score_publish_rule' => 'after_session',
        'allow_review_questions' => true,
        'allow_review_solutions' => true,
        'status' => 'draft',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration' => 'integer',
            'is_unlimited_time' => 'boolean',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'max_attempts' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
            'full_screen_lock' => 'boolean',
            'block_tab_switch' => 'boolean',
            'max_violations' => 'integer',
            'auto_submit_on_violation' => 'boolean',
            'allow_review_questions' => 'boolean',
            'allow_review_solutions' => 'boolean',
        ];
    }

    /**
     * Scope a query to publicly listed sessions.
     *
     * @param  Builder<ExamSession>  $query
     * @return Builder<ExamSession>
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): Builder
    {
        return $query->where('visibility', 'public');
    }

    /**
     * Scope a query to published or active sessions.
     *
     * @param  Builder<ExamSession>  $query
     * @return Builder<ExamSession>
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'active']);
    }

    /**
     * Get the underlying exam template for this session.
     *
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Get the teacher or admin who created this exam session.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the student results recorded for this exam session.
     *
     * @return HasMany<ExamResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    /**
     * Resolve the effective exam duration in minutes from session override or exam template.
     */
    public function effectiveDurationMinutes(): int
    {
        if ($this->duration !== null && $this->duration > 0) {
            return $this->duration;
        }

        if ($this->relationLoaded('exam') && $this->exam !== null) {
            return (int) $this->exam->duration;
        }

        return 45;
    }

    /**
     * Resolve the student-facing availability status at the given point in time.
     */
    public function resolveAvailabilityStatus(?CarbonInterface $now = null): string
    {
        $referenceTime = $now ?? now();

        if ($this->status === 'draft') {
            return 'draft';
        }

        if (in_array($this->status, ['closed', 'ended'], true)) {
            return 'closed';
        }

        if ($this->end_time !== null && $this->end_time->lt($referenceTime)) {
            return 'closed';
        }

        if ($this->start_time !== null && $this->start_time->gt($referenceTime)) {
            return 'upcoming';
        }

        return 'open';
    }
}
