<?php

namespace App\Models;

use Database\Factories\ExamFactory;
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
    'code',
    'title',
    'description',
    'duration',
    'total_questions',
    'pass_score',
    'shuffle_questions',
    'shuffle_answers',
    'status',
    'created_by',
])]
class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use HasFactory;

    /**
     * Default attribute values mirrored from the database schema.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'duration' => 45,
        'total_questions' => 0,
        'pass_score' => 5.00,
        'shuffle_questions' => false,
        'shuffle_answers' => false,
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
            'total_questions' => 'integer',
            'pass_score' => 'float',
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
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

    /**
     * Get the subject associated with the exam.
     *
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Get the user (teacher/admin) who created the exam.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the questions attached to this exam ordered by display order.
     *
     * @return BelongsToMany<Question, $this>
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'exam_questions')
            ->withPivot(['score', 'order'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    /**
     * Get the random-generation criteria configured for this exam.
     *
     * @return HasMany<ExamCriterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(ExamCriterion::class);
    }

    /**
     * Get the exam sessions (rooms/shifts) created from this exam template.
     *
     * @return HasMany<ExamSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    /**
     * Get the student results recorded across sessions of this exam.
     *
     * @return HasMany<ExamResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }
}
