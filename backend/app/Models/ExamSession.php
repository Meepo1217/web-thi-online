<?php

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
    'late_submit_policy',
    'violation_penalty_mode',
    'score_publish_rule',
    'allow_review_questions',
    'allow_review_solutions',
    'status',
])]
class ExamSession extends Model
{
    use HasFactory;

    /**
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

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    /**
     * @param  Builder<ExamSession>  $query
     * @return Builder<ExamSession>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === UserRole::Admin) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($user): void {
            $subQuery->where('created_by', $user->id)
                ->orWhereHas('exam', function (Builder $examQuery) use ($user): void {
                    $examQuery->where('created_by', $user->id);
                });
        });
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
