<?php

namespace App\Models;

use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code',
    'name',
    'subject_id',
    'subject_name',
    'created_by',
    'description',
    'duration_minutes',
    'question_count',
    'attempts',
    'status',
    'privacy',
    'password_enabled',
    'password',
    'settings',
    'question_items',
    'starts_at',
    'ends_at',
])]
class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'subject_id' => 'integer',
            'created_by' => 'integer',
            'duration_minutes' => 'integer',
            'question_count' => 'integer',
            'attempts' => 'integer',
            'password_enabled' => 'boolean',
            'password' => 'encrypted',
            'settings' => 'array',
            'question_items' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
