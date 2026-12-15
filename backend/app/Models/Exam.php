<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'subject_id',
    'subject_name',
    'chapter_id',
    'code',
    'title',
    'name',
    'description',
    'duration',
    'duration_minutes',
    'total_questions',
    'question_count',
    'attempts',
    'pass_score',
    'shuffle_questions',
    'shuffle_answers',
    'status',
    'privacy',
    'password_enabled',
    'password',
    'settings',
    'question_items',
    'starts_at',
    'ends_at',
    'created_by',
])]
class Exam extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration' => 'integer',
            'duration_minutes' => 'integer',
            'total_questions' => 'integer',
            'question_count' => 'integer',
            'attempts' => 'integer',
            'pass_score' => 'decimal:2',
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
            'password_enabled' => 'boolean',
            'password' => 'encrypted',
            'settings' => 'array',
            'question_items' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * Scope a query to only include published exams.
     *
     * @param  Builder<Exam>  $query
     * @return Builder<Exam>
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'active']);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('order');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'exam_questions')
            ->withPivot(['score', 'order'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(ExamCriterion::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    /**
     * @param  Builder<Exam>  $query
     * @return Builder<Exam>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === UserRole::Admin) {
            return $query;
        }

        return $query->where('created_by', $user->id);
    }
}
